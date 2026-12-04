<?php
/** Entity ChuongTrinhKhuyenMai - ánh xạ bảng ChuongTrinhKhuyenMai trong schema.sql. */
class ChuongTrinhKhuyenMai
{
    const HT_PHAN_TRAM = 'PhanTram';
    const HT_SO_TIEN = 'SoTien';
    const TT_HOAT_DONG = 'HoatDong';
    const TT_NGUNG_HOAT_DONG = 'NgungHoatDong';

    private $ma = 0;
    private $ten = '';
    private $moTa = '';
    private $thoiGianBatDau = '';
    private $thoiGianKetThuc = '';
    private $hinhThuc = self::HT_PHAN_TRAM;
    private $mucGiamGia = 0;
    private $trangThai = self::TT_HOAT_DONG;

    public function __construct($ten = '', $moTa = '', $batDau = '', $ketThuc = '',
        $hinhThuc = self::HT_PHAN_TRAM, $mucGiamGia = 0, $trangThai = self::TT_HOAT_DONG)
    {
        $this->setTen($ten);
        $this->setMoTa($moTa);
        $this->setThoiGianBatDau($batDau);
        $this->setThoiGianKetThuc($ketThuc);
        $this->setHinhThuc($hinhThuc);
        $this->setMucGiamGia($mucGiamGia);
        $this->setTrangThai($trangThai);
    }

    public function getMa() { return $this->ma; }
    public function setMa($ma) { $this->ma = (int) $ma; }
    public function getTen() { return $this->ten; }
    public function setTen($ten) { $this->ten = trim(preg_replace('/\s+/u', ' ', (string) $ten)); }
    public function getMoTa() { return $this->moTa; }
    public function setMoTa($moTa) { $this->moTa = trim((string) $moTa); }
    public function getThoiGianBatDau() { return $this->thoiGianBatDau; }
    public function setThoiGianBatDau($v) { $this->thoiGianBatDau = trim((string) $v); }
    public function getThoiGianKetThuc() { return $this->thoiGianKetThuc; }
    public function setThoiGianKetThuc($v) { $this->thoiGianKetThuc = trim((string) $v); }
    public function getHinhThuc() { return $this->hinhThuc; }
    public function setHinhThuc($v) { $this->hinhThuc = trim((string) $v); }
    public function getMucGiamGia() { return $this->mucGiamGia; }
    public function setMucGiamGia($v) { $this->mucGiamGia = (float) str_replace(',', '.', trim((string) $v)); }
    public function getTrangThai() { return $this->trangThai; }
    public function setTrangThai($v) { $this->trangThai = trim((string) $v); }

    public function getMaHienThi() { return 'KM' . str_pad($this->ma, 3, '0', STR_PAD_LEFT); }

    // Kiểm tra chương trình khuyến mãi có hợp lệ hay không.
    // Trả về mảng lỗi: khóa là tên ô (ten, mo_ta, bat_dau, ket_thuc, hinh_thuc, muc_giam, trang_thai),
    // giá trị là câu báo lỗi. Mảng rỗng nghĩa là hợp lệ.
    public function kiemTra()
    {
        $loi = array();

        // tên: bắt buộc, tối đa 255 ký tự
        if ($this->ten === '') {
            $loi['ten'] = 'Vui lòng nhập tên chương trình.';
        } elseif (mb_strlen($this->ten, 'UTF-8') > 255) {
            $loi['ten'] = 'Tên chương trình không được vượt quá 255 ký tự.';
        }

        // mô tả: tối đa 255 ký tự
        if (mb_strlen($this->moTa, 'UTF-8') > 255) {
            $loi['mo_ta'] = 'Mô tả không được vượt quá 255 ký tự.';
        }

        // thời gian bắt đầu: bắt buộc (cột trong DB là NOT NULL)
        $batDau = strtotime($this->thoiGianBatDau);
        if ($this->thoiGianBatDau === '' || $batDau === false) {
            $loi['bat_dau'] = 'Thời gian bắt đầu không hợp lệ.';
        }

        // thời gian kết thúc: được để trống; nếu có thì phải sau thời gian bắt đầu
        if ($this->thoiGianKetThuc !== '') {
            $ketThuc = strtotime($this->thoiGianKetThuc);
            if ($ketThuc === false) {
                $loi['ket_thuc'] = 'Thời gian kết thúc không hợp lệ.';
            } elseif ($batDau !== false && $ketThuc <= $batDau) {
                $loi['ket_thuc'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
            }
        }

        // hình thức: chỉ nhận PhanTram hoặc SoTien
        if ($this->hinhThuc !== self::HT_PHAN_TRAM && $this->hinhThuc !== self::HT_SO_TIEN) {
            $loi['hinh_thuc'] = 'Hình thức khuyến mãi không hợp lệ.';
        }

        // mức giảm: phải > 0; nếu là phần trăm thì tối đa 100
        if ($this->mucGiamGia <= 0) {
            $loi['muc_giam'] = 'Mức giảm phải lớn hơn 0.';
        } elseif ($this->hinhThuc === self::HT_PHAN_TRAM && $this->mucGiamGia > 100) {
            $loi['muc_giam'] = 'Phần trăm giảm tối đa là 100.';
        }

        // trạng thái: chỉ nhận HoatDong hoặc NgungHoatDong
        if ($this->trangThai !== self::TT_HOAT_DONG && $this->trangThai !== self::TT_NGUNG_HOAT_DONG) {
            $loi['trang_thai'] = 'Trạng thái không hợp lệ.';
        }

        return $loi;
    }
}