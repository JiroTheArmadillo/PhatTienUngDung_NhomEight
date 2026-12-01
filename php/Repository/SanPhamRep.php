<?php
/** Repository SanPham - CRUD & liên kết NhaCungCap_SanPham */
require_once dirname(__FILE__) . '/../Entity/SanPham.php';
require_once dirname(__FILE__) . '/../../db.php';

class SanPhamRep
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

    public function layTatCa()
    {
        $danhSach = array();
        $st = eightmart_mysqli_execute('SELECT ID AS ma_san_pham, TenSanPham AS ten_san_pham,
            GiaBan AS gia_ban, TrangThai AS trang_thai,
            MucTonToiThieu AS muc_ton_toi_thieu, MucTonMucTieu AS muc_ton_muc_tieu,
            SoLuongTon AS so_luong_ton
            FROM SanPham ORDER BY ID DESC');

        foreach (eightmart_mysqli_fetch_all_assoc($st) as $row) {
            $sp = SanPham::tuDong($row);
            $nccRows = $this->layDanhSachNCCTheoSanPham($sp->getMa());
            $dsTen = array();
            $dsMa = array();
            foreach ($nccRows as $ncc) {
                $dsTen[] = $ncc['ten_nha_cung_cap'];
                $dsMa[] = (int) $ncc['ma_nha_cung_cap'];
            }
            $sp->setDanhSachTenNCC($dsTen);
            $sp->setDanhSachMaNCC($dsMa);
            $danhSach[] = $sp;
        }
        return $danhSach;
    }

    public function layTheoMa($ma)
    {
        $st = eightmart_mysqli_execute('SELECT ID AS ma_san_pham, TenSanPham AS ten_san_pham,
            GiaBan AS gia_ban, TrangThai AS trang_thai,
            MucTonToiThieu AS muc_ton_toi_thieu, MucTonMucTieu AS muc_ton_muc_tieu,
            SoLuongTon AS so_luong_ton
            FROM SanPham WHERE ID = ? LIMIT 1', array((int) $ma));
        $row = eightmart_mysqli_fetch_one_assoc($st);
        if (!$row) return null;

        $sp = SanPham::tuDong($row);
        $nccRows = $this->layDanhSachNCCTheoSanPham($sp->getMa());
        $dsTen = array();
        $dsMa = array();
        foreach ($nccRows as $ncc) {
            $dsTen[] = $ncc['ten_nha_cung_cap'];
            $dsMa[] = (int) $ncc['ma_nha_cung_cap'];
        }
        $sp->setDanhSachTenNCC($dsTen);
        $sp->setDanhSachMaNCC($dsMa);
        return $sp;
    }

    /** UC42: Lấy danh sách sản phẩm chưa có nhà cung cấp nào */
    public function laySanPhamChuaCoNCC()
    {
        $danhSach = array();
        $st = eightmart_mysqli_execute('SELECT sp.ID AS ma_san_pham, sp.TenSanPham AS ten_san_pham,
            sp.GiaBan AS gia_ban, sp.TrangThai AS trang_thai,
            sp.MucTonToiThieu AS muc_ton_toi_thieu, sp.MucTonMucTieu AS muc_ton_muc_tieu,
            sp.SoLuongTon AS so_luong_ton
            FROM SanPham sp
            WHERE NOT EXISTS (
                SELECT 1 FROM NhaCungCap_SanPham ns WHERE ns.SanPhamID = sp.ID
            )
            ORDER BY sp.ID DESC');
        foreach (eightmart_mysqli_fetch_all_assoc($st) as $row) {
            $danhSach[] = SanPham::tuDong($row);
        }
        return $danhSach;
    }

    /** UC42 & UC16: Lấy danh sách nhà cung cấp đang hoạt động */
    public function layDSNCCDangHoatDong()
    {
        $st = eightmart_mysqli_execute("SELECT ID AS ma_nha_cung_cap, TenNhaCungCap AS ten_nha_cung_cap,
            LoaiSanPhamCungCap AS loai_san_pham_cung_cap
            FROM NhaCungCap WHERE TrangThai = 'HoatDong' ORDER BY TenNhaCungCap");
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    public function layDanhSachNCCTheoSanPham($maSP)
    {
        $st = eightmart_mysqli_execute('SELECT n.ID AS ma_nha_cung_cap, n.TenNhaCungCap AS ten_nha_cung_cap, n.TrangThai AS trang_thai
            FROM NhaCungCap n
            INNER JOIN NhaCungCap_SanPham ns ON ns.NhaCungCapID = n.ID
            WHERE ns.SanPhamID = ?
            ORDER BY n.TenNhaCungCap', array((int) $maSP));
        return eightmart_mysqli_fetch_all_assoc($st);
    }

    public function tonTaiTen($ten, $boQuaMa = 0)
    {
        $st = eightmart_mysqli_execute('SELECT COUNT(*) FROM SanPham WHERE TenSanPham = ? AND ID <> ?', array($ten, (int) $boQuaMa));
        return (int) eightmart_mysqli_fetch_value($st) > 0;
    }

    /** UC15: Thêm sản phẩm mới */
    public function them(SanPham $sp)
    {
        $st = eightmart_mysqli_execute('INSERT INTO SanPham
            (TenSanPham, GiaBan, TrangThai, MucTonToiThieu, MucTonMucTieu, SoLuongTon)
            VALUES (?, ?, ?, ?, ?, ?)',
            array($sp->getTen(), $sp->getGiaBan(), $sp->getTrangThai(),
                  $sp->getMucTonToiThieu(), $sp->getMucTonMucTieu(), $sp->getSoLuongTon()));
        eightmart_mysqli_affected_rows($st);
        return (int) $this->db->insert_id;
    }

    /** UC16: Cập nhật thông tin cơ bản sản phẩm */
    public function capNhat(SanPham $sp)
    {
        $st = eightmart_mysqli_execute('UPDATE SanPham
            SET TenSanPham = ?, GiaBan = ?, TrangThai = ?,
                MucTonToiThieu = ?, MucTonMucTieu = ?, SoLuongTon = ?
            WHERE ID = ?',
            array($sp->getTen(), $sp->getGiaBan(), $sp->getTrangThai(),
                  $sp->getMucTonToiThieu(), $sp->getMucTonMucTieu(), $sp->getSoLuongTon(), $sp->getMa()));
        return eightmart_mysqli_affected_rows($st) >= 0;
    }

    /** UC42: Gán danh sách nhà cung cấp lần đầu cho sản phẩm */
    public function ganNhaCungCap($maSP, $dsMaNCC)
    {
        $maSP = (int) $maSP;
        if ($maSP <= 0 || empty($dsMaNCC)) {
            return false;
        }
        foreach ($dsMaNCC as $maNCC) {
            $maNCC = (int) $maNCC;
            if ($maNCC <= 0) continue;
            $stCheck = eightmart_mysqli_execute("SELECT COUNT(*) FROM NhaCungCap WHERE ID = ? AND TrangThai = 'HoatDong'", array($maNCC));
            if ((int) eightmart_mysqli_fetch_value($stCheck) === 0) {
                throw new InvalidArgumentException('Tồn tại nhà cung cấp không hợp lệ hoặc đã ngừng hoạt động.');
            }
            eightmart_mysqli_execute('INSERT IGNORE INTO NhaCungCap_SanPham (NhaCungCapID, SanPhamID) VALUES (?, ?)', array($maNCC, $maSP));
        }
        return true;
    }

    /** UC16: Đồng bộ lại danh sách nhà cung cấp của sản phẩm (có kiểm tra ràng buộc nếu gỡ NCC cũ) */
    public function dongBoNhaCungCapChoSanPham($maSP, $dsMaNCCMoi)
    {
        $maSP = (int) $maSP;
        $dsMoi = array();
        foreach ($dsMaNCCMoi as $id) {
            $id = (int) $id;
            if ($id > 0) $dsMoi[] = $id;
        }
        $dsMoi = array_unique($dsMoi);

        $dsHienTaiRows = $this->layDanhSachNCCTheoSanPham($maSP);
        $dsHienTai = array();
        foreach ($dsHienTaiRows as $r) {
            $dsHienTai[] = (int) $r['ma_nha_cung_cap'];
        }

        // Các NCC bị bỏ chọn
        $dsBiGo = array_diff($dsHienTai, $dsMoi);
        foreach ($dsBiGo as $nccId) {
            $stRef = eightmart_mysqli_execute('SELECT COUNT(*) FROM ChiTietPhieuDeNghiDatHang WHERE SanPhamID = ? AND NhaCungCapID = ?', array($maSP, $nccId));
            if ((int) eightmart_mysqli_fetch_value($stRef) > 0) {
                throw new InvalidArgumentException('Không thể gỡ bỏ nhà cung cấp đã phát sinh phiếu đề nghị đặt hàng cho sản phẩm này.');
            }
            eightmart_mysqli_execute('DELETE FROM NhaCungCap_SanPham WHERE SanPhamID = ? AND NhaCungCapID = ?', array($maSP, $nccId));
        }

        // Các NCC được tích thêm mới
        $dsThemMoi = array_diff($dsMoi, $dsHienTai);
        if (!empty($dsThemMoi)) {
            $this->ganNhaCungCap($maSP, $dsThemMoi);
        }
        return true;
    }

    /** UC17: Kiểm tra điều kiện trước khi xóa sản phẩm */
    public function kiemTraLyDoKhongTheXoa($maSP)
    {
        $maSP = (int) $maSP;
        $stNcc = eightmart_mysqli_execute('SELECT COUNT(*) FROM NhaCungCap_SanPham WHERE SanPhamID = ?', array($maSP));
        if ((int) eightmart_mysqli_fetch_value($stNcc) > 0) {
            return 'Không thể xóa sản phẩm vì đã được gán nhà cung cấp.';
        }

        $stHd = eightmart_mysqli_execute('SELECT COUNT(*) FROM ChiTietHoaDon WHERE SanPhamID = ?', array($maSP));
        if ((int) eightmart_mysqli_fetch_value($stHd) > 0) {
            return 'Không thể xóa sản phẩm vì đã phát sinh giao dịch bán hàng.';
        }
        return '';
    }

    public function xoa($maSP)
    {
        $st = eightmart_mysqli_execute('DELETE FROM SanPham WHERE ID = ?', array((int) $maSP));
        return eightmart_mysqli_affected_rows($st) === 1;
    }
}