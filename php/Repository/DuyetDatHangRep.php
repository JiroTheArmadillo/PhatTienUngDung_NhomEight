<?php
/** Repository Duyệt phiếu đề nghị đặt hàng (UC14) & Lịch sử đặt hàng (UC13) */
require_once dirname(__FILE__) . '/../../db.php';

class DuyetDatHangRep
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

    /** Lấy danh sách phiếu theo trạng thái ('ChoDuyet', 'DaDuyet', 'TuChoi' hoặc '' để lấy tất cả) */
    public function layDanhSachPhieu($trangThai = '')
    {
        $sql = "SELECT p.ID AS ma_phieu,
                       p.NgayLap AS ngay_lap,
                       p.NgayDuyet AS ngay_duyet,
                       p.TongChiPhi AS tong_chi_phi,
                       p.TrangThai AS trang_thai,
                       p.LyDoTuChoi AS ly_do_tu_choi,
                       nvLap.Ten AS ten_nv_lap,
                       nvDuyet.Ten AS ten_nv_duyet,
                       (SELECT n.TenNhaCungCap
                          FROM ChiTietPhieuDeNghiDatHang ct
                          INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                         WHERE ct.PhieuDeNghiDatHangID = p.ID LIMIT 1) AS ten_nha_cung_cap,
                       (SELECT COUNT(*)
                          FROM PhieuNhapKho pnk
                         WHERE pnk.PhieuDeNghiDatHangID = p.ID) AS da_nhap_kho
                  FROM PhieuDeNghiDatHang p
                  INNER JOIN NhanVien nvLap ON nvLap.ID = p.NhanVienID
                  LEFT JOIN NhanVien nvDuyet ON nvDuyet.ID = p.NhanVienDuyetID";

        $params = array();
        if ($trangThai !== '') {
            $sql .= " WHERE p.TrangThai = ?";
            $params[] = $trangThai;
        }
        $sql .= " ORDER BY p.ID DESC";

        $st = eightmart_mysqli_execute($sql, $params);
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    public function layPhieuTheoMa($maPhieu)
    {
        $st = eightmart_mysqli_execute("SELECT p.ID AS ma_phieu,
                       p.NgayLap AS ngay_lap,
                       p.NgayDuyet AS ngay_duyet,
                       p.TongChiPhi AS tong_chi_phi,
                       p.TrangThai AS trang_thai,
                       p.LyDoTuChoi AS ly_do_tu_choi,
                       nvLap.Ten AS ten_nv_lap,
                       nvDuyet.Ten AS ten_nv_duyet,
                       (SELECT n.TenNhaCungCap
                          FROM ChiTietPhieuDeNghiDatHang ct
                          INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                         WHERE ct.PhieuDeNghiDatHangID = p.ID LIMIT 1) AS ten_nha_cung_cap,
                       (SELECT COUNT(*)
                          FROM PhieuNhapKho pnk
                         WHERE pnk.PhieuDeNghiDatHangID = p.ID) AS da_nhap_kho
                  FROM PhieuDeNghiDatHang p
                  INNER JOIN NhanVien nvLap ON nvLap.ID = p.NhanVienID
                  LEFT JOIN NhanVien nvDuyet ON nvDuyet.ID = p.NhanVienDuyetID
                 WHERE p.ID = ? LIMIT 1", array((int) $maPhieu));
        return eightmart_mysqli_fetch_one_assoc($st);
    }

    public function layChiTietPhieu($maPhieu)
    {
        $st = eightmart_mysqli_execute("SELECT ct.ID AS ma_chi_tiet,
                       ct.SanPhamID AS ma_san_pham,
                       sp.TenSanPham AS ten_san_pham,
                       sp.SoLuongTon AS so_luong_ton,
                       ct.SoLuong AS so_luong,
                       ct.DonGia AS don_gia,
                       n.TenNhaCungCap AS ten_nha_cung_cap
                  FROM ChiTietPhieuDeNghiDatHang ct
                  INNER JOIN SanPham sp ON sp.ID = ct.SanPhamID
                  INNER JOIN NhaCungCap n ON n.ID = ct.NhaCungCapID
                 WHERE ct.PhieuDeNghiDatHangID = ?
                 ORDER BY ct.ID", array((int) $maPhieu));
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    /** UC14: Duyệt phiếu đề nghị đặt hàng */
    public function duyetPhieu($maPhieu, $maNhanVienDuyet)
    {
        $st = eightmart_mysqli_execute("UPDATE PhieuDeNghiDatHang
            SET TrangThai = 'DaDuyet',
                NhanVienDuyetID = ?,
                NgayDuyet = NOW(),
                LyDoTuChoi = NULL
            WHERE ID = ? AND TrangThai = 'ChoDuyet'",
            array((int) $maNhanVienDuyet, (int) $maPhieu));
        return eightmart_mysqli_affected_rows($st) === 1;
    }

    /** UC14: Từ chối phiếu đề nghị đặt hàng */
    public function tuChoiPhieu($maPhieu, $maNhanVienDuyet, $lyDoTuChoi)
    {
        $st = eightmart_mysqli_execute("UPDATE PhieuDeNghiDatHang
            SET TrangThai = 'TuChoi',
                NhanVienDuyetID = ?,
                NgayDuyet = NOW(),
                LyDoTuChoi = ?
            WHERE ID = ? AND TrangThai = 'ChoDuyet'",
            array((int) $maNhanVienDuyet, $lyDoTuChoi, (int) $maPhieu));
        return eightmart_mysqli_affected_rows($st) === 1;
    }
}