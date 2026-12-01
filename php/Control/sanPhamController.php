<?php
/** Controller quản lý tồn kho & sản phẩm: UC11 (Xem), UC15 (Thêm), UC16 (Sửa), UC17 (Xóa) */
require_once dirname(__FILE__) . '/../Entity/SanPham.php';
require_once dirname(__FILE__) . '/../Repository/SanPhamRep.php';

class SanPhamController
{
    private $rep;

    public function xuLy($laChuDoanhNghiep)
    {
        if (!session_id()) session_start();
        $vm = array(
            'danhSach' => array(),
            'dsNCCActive' => array(),
            'thongBao' => null,
            'loiTai' => null,
            'chiTiet' => null,
            'form' => null
        );

        if (isset($_SESSION['sp_thongbao'])) {
            $vm['thongBao'] = $_SESSION['sp_thongbao'];
            unset($_SESSION['sp_thongbao']);
        }

        try {
            $this->rep = new SanPhamRep();
            $vm['dsNCCActive'] = $this->rep->layDSNCCDangHoatDong();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!$laChuDoanhNghiep) {
                    $this->chuyenHuong('danger', 'Bạn không có quyền thực hiện thao tác quản trị sản phẩm.');
                }
                $action = isset($_POST['action']) ? $_POST['action'] : '';
                if ($action === 'them') {
                    $vm['form'] = $this->xuLyThem();
                } elseif ($action === 'sua') {
                    $vm['form'] = $this->xuLySua();
                } elseif ($action === 'xoa') {
                    $this->xuLyXoa();
                }
            } else {
                $action = isset($_GET['action']) ? $_GET['action'] : '';
                if ($action === 'them') {
                    if (!$laChuDoanhNghiep) {
                        $this->chuyenHuong('danger', 'Chỉ Chủ doanh nghiệp mới có quyền thêm sản phẩm.');
                    }
                    $vm['form'] = $this->bieuMau('them', 0, $this->giaTriTrong(), array(), '');
                } elseif ($action === 'chon') {
                    if (!$laChuDoanhNghiep) {
                        $this->chuyenHuong('danger', 'Chỉ Chủ doanh nghiệp mới có quyền xem chi tiết sản phẩm.');
                    }
                    $sp = $this->rep->layTheoMa(isset($_GET['id']) ? $_GET['id'] : 0);
                    if ($sp === null) {
                        $vm['thongBao'] = array('danger', 'Không tìm thấy sản phẩm đã chọn.');
                    } else {
                        $vm['chiTiet'] = $sp;
                    }
                } elseif ($action === 'sua') {
                    if (!$laChuDoanhNghiep) {
                        $this->chuyenHuong('danger', 'Chỉ Chủ doanh nghiệp mới có quyền sửa sản phẩm.');
                    }
                    $sp = $this->rep->layTheoMa(isset($_GET['id']) ? $_GET['id'] : 0);
                    if ($sp === null) {
                        $vm['thongBao'] = array('danger', 'Không tìm thấy sản phẩm cần sửa.');
                    } else {
                        $vm['form'] = $this->bieuMau('sua', $sp->getMa(), $this->giaTriTuEntity($sp), array(), '');
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[SanPham] ' . $e->getMessage());
            $vm['thongBao'] = array('danger', 'Không thể kết nối hoặc xử lý dữ liệu sản phẩm.');
        }

        try {
            if ($this->rep === null) throw new Exception('Chưa kết nối CSDL');
            $vm['danhSach'] = $this->rep->layTatCa();
        } catch (Exception $e) {
            error_log('[SanPham] taiDanhSach: ' . $e->getMessage());
            $vm['loiTai'] = 'Không thể tải danh sách sản phẩm trong kho.';
        }

        return $vm;
    }

    private function xuLyThem()
    {
        $sp = $this->entityTuPost(null);
        $loi = $sp->kiemTra();
        if (!isset($loi['ten']) && $this->rep->tonTaiTen($sp->getTen())) {
            $loi['ten'] = 'Tên sản phẩm đã tồn tại trong kho.';
        }
        if ($loi) {
            return $this->bieuMau('them', 0, $this->giaTriTuEntity($sp), $loi, '');
        }

        try {
            $this->rep->batDauGiaoDich();
            $ma = $this->rep->them($sp);
            $sp->setMa($ma);
            $this->rep->xacNhan();
        } catch (Exception $e) {
            $this->rep->hoanTac();
            error_log('[SanPham] them: ' . $e->getMessage());
            return $this->bieuMau('them', 0, $this->giaTriTuEntity($sp), array(), 'Không thể thêm sản phẩm mới.');
        }

        $this->chuyenHuong('success', 'Thêm sản phẩm thành công: ' . $sp->getMaHienThi() . ' - ' . $sp->getTen() . ' (Chưa có nhà cung cấp).');
        return null;
    }

    private function xuLySua()
    {
        $ma = (int) $this->post('ma_san_pham');
        $hienTai = $this->rep->layTheoMa($ma);
        if ($hienTai === null) {
            $this->chuyenHuong('danger', 'Sản phẩm không tồn tại.');
            return null;
        }

        $sp = $this->entityTuPost($hienTai);
        $sp->setMa($ma);
        $dsMaNCC = isset($_POST['ds_ma_ncc']) && is_array($_POST['ds_ma_ncc']) ? $_POST['ds_ma_ncc'] : array();
        $sp->setDanhSachMaNCC($dsMaNCC);

        $loi = $sp->kiemTra();
        if (!isset($loi['ten']) && $this->rep->tonTaiTen($sp->getTen(), $ma)) {
            $loi['ten'] = 'Tên sản phẩm đã tồn tại trong kho.';
        }
        if ($loi) {
            return $this->bieuMau('sua', $ma, $this->giaTriTuEntity($sp), $loi, '');
        }

        try {
            $this->rep->batDauGiaoDich();
            $this->rep->capNhat($sp);
            $this->rep->dongBoNhaCungCapChoSanPham($ma, $dsMaNCC);
            $this->rep->xacNhan();
        } catch (InvalidArgumentException $e) {
            $this->rep->hoanTac();
            return $this->bieuMau('sua', $ma, $this->giaTriTuEntity($sp), array(), $e->getMessage());
        } catch (Exception $e) {
            $this->rep->hoanTac();
            error_log('[SanPham] sua: ' . $e->getMessage());
            return $this->bieuMau('sua', $ma, $this->giaTriTuEntity($sp), array(), 'Cập nhật sản phẩm không thành công.');
        }

        $this->chuyenHuong('success', 'Cập nhật thông tin sản phẩm thành công.');
        return null;
    }

    private function xuLyXoa()
    {
        $ma = (int) $this->post('ma_san_pham');
        $sp = $this->rep->layTheoMa($ma);
        if ($sp === null) {
            $this->chuyenHuong('danger', 'Sản phẩm không tồn tại.');
            return;
        }

        try {
            $lyDoChan = $this->rep->kiemTraLyDoKhongTheXoa($ma);
            if ($lyDoChan !== '') {
                $this->chuyenHuong('danger', $lyDoChan);
                return;
            }
            $this->rep->xoa($ma);
        } catch (Exception $e) {
            error_log('[SanPham] xoa: ' . $e->getMessage());
            $this->chuyenHuong('danger', 'Xóa sản phẩm không thành công.');
            return;
        }

        $this->chuyenHuong('success', 'Đã xóa sản phẩm ' . $sp->getMaHienThi() . ' khỏi kho.');
    }

    private function entityTuPost($hienTai = null)
    {
        $mucTonToiThieu = ($hienTai !== null) ? $hienTai->getMucTonToiThieu() : 30;
        $mucTonMucTieu  = ($hienTai !== null) ? $hienTai->getMucTonMucTieu()  : 100;
        $soLuongTon     = ($hienTai !== null) ? $hienTai->getSoLuongTon()     : 0;

        return new SanPham(
            $this->post('ten_san_pham'),
            $this->post('gia_ban'),
            $this->post('trang_thai') === '' ? SanPham::TT_HOAT_DONG : $this->post('trang_thai'),
            $mucTonToiThieu,
            $mucTonMucTieu,
            $soLuongTon
        );
    }

    private function giaTriTrong()
    {
        return array(
            'ten_san_pham' => '',
            'gia_ban' => '',
            'trang_thai' => SanPham::TT_HOAT_DONG,
            'muc_ton_toi_thieu' => 30,
            'muc_ton_muc_tieu' => 100,
            'so_luong_ton' => 0,
            'ds_ma_ncc' => array()
        );
    }

    private function giaTriTuEntity(SanPham $sp)
    {
        return array(
            'ten_san_pham' => $sp->getTen(),
            'gia_ban' => $sp->getGiaBan(),
            'trang_thai' => $sp->getTrangThai(),
            'muc_ton_toi_thieu' => $sp->getMucTonToiThieu(),
            'muc_ton_muc_tieu' => $sp->getMucTonMucTieu(),
            'so_luong_ton' => $sp->getSoLuongTon(),
            'ds_ma_ncc' => $sp->getDanhSachMaNCC()
        );
    }

    private function bieuMau($mode, $ma, $values, $errors, $loiChung)
    {
        return array('mode' => $mode, 'ma' => $ma, 'values' => $values, 'errors' => $errors, 'loiChung' => $loiChung);
    }

    private function post($key)
    {
        return isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
    }

    private function chuyenHuong($type, $message)
    {
        $_SESSION['sp_thongbao'] = array($type, $message);
        header('Location: GD_QuanLyTonKho.php');
        exit;
    }
}