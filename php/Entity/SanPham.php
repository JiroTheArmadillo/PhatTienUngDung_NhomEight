<?php
/** Entity SanPham - ánh xạ bảng SanPham */
class SanPham
{
    const TT_HOAT_DONG = 'HoatDong';
    const TT_NGUNG_HOAT_DONG = 'NgungHoatDong';

    private $ma;
    private $ten;
    private $giaBan;
    private $trangThai;
    private $mucTonToiThieu;
    private $mucTonMucTieu;
    private $soLuongTon;
    private $danhSachTenNCC = array();
    private $danhSachMaNCC = array();

    public function __construct($ten = '', $giaBan = 0, $trangThai = self::TT_HOAT_DONG, $mucTonToiThieu = 30, $mucTonMucTieu = 100, $soLuongTon = 0)
    {
        $this->ten = trim((string) $ten);
        $this->giaBan = (float) $giaBan;
        $this->trangThai = $trangThai !== '' ? (string) $trangThai : self::TT_HOAT_DONG;
        $this->mucTonToiThieu = (int) $mucTonToiThieu;
        $this->mucTonMucTieu = (int) $mucTonMucTieu;
        $this->soLuongTon = (int) $soLuongTon;
    }

    public static function tuDong($row)
    {
        $sp = new self(
            isset($row['ten_san_pham']) ? $row['ten_san_pham'] : '',
            isset($row['gia_ban']) ? $row['gia_ban'] : 0,
            isset($row['trang_thai']) ? $row['trang_thai'] : self::TT_HOAT_DONG,
            isset($row['muc_ton_toi_thieu']) ? $row['muc_ton_toi_thieu'] : 0,
            isset($row['muc_ton_muc_tieu']) ? $row['muc_ton_muc_tieu'] : 0,
            isset($row['so_luong_ton']) ? $row['so_luong_ton'] : 0
        );
        if (isset($row['ma_san_pham'])) {
            $sp->setMa((int) $row['ma_san_pham']);
        }
        return $sp;
    }

    public function getMa() { return (int) $this->ma; }
    public function setMa($ma) { $this->ma = (int) $ma; }
    public function getMaHienThi() { return 'SP' . str_pad((string) $this->getMa(), 3, '0', STR_PAD_LEFT); }

    public function getTen() { return $this->ten; }
    public function setTen($ten) { $this->ten = trim((string) $ten); }

    public function getGiaBan() { return (float) $this->giaBan; }
    public function setGiaBan($giaBan) { $this->giaBan = (float) $giaBan; }

    public function getTrangThai() { return $this->trangThai; }
    public function setTrangThai($trangThai) { $this->trangThai = (string) $trangThai; }

    public function getMucTonToiThieu() { return (int) $this->mucTonToiThieu; }
    public function setMucTonToiThieu($val) { $this->mucTonToiThieu = (int) $val; }

    public function getMucTonMucTieu() { return (int) $this->mucTonMucTieu; }
    public function setMucTonMucTieu($val) { $this->mucTonMucTieu = (int) $val; }

    public function getSoLuongTon() { return (int) $this->soLuongTon; }
    public function setSoLuongTon($val) { $this->soLuongTon = (int) $val; }

    public function getDanhSachTenNCC() { return $this->danhSachTenNCC; }
    public function setDanhSachTenNCC($ds) { $this->danhSachTenNCC = is_array($ds) ? $ds : array(); }

    public function getDanhSachMaNCC() { return $this->danhSachMaNCC; }
    public function setDanhSachMaNCC($ds) { $this->danhSachMaNCC = is_array($ds) ? $ds : array(); }

    public function kiemTra()
    {
        $loi = array();
        if ($this->ten === '') {
            $loi['ten'] = 'Tên sản phẩm không được để trống.';
        } elseif (mb_strlen($this->ten, 'UTF-8') > 200) {
            $loi['ten'] = 'Tên sản phẩm tối đa 200 ký tự.';
        }

        if ($this->giaBan <= 0) {
            $loi['gia_ban'] = 'Giá bán phải lớn hơn 0.';
        }

        if ($this->mucTonToiThieu < 0) {
            $loi['muc_ton_toi_thieu'] = 'Mức tồn tối thiểu không được âm.';
        }

        if ($this->mucTonMucTieu <= 0 || $this->mucTonMucTieu < $this->mucTonToiThieu) {
            $loi['muc_ton_muc_tieu'] = 'Mức tồn mục tiêu phải lớn hơn 0 và không nhỏ hơn mức tồn tối thiểu.';
        }

        if ($this->soLuongTon < 0) {
            $loi['so_luong_ton'] = 'Số lượng tồn không được âm.';
        }

        if (!in_array($this->trangThai, array(self::TT_HOAT_DONG, self::TT_NGUNG_HOAT_DONG), true)) {
            $loi['trang_thai'] = 'Trạng thái không hợp lệ.';
        }

        return $loi;
    }
}