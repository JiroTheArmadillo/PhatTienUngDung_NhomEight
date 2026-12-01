<?php
/** Repository Nhập kho (UC18) & Lịch sử nhập kho (UC12) */
require_once dirname(__FILE__) . '/../../db.php';

class NhapKhoRep
{
    private $db;
    private $trongGiaoDich = false;

    public function __construct()
    {
        $this->db = eightmart_mysqli_connection();
    }

    public function batDauGiaoDich() { eightmart_mysqli_begin_transaction(); $this->trongGiaoDich = true; }
    public function xacNhan() { eightmart_mysqli_commit(); $this->trongGiaoDich = false; }
    public function hoanTac() { if ($this->trongGiaoDich) { eightmart_mysqli_rollback(); $this->trongGiaoDich = false; } }

    /** UC18: Lấy danh sách phiếu đề nghị đặt hàng đã duyệt và chưa lập phiếu nhập kho */
    public function layPhieuDatHangChoNhapKho()
    {
        $st = eightmart_mysqli_execute("SELECT p.ID AS ma_phieu,
                       p.NgayLap AS ngay_lap,
                       p.NgayDuyet AS ngay_duyet,
                       p.TongChiPhi AS tong_chi_phi,
                       nvLap.Ten AS ten_nv_lap,
                       nvDuyet.Ten AS ten_nv_duyet,
                       (SELECT n.TenNhaCungCap
                          FROM ChiTietPhieuDeNghiDatHang ct
                          INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                         WHERE ct.PhieuDeNghiDatHangID = p.ID LIMIT 1) AS ten_nha_cung_cap
                  FROM PhieuDeNghiDatHang p
                  INNER JOIN NhanVien nvLap ON nvLap.ID = p.NhanVienID
                  LEFT JOIN NhanVien nvDuyet ON nvDuyet.ID = p.NhanVienDuyetID
                 WHERE p.TrangThai = 'DaDuyet'
                   AND NOT EXISTS (
                       SELECT 1 FROM PhieuNhapKho pnk WHERE pnk.PhieuDeNghiDatHangID = p.ID
                   )
                 ORDER BY p.ID DESC");
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    public function layChiTietPhieuDatHang($maPhieuDH)
    {
        $st = eightmart_mysqli_execute("SELECT ct.ID AS ma_chi_tiet_dh,
                       ct.SanPhamID AS ma_san_pham,
                       sp.TenSanPham AS ten_san_pham,
                       sp.SoLuongTon AS so_luong_ton,
                       ct.SoLuong AS so_luong_dat,
                       ct.DonGia AS don_gia
                  FROM ChiTietPhieuDeNghiDatHang ct
                  INNER JOIN SanPham sp ON sp.ID = ct.SanPhamID
                 WHERE ct.PhieuDeNghiDatHangID = ?
                 ORDER BY ct.ID", array((int) $maPhieuDH));
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    /** UC18: Lưu phiếu nhập kho, chi tiết nhập kho và cập nhật tồn kho SanPham */
    public function lapPhieuNhapKho($maNhanVien, $maPhieuDH, $dsSoLuongThucNhan)
    {
        $maNhanVien = (int) $maNhanVien;
        $maPhieuDH = (int) $maPhieuDH;

        $stCheck = eightmart_mysqli_execute("SELECT COUNT(*) FROM PhieuDeNghiDatHang p
            WHERE p.ID = ? AND p.TrangThai = 'DaDuyet'
              AND NOT EXISTS (SELECT 1 FROM PhieuNhapKho pnk WHERE pnk.PhieuDeNghiDatHangID = p.ID)",
            array($maPhieuDH));
        if ((int) eightmart_mysqli_fetch_value($stCheck) === 0) {
            throw new InvalidArgumentException('Phiếu đặt hàng không hợp lệ hoặc đã được nhập kho.');
        }

        $chiTietDH = $this->layChiTietPhieuDatHang($maPhieuDH);
        if (empty($chiTietDH)) {
            throw new InvalidArgumentException('Phiếu đặt hàng không có chi tiết sản phẩm.');
        }

        $stInsertPN = eightmart_mysqli_execute("INSERT INTO PhieuNhapKho (NgayNhap, NhanVienID, PhieuDeNghiDatHangID)
            VALUES (NOW(), ?, ?)", array($maNhanVien, $maPhieuDH));
        $stInsertPN->close();
        $maPhieuNhapMoi = (int) $this->db->insert_id;

        foreach ($chiTietDH as $ct) {
            $maCT = (int) $ct['ma_chi_tiet_dh'];
            $maSP = (int) $ct['ma_san_pham'];
            $slDat = (int) $ct['so_luong_dat'];
            $slThucNhan = isset($dsSoLuongThucNhan[$maCT]) ? (int) $dsSoLuongThucNhan[$maCT] : -1;

            if ($slThucNhan <= 0 || $slThucNhan > $slDat) {
                throw new InvalidArgumentException('Số lượng thực nhận của "' . $ct['ten_san_pham'] . '" phải từ 1 đến ' . $slDat . '.');
            }

            $stCT = eightmart_mysqli_execute("INSERT INTO ChiTietPhieuNhapKho
                (SoLuongThucNhan, PhieuNhapKhoID, ChiTietPhieuDeNghiDatHangID)
                VALUES (?, ?, ?)", array($slThucNhan, $maPhieuNhapMoi, $maCT));
            $stCT->close();

            $stTon = eightmart_mysqli_execute("UPDATE SanPham
                SET SoLuongTon = SoLuongTon + ?
                WHERE ID = ?", array($slThucNhan, $maSP));
            $stTon->close();
        }

        return $maPhieuNhapMoi;
    }

    /** UC12: Lấy danh sách lịch sử phiếu nhập kho */
    public function layLichSuNhapKho()
    {
        $st = eightmart_mysqli_execute("SELECT pnk.ID AS ma_phieu_nhap,
                       pnk.NgayNhap AS ngay_nhap,
                       pnk.PhieuDeNghiDatHangID AS ma_phieu_dh,
                       nv.Ten AS ten_nv_nhap,
                       (SELECT n.TenNhaCungCap
                          FROM ChiTietPhieuDeNghiDatHang ct
                          INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                         WHERE ct.PhieuDeNghiDatHangID = pnk.PhieuDeNghiDatHangID LIMIT 1) AS ten_nha_cung_cap,
                       (SELECT COALESCE(SUM(ctpn.SoLuongThucNhan), 0)
                          FROM ChiTietPhieuNhapKho ctpn
                         WHERE ctpn.PhieuNhapKhoID = pnk.ID) AS tong_sl_nhap
                  FROM PhieuNhapKho pnk
                  INNER JOIN NhanVien nv ON nv.ID = pnk.NhanVienID
                 ORDER BY pnk.ID DESC");
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    public function layPhieuNhapTheoMa($maPhieuNhap)
    {
        $st = eightmart_mysqli_execute("SELECT pnk.ID AS ma_phieu_nhap,
                       pnk.NgayNhap AS ngay_nhap,
                       pnk.PhieuDeNghiDatHangID AS ma_phieu_dh,
                       nv.Ten AS ten_nv_nhap,
                       (SELECT n.TenNhaCungCap
                          FROM ChiTietPhieuDeNghiDatHang ct
                          INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                         WHERE ct.PhieuDeNghiDatHangID = pnk.PhieuDeNghiDatHangID LIMIT 1) AS ten_nha_cung_cap
                  FROM PhieuNhapKho pnk
                  INNER JOIN NhanVien nv ON nv.ID = pnk.NhanVienID
                 WHERE pnk.ID = ? LIMIT 1", array((int) $maPhieuNhap));
        return eightmart_mysqli_fetch_one_assoc($st);
    }

    public function layChiTietPhieuNhap($maPhieuNhap)
    {
        $st = eightmart_mysqli_execute("SELECT sp.ID AS ma_san_pham,
                       sp.TenSanPham AS ten_san_pham,
                       ctdh.SoLuong AS so_luong_dat,
                       ctpn.SoLuongThucNhan AS so_luong_thuc_nhan,
                       ctdh.DonGia AS don_gia
                  FROM ChiTietPhieuNhapKho ctpn
                  INNER JOIN ChiTietPhieuDeNghiDatHang ctdh ON ctdh.ID = ctpn.ChiTietPhieuDeNghiDatHangID
                  INNER JOIN SanPham sp ON sp.ID = ctdh.SanPhamID
                 WHERE ctpn.PhieuNhapKhoID = ?
                 ORDER BY ctpn.ID", array((int) $maPhieuNhap));
        return eightmart_mysqli_fetch_all_assoc($st);
    }
}