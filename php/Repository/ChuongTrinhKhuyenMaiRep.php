<?php
/** Repository ChuongTrinhKhuyenMai - CRUD bảng ChuongTrinhKhuyenMai bằng MySQLi. */
require_once dirname(__FILE__) . '/../Entity/ChuongTrinhKhuyenMai.php';
require_once dirname(__FILE__) . '/../../db.php';

class ChuongTrinhKhuyenMaiRep
{
    private $db;
    private $trongGiaoDich = false;

    public function __construct() { $this->db = eightmart_mysqli_connection(); }

    public function batDauGiaoDich() { eightmart_mysqli_begin_transaction(); $this->trongGiaoDich = true; }
    public function xacNhan() { eightmart_mysqli_commit(); $this->trongGiaoDich = false; }
    public function hoanTac() { if ($this->trongGiaoDich) { eightmart_mysqli_rollback(); $this->trongGiaoDich = false; } }

    /** Đổi một dòng từ database (mảng) thành đối tượng ChuongTrinhKhuyenMai. */
    private function tuDong($row)
    {
        $km = new ChuongTrinhKhuyenMai($row['ten'], $row['mo_ta'], $row['bat_dau'], $row['ket_thuc'],
            $row['hinh_thuc'], $row['muc_giam'], $row['trang_thai']);
        $km->setMa($row['ma']);
        return $km;
    }

    public function layTatCa()
    {
        $danhSach = array();
        $st = eightmart_mysqli_execute('SELECT ID AS ma, TenChuongTrinh AS ten, MoTa AS mo_ta,
            ThoiGianBatDau AS bat_dau, ThoiGianKetThuc AS ket_thuc, HinhThucKhuyenMai AS hinh_thuc,
            MucGiamGia AS muc_giam, TrangThai AS trang_thai FROM ChuongTrinhKhuyenMai ORDER BY ID DESC');
        foreach (eightmart_mysqli_fetch_all_assoc($st) as $row) $danhSach[] = $this->tuDong($row);
        return $danhSach;
    }

    public function layTheoMa($ma)
    {
        $st = eightmart_mysqli_execute('SELECT ID AS ma, TenChuongTrinh AS ten, MoTa AS mo_ta,
            ThoiGianBatDau AS bat_dau, ThoiGianKetThuc AS ket_thuc, HinhThucKhuyenMai AS hinh_thuc,
            MucGiamGia AS muc_giam, TrangThai AS trang_thai FROM ChuongTrinhKhuyenMai WHERE ID = ? LIMIT 1', array((int) $ma));
        $row = eightmart_mysqli_fetch_one_assoc($st);
        return $row ? $this->tuDong($row) : null;
    }

    public function tonTaiTen($ten, $boQuaMa = 0)
    {
        $st = eightmart_mysqli_execute('SELECT COUNT(*) FROM ChuongTrinhKhuyenMai WHERE TenChuongTrinh = ? AND ID <> ?',
            array($ten, (int) $boQuaMa));
        return (int) eightmart_mysqli_fetch_value($st) > 0;
    }

    public function them(ChuongTrinhKhuyenMai $km)
    {
        // Ngày kết thúc để trống thì lưu NULL (chuỗi rỗng không hợp lệ với kiểu TIMESTAMP)
        $ketThuc = $km->getThoiGianKetThuc() === '' ? null : $km->getThoiGianKetThuc();
        $st = eightmart_mysqli_execute('INSERT INTO ChuongTrinhKhuyenMai
            (TenChuongTrinh, MoTa, ThoiGianBatDau, ThoiGianKetThuc, HinhThucKhuyenMai, MucGiamGia, TrangThai)
            VALUES (?, ?, ?, ?, ?, ?, ?)',
            array($km->getTen(), $km->getMoTa(), $km->getThoiGianBatDau(), $ketThuc,
            $km->getHinhThuc(), $km->getMucGiamGia(), $km->getTrangThai()));
        eightmart_mysqli_affected_rows($st);
        return (int) $this->db->insert_id;
    }

    public function capNhat(ChuongTrinhKhuyenMai $km)
    {
        $ketThuc = $km->getThoiGianKetThuc() === '' ? null : $km->getThoiGianKetThuc();
        $st = eightmart_mysqli_execute('UPDATE ChuongTrinhKhuyenMai SET TenChuongTrinh = ?, MoTa = ?,
            ThoiGianBatDau = ?, ThoiGianKetThuc = ?, HinhThucKhuyenMai = ?, MucGiamGia = ?, TrangThai = ? WHERE ID = ?',
            array($km->getTen(), $km->getMoTa(), $km->getThoiGianBatDau(), $ketThuc,
            $km->getHinhThuc(), $km->getMucGiamGia(), $km->getTrangThai(), $km->getMa()));
        return eightmart_mysqli_affected_rows($st) >= 0;
    }

    public function dangDuocThamChieu($ma)
    {
        $st = eightmart_mysqli_execute('SELECT COUNT(*) FROM HoaDon_ChuongTrinhKhuyenMai WHERE ChuongTrinhKhuyenMaiID = ?', array((int) $ma));
        return (int) eightmart_mysqli_fetch_value($st) > 0;
    }

    public function xoa($ma)
    {
        $st = eightmart_mysqli_execute('DELETE FROM ChuongTrinhKhuyenMai WHERE ID = ?', array((int) $ma));
        return eightmart_mysqli_affected_rows($st) === 1;
    }
}