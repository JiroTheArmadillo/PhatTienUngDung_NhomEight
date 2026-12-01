<?php
/**
 * Controller Chương trình khuyến mãi
 * Vai trò: nhận yêu cầu từ giao diện (bấm Thêm / Sửa / Lưu / Xóa),
 * gọi Entity để kiểm tra dữ liệu, gọi Repository để ghi database,
 * rồi trả về một mảng $vm cho giao diện hiển thị.
 */
require_once dirname(__FILE__) . '/../Entity/ChuongTrinhKhuyenMai.php';
require_once dirname(__FILE__) . '/../Repository/ChuongTrinhKhuyenMaiRep.php';

class ChuongTrinhKhuyenMaiController
{
    private $rep; // đối tượng Repository để nói chuyện với database

    /**
     * Hàm chính, giao diện chỉ cần gọi hàm này.
     * Trả về $vm gồm 4 ngăn: danhSach, thongBao, loiTai, form.
     */
    public function xuLy()
    {
        // Mở session để lưu thông báo giữa 2 lần tải trang
        if (!session_id()) session_start();

        // 1. Khay kết quả, ban đầu trống
        $vm = array('danhSach' => array(), 'thongBao' => null, 'loiTai' => null, 'form' => null);

        // 2. Nếu lần trước có để lại thông báo trong session thì lấy ra rồi xóa (chỉ hiện 1 lần)
        if (isset($_SESSION['km_thongbao'])) {
            $vm['thongBao'] = $_SESSION['km_thongbao'];
            unset($_SESSION['km_thongbao']);
        }

        // 3. Xử lý yêu cầu của người dùng
        try {
            $this->rep = new ChuongTrinhKhuyenMaiRep();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // POST = người dùng bấm nút Lưu hoặc Xóa. Input ẩn "action" cho biết làm gì.
                $action = isset($_POST['action']) ? $_POST['action'] : '';
                if ($action === 'them') $vm['form'] = $this->xuLyThem();
                elseif ($action === 'sua') $vm['form'] = $this->xuLySua();
                elseif ($action === 'xoa') $this->xuLyXoa();
            } else {
                // GET = người dùng bấm link: ?action=them hoặc ?action=sua&id=...
                $action = isset($_GET['action']) ? $_GET['action'] : '';
                if ($action === 'them') {
                    // Mở form trống
                    $vm['form'] = $this->bieuMau('them', 0, $this->giaTriTrong(), array(), '');
                } elseif ($action === 'sua') {
                    // Lấy dữ liệu cũ từ database để điền sẵn vào form
                    $km = $this->rep->layTheoMa(isset($_GET['id']) ? $_GET['id'] : 0);
                    if ($km === null) {
                        $vm['thongBao'] = array('danger', 'Không tìm thấy chương trình khuyến mãi.');
                    } else {
                        $vm['form'] = $this->bieuMau('sua', $km->getMa(), $this->giaTriTuEntity($km), array(), '');
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[KhuyenMai] ' . $e->getMessage()); // ghi lỗi thật vào log
            $vm['thongBao'] = array('danger', 'Không thể xử lý dữ liệu khuyến mãi.');
        }

        // 4. Luôn nạp danh sách để hiện bảng
        try {
            $vm['danhSach'] = $this->rep->layTatCa();
        } catch (Exception $e) {
            error_log('[KhuyenMai] taiDanhSach: ' . $e->getMessage());
            $vm['loiTai'] = 'Không thể tải danh sách khuyến mãi.';
        }

        return $vm;
    }

    /** Bấm Lưu ở form THÊM. Trả về form (nếu lỗi) hoặc chuyển hướng (nếu thành công). */
    private function xuLyThem()
    {
        $km = $this->entityTuPost();   // gom dữ liệu form thành đối tượng
        $loi = $km->kiemTra();         // kiểm tra hợp lệ, rỗng = tốt

        if (!isset($loi['ten']) && $this->rep->tonTaiTen($km->getTen())) {
            $loi['ten'] = 'Tên chương trình khuyến mãi đã tồn tại.';
        }

        // Có lỗi: mở lại form, giữ nguyên chữ người dùng đã nhập, kèm lỗi từng ô
        if ($loi) return $this->bieuMau('them', 0, $this->giaTriTuEntity($km), $loi, '');

        // Hợp lệ: ghi vào database
        try {
            $ma = $this->rep->them($km);
            $km->setMa($ma);
        } catch (Exception $e) {
            error_log('[KhuyenMai] them: ' . $e->getMessage());
            return $this->bieuMau('them', 0, $this->giaTriTuEntity($km), array(), 'Không thể thêm khuyến mãi.');
        }

        $this->chuyenHuong('success', 'Thêm khuyến mãi thành công: ' . $km->getMaHienThi());
        return null;
    }

    /** Bấm Lưu ở form SỬA. */
    private function xuLySua()
    {
        $ma = (int) $this->post('ma_khuyen_mai');

        // Kiểm tra chương trình này còn tồn tại không
        if ($this->rep->layTheoMa($ma) === null) {
            $this->chuyenHuong('danger', 'Chương trình khuyến mãi không tồn tại.');
            return null;
        }

        $km = $this->entityTuPost();
        $km->setMa($ma);               // để câu UPDATE biết sửa dòng nào
        $loi = $km->kiemTra();
        if (!isset($loi['ten']) && $this->rep->tonTaiTen($km->getTen(), $ma)) {
            $loi['ten'] = 'Tên chương trình khuyến mãi đã tồn tại.';
        }
        if ($loi) return $this->bieuMau('sua', $ma, $this->giaTriTuEntity($km), $loi, '');

        try {
            $this->rep->capNhat($km);
        } catch (Exception $e) {
            error_log('[KhuyenMai] sua: ' . $e->getMessage());
            return $this->bieuMau('sua', $ma, $this->giaTriTuEntity($km), array(), 'Cập nhật không thành công.');
        }

        $this->chuyenHuong('success', 'Cập nhật khuyến mãi thành công.');
        return null;
    }

    /** Bấm Xóa trong hộp xác nhận. */
    private function xuLyXoa()
    {
        $ma = (int) $this->post('ma_khuyen_mai');
        $km = $this->rep->layTheoMa($ma);
        if ($km === null) {
            $this->chuyenHuong('danger', 'Chương trình khuyến mãi không tồn tại.');
            return;
        }

        try {
            // Đã gắn vào hóa đơn thì không được xóa
            if ($this->rep->dangDuocThamChieu($ma)) {
                $this->chuyenHuong('danger', 'Không thể xóa vì khuyến mãi đã được dùng trong hóa đơn.');
                return;
            }
            $this->rep->xoa($ma);
        } catch (Exception $e) {
            error_log('[KhuyenMai] xoa: ' . $e->getMessage());
            $this->chuyenHuong('danger', 'Xóa khuyến mãi không thành công.');
            return;
        }

        $this->chuyenHuong('success', 'Đã xóa khuyến mãi ' . $km->getMaHienThi() . '.');
    }

    // ================= Các hàm phụ nhỏ =================

    /** Lấy 1 ô từ $_POST, bỏ khoảng trắng 2 đầu; không có thì trả chuỗi rỗng. */
    private function post($key)
    {
        return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
    }

    /** Ô ngày giờ của trình duyệt có dạng 2026-11-01T08:00, đổi chữ T thành khoảng trắng cho MySQL. */
    private function ngayTuPost($key)
    {
        $v = str_replace('T', ' ', $this->post($key));
        // Thiếu giây thì thêm :00 (2026-11-01 08:00 -> 2026-11-01 08:00:00)
        if (strlen($v) === 16) $v .= ':00';
        return $v;
    }

    /** Gom các ô trong form (POST) thành một đối tượng ChuongTrinhKhuyenMai. */
    private function entityTuPost()
    {
        $trangThai = $this->post('trang_thai');
        return new ChuongTrinhKhuyenMai(
            $this->post('ten'),
            $this->post('mo_ta'),
            $this->ngayTuPost('bat_dau'),
            $this->ngayTuPost('ket_thuc'),
            $this->post('hinh_thuc'),
            $this->post('muc_giam'),
            $trangThai === '' ? ChuongTrinhKhuyenMai::TT_HOAT_DONG : $trangThai
        );
    }

    /** Giá trị mặc định của form THÊM (các ô trống). */
    private function giaTriTrong()
    {
        return array(
            'ten' => '', 'mo_ta' => '',
            'bat_dau' => date('Y-m-d\TH:i'), // mặc định là thời điểm hiện tại
            'ket_thuc' => '',
            'hinh_thuc' => ChuongTrinhKhuyenMai::HT_PHAN_TRAM,
            'muc_giam' => '',
            'trang_thai' => ChuongTrinhKhuyenMai::TT_HOAT_DONG
        );
    }

    /** Đổi đối tượng thành mảng giá trị để điền lại vào các ô của form. */
    private function giaTriTuEntity($km)
    {
        return array(
            'ten' => $km->getTen(),
            'mo_ta' => $km->getMoTa(),
            'bat_dau' => $this->ngayChoForm($km->getThoiGianBatDau()),
            'ket_thuc' => $this->ngayChoForm($km->getThoiGianKetThuc()),
            'hinh_thuc' => $km->getHinhThuc(),
            'muc_giam' => $km->getMucGiamGia(),
            'trang_thai' => $km->getTrangThai()
        );
    }

    /** Ngược lại: 2026-11-01 08:00:00 -> 2026-11-01T08:00 để ô datetime-local hiểu được. */
    private function ngayChoForm($v)
    {
        if ($v === '' || $v === null) return '';
        return str_replace(' ', 'T', substr($v, 0, 16));
    }

    /** Đóng gói dữ liệu form để giao diện dùng: $vm['form']['mode'], ['values'], ['errors']... */
    private function 
    bieuMau($mode, $ma, $values, $errors, $loiChung)
    {
        return array('mode' => $mode, 'ma' => $ma, 'values' => $values, 'errors' => $errors, 'loiChung' => $loiChung);
    }

    /**
     * Lưu thông báo vào session rồi chuyển về trang danh sách (GET).
     * Mục đích: bấm F5 sau khi lưu không bị gửi lại form.
     */
    private function chuyenHuong($type, $message)
    {
        $_SESSION['km_thongbao'] = array($type, $message);
        header('Location: ' . basename($_SERVER['SCRIPT_NAME']));
        exit;
    }
}