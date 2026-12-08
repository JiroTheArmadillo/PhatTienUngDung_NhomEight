<?php
/**
 * Control NhanVienController - điều phối UC03 (Thêm), UC04 (Sửa), UC05 (Xóa), UC06 (Xem danh sách).
 * Tương thích PHP 5.2.
 */
require_once dirname(__FILE__) . '/../Entity/NhanVien.php';
require_once dirname(__FILE__) . '/../Repository/NhanVienRep.php';

class NhanVienController
{

    private $rep = null;

    /**
     * Xử lý request hiện tại và trả về dữ liệu cho giao diện:
     *  danhSach (NhanVien[]), thongBao (array type,text | null), loiTai (string | null),
     *  form (null | array mode, ma, values, errors)
     */
    public function xuLy()
    {
        require_once dirname(__FILE__) . '/../XacThuc.php';
        $user = XacThuc::yeuCauDangNhap();
        $isOwner = $user['vai_tro'] === 'ChuDoanhNghiep';
        $ownId = (int)$user['ma_nhan_vien'];

        if (!isset($_SESSION['nv_csrf'])) $_SESSION['nv_csrf'] = BaoMat::taoNgauNhien(16);
        $vm = array('danhSach' => array(), 'thongBao' => null, 'loiTai' => null, 'form' => null, 'caNhan' => null);

        // thông báo lưu từ lần xử lý trước (Post-Redirect-Get)
        if (isset($_SESSION['nv_thongbao'])) {
            $vm['thongBao'] = $_SESSION['nv_thongbao'];
            unset($_SESSION['nv_thongbao']);
        }

        try {
            $this->rep = new NhanVienRep();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!isset($_POST['csrf_token']) || !isset($_SESSION['nv_csrf']) || !BaoMat::bangNhau($_SESSION['nv_csrf'], $_POST['csrf_token'])) { header('HTTP/1.1 403 Forbidden'); throw new Exception('CSRF token không hợp lệ'); }
                $hanhDong = isset($_POST['action']) ? $_POST['action'] : '';
                if ($hanhDong === 'them' && $isOwner)     { $vm['form'] = $this->xuLyThem(); }
                elseif ($hanhDong === 'sua' && ($isOwner || (int)$this->post('ma_nhan_vien')===$ownId))  { $vm['form'] = $this->xuLySua(); }
                elseif ($hanhDong === 'xoa' && $isOwner)  { $this->xuLyXoa(); }
                else { header('HTTP/1.1 403 Forbidden'); $vm['thongBao'] = array('danger','Bạn không có quyền thực hiện thao tác này.'); }
            } else {
                $hanhDong = isset($_GET['action']) ? $_GET['action'] : '';
                if ($hanhDong === 'them' && $isOwner) {
                    $vm['form'] = $this->bieuMau('them', 0, array('ten' => '', 'cccd' => '', 'gioi_tinh' => '', 'sdt' => '', 'ngay_sinh' => '', 'vai_tro' => ''));
                } elseif ($hanhDong === 'sua' && ($isOwner || (int)(isset($_GET['id']) ? $_GET['id'] : 0)===$ownId)) {
                    $nv = $this->rep->layTheoMa(isset($_GET['id']) ? $_GET['id'] : 0);
                    if ($nv === null) {
                        $vm['thongBao'] = array('danger', 'Không tìm thấy nhân viên cần sửa.');
                    } else {
                        $vm['form'] = $this->bieuMau('sua', $nv->getMaNhanVien(), array(
                            'ten' => $nv->getTen(), 'cccd' => $nv->getCccd(),
                            'gioi_tinh' => $nv->getGioiTinh(), 'sdt' => $nv->getSdt(),
                            'ngay_sinh' => $nv->getNgaySinh(), 'vai_tro' => $nv->getVaiTro()));
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[NhanVien] ' . $e->getMessage());
            $vm['thongBao'] = array('danger', 'Không thể xử lý yêu cầu. Vui lòng kiểm tra dữ liệu hoặc quyền truy cập.');
        }

        // UC06: truy xuất danh sách
        try {
            if ($this->rep === null) { throw new Exception('Chưa kết nối CSDL'); }
            $vm['danhSach'] = $isOwner ? $this->rep->layTatCa() : array();
            $vm['caNhan'] = !$isOwner ? $this->rep->layTheoMa($ownId) : null;
        } catch (Exception $e) {
            error_log('[NhanVien] ' . $e->getMessage());                 // 5.2.2 ghi nhận lỗi
            $vm['loiTai'] = 'Không thể tải dữ liệu nhân viên.';          // 5.2.1
        }
        return $vm;
    }

    // ------------------------------------------------------------------ UC03
    private function xuLyThem()
    {
        $nv = new NhanVien($this->post('ten'), $this->post('cccd'), $this->post('gioi_tinh'), $this->post('sdt'), $this->post('ngay_sinh'));
        $vaiTro = $this->post('vai_tro');
        $loi = $nv->kiemTra();                                           // 6.1, 6.2
        if (!NhanVien::vaiTroHopLe($vaiTro)) {
            $loi['vai_tro'] = 'Vui lòng chọn vai trò hợp lệ.';
        }
        if (!isset($loi['cccd']) && $this->rep->tonTaiCccd($nv->getCccd())) {
            $loi['cccd'] = 'CCCD đã tồn tại trong hệ thống.';
        }
        // BỔ SUNG: vì CCCD cũng dùng làm username, phải kiểm tra trùng username.
        if (!isset($loi['cccd']) && $this->rep->tonTaiTenDangNhap($nv->getCccd())) {
            $loi['cccd'] = 'CCCD này đã được dùng làm tên đăng nhập.';
        }
        if ($loi) {
            return $this->bieuMau('them', 0, $this->giaTri($nv, $vaiTro), $loi);
        }

        // BỔ SUNG: mật khẩu = ngày tháng năm sinh ddmmyyyy, ví dụ 02/11/2005 -> 02112005.
        $matKhau = $nv->getMatKhauNgaySinh();
        // BỔ SUNG: phải lưu được CẢ nhân viên lẫn bảng Tai Khoan mới commit.
        try {
            $this->rep->batDauGiaoDich();
            $ma = $this->rep->them($nv);
            $tenDangNhap = $this->rep->taoTaiKhoan($ma, $nv->getCccd(), $matKhau, $vaiTro);
            $this->rep->xacNhan();
        } catch (Exception $e) {
            $this->rep->hoanTac();
            error_log('[NhanVien] them/taoTaiKhoan: ' . $e->getMessage());
            return $this->bieuMau('them', 0, $this->giaTri($nv, $vaiTro), array(),
                'Không thể thêm nhân viên hoặc tạo tài khoản. Đã hoàn tác toàn bộ thay đổi; kiểm tra cập nhật SQL.');
        }
        $tenVaiTro = $vaiTro === 'ThuNgan' ? 'Thu ngân'
            : ($vaiTro === 'ThuKho' ? 'Thủ kho' : 'Nhân viên');
        $this->chuyenHuong('success', 'Thêm nhân viên thành công. Tên đăng nhập: '
            . $tenDangNhap . ' | Mật khẩu mặc định: ngày sinh (ddmmyyyy) | Vai trò: ' . $tenVaiTro . '.');
        return null;
    }

    // ------------------------------------------------------------------ UC04
    private function xuLySua()
    {
        $ma = (int) $this->post('ma_nhan_vien');
        $hienTai = $this->rep->layTheoMa($ma);
        if ($hienTai === null) {
            $this->chuyenHuong('danger', 'Không tìm thấy nhân viên cần sửa.');
            return null;
        }
        $nv = new NhanVien($this->post('ten'), $this->post('cccd'), $this->post('gioi_tinh'), $this->post('sdt'), $this->post('ngay_sinh'));
        $nv->setMaNhanVien($ma);
        $laChu = isset($_SESSION['eightmart_user']) && $_SESSION['eightmart_user']['vai_tro'] === 'ChuDoanhNghiep';
        $doiVaiTro = $laChu && !$hienTai->laChuDoanhNghiep();
        $vaiTro = $doiVaiTro ? $this->post('vai_tro') : $hienTai->getVaiTro();
        if ($_SESSION['eightmart_user']['vai_tro'] !== 'ChuDoanhNghiep' && $nv->getCccd() !== $hienTai->getCccd()) {
            return $this->bieuMau('sua', $ma, $this->giaTri($nv, $vaiTro), array('cccd'=>'Nhân viên không được thay đổi CCCD.'));
        }
        $loi = $nv->kiemTra();                                           // 8.1 + sai định dạng
        if ($doiVaiTro && !NhanVien::vaiTroHopLe($vaiTro)) {
            $loi['vai_tro'] = 'Vui lòng chọn vai trò hợp lệ.';
        }
        if (!isset($loi['cccd']) && $this->rep->tonTaiCccd($nv->getCccd(), $ma)) {
            $loi['cccd'] = 'CCCD đã tồn tại trong hệ thống.';
        }
        // Nếu CCCD của tài khoản tự tạo thay đổi thì username cũng đổi theo.
        if (!isset($loi['cccd']) && $hienTai->getTenDangNhap() === $hienTai->getCccd()
            && $nv->getCccd() !== $hienTai->getCccd()
            && $this->rep->tonTaiTenDangNhap($nv->getCccd(), $ma)) {
            $loi['cccd'] = 'CCCD này đã được dùng làm tên đăng nhập.';
        }
        if ($loi) {
            return $this->bieuMau('sua', $ma, $this->giaTri($nv, $vaiTro), $loi);
        }
        try {
            // BỔ SUNG: đồng bộ thay đổi CCCD với tài khoản trong cùng transaction.
            $this->rep->batDauGiaoDich();
            $this->rep->capNhat($nv, $laChu, $doiVaiTro ? $vaiTro : null);
            $this->rep->xacNhan();
            if ((int)$_SESSION['eightmart_user']['ma_nhan_vien'] === $ma) {
                $_SESSION['eightmart_user']['ho_ten'] = $nv->getTen();
                if ($hienTai->getTenDangNhap() === $hienTai->getCccd()) $_SESSION['eightmart_user']['ten_dang_nhap'] = $nv->getCccd();
            }
        } catch (Exception $e) {
            $this->rep->hoanTac();
            error_log('[NhanVien] capNhat: ' . $e->getMessage());
            return $this->bieuMau('sua', $ma, $this->giaTri($nv, $vaiTro), array(),
                'Cập nhật không thành công. Dữ liệu hiện có được giữ nguyên.');
        }
        $this->chuyenHuong('success', 'Cập nhật thông tin nhân viên ' . $hienTai->getMaHienThi() . ' thành công.');
        return null;
    }

    // ------------------------------------------------------------------ UC05
    private function xuLyXoa()
    {
        $nv = $this->rep->layTheoMa($this->post('ma_nhan_vien'));
        if ($nv === null) {
            $this->chuyenHuong('danger', 'Nhân viên không tồn tại hoặc đã bị xóa.');
            return;
        }
        if ($nv->laChuDoanhNghiep()) {
            $this->chuyenHuong('danger', 'Không thể xóa tài khoản Chủ doanh nghiệp.');
            return;
        }
        try {
            if ($this->rep->dangDuocThamChieu($nv->getMaNhanVien())) {   // bước 10
                $this->chuyenHuong('danger', 'Không thể xóa ' . $nv->getMaHienThi() . ' - ' . $nv->getTen()
                    . ' vì nhân viên đã phát sinh dữ liệu (ca làm việc, đơn hàng, phiếu...).');
                return;
            }
            if (!$this->rep->xoa($nv->getMaNhanVien())) {
                $this->chuyenHuong('danger', 'Không thể xóa nhân viên vì còn dữ liệu tham chiếu.'); return;
            }                       // bước 11
        } catch (Exception $e) {
            error_log('[NhanVien] xoa: ' . $e->getMessage());
            $this->chuyenHuong('danger', 'Xóa không thành công. Dữ liệu hiện có được giữ nguyên.');
            return;
        }
        $this->chuyenHuong('success', 'Đã xóa nhân viên ' . $nv->getMaHienThi() . ' - ' . $nv->getTen() . '.');
    }

    // ------------------------------------------------------------------ tiện ích
    private function post($k)
    {
        return isset($_POST[$k]) ? $_POST[$k] : '';
    }

    private function giaTri(NhanVien $nv, $vaiTro = '')
    {
        return array('ten' => $nv->getTen(), 'cccd' => $nv->getCccd(),
                     'gioi_tinh' => $nv->getGioiTinh(), 'sdt' => $nv->getSdt(),
                     'ngay_sinh' => $nv->getNgaySinh(), 'vai_tro' => $vaiTro);
    }

    private function bieuMau($mode, $ma, $values, $errors = array(), $thongBaoLoi = '')
    {
        return array('mode' => $mode, 'ma' => $ma, 'values' => $values,
                     'errors' => $errors, 'loiChung' => $thongBaoLoi);
    }

    /** Lưu thông báo vào session rồi chuyển về trang danh sách (tránh gửi lại form khi F5). */
    private function chuyenHuong($loai, $noiDung)
    {
        $_SESSION['nv_thongbao'] = array($loai, $noiDung);
        header('Location: ' . basename($_SERVER['SCRIPT_NAME']));
        exit;
    }
}
