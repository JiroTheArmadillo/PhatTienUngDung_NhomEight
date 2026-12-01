<?php
// php/Control/lapPhieuDatHangControl.php
require_once dirname(__FILE__) . '/../Repository/PhieuDatHangRepository.php';
require_once dirname(__FILE__) . '/../Entity/PhieuDeNghiDatHang.php';
require_once dirname(__FILE__) . '/../Entity/ChiTietPhieuDatHang.php';

class LapPhieuDatHangControl {
    private $repo;

    public function __construct($db_connection) {
        $this->repo = new PhieuDatHangRepository($db_connection);
    }

    public function layDanhSachNCC() {
        return $this->repo->getDanhSachNhaCungCap();
    }

    public function layDanhSachNCCTheoSanPham($maSanPham) {
        return $this->repo->getDanhSachNhaCungCapTheoSanPham($maSanPham);
    }

    public function layDanhSachSanPhamCanNhap() {
        return $this->repo->getSanPhamCanNhap();
    }

    public function xuLyLapPhieu($ma_nv, $ds_sp_duoc_chon, $ds_ncc, $ds_so_luong, $ds_don_gia, &$loiChiTiet = '') {
        if (empty($ds_sp_duoc_chon) || !is_array($ds_sp_duoc_chon)) {
            $loiChiTiet = 'Vui lòng tích chọn ít nhất một sản phẩm cần đặt hàng.';
            return false;
        }

        $nhom_theo_ncc = array();

        foreach ($ds_sp_duoc_chon as $ma_sp) {
            $ma_sp  = intval($ma_sp);
            $ncc_id = isset($ds_ncc[$ma_sp]) ? intval($ds_ncc[$ma_sp]) : 0;
            $sl     = isset($ds_so_luong[$ma_sp]) ? intval($ds_so_luong[$ma_sp]) : 0;
            $dg     = isset($ds_don_gia[$ma_sp]) ? floatval($ds_don_gia[$ma_sp]) : 0;

            if ($ncc_id <= 0) {
                $loiChiTiet = 'Vui lòng chọn Nhà cung cấp cho tất cả sản phẩm đã tích chọn.';
                return false;
            }
            if ($sl <= 0 || $sl > 100) {
                $loiChiTiet = 'Số lượng đặt của mỗi sản phẩm phải từ 1 đến 100.';
                return false;
            }
            if ($dg <= 0) {
                $loiChiTiet = 'Đơn giá nhập dự kiến phải lớn hơn 0.';
                return false;
            }

            $chi_tiet_item = new ChiTietPhieuDatHang($ma_sp, $sl, $dg);
            $nhom_theo_ncc[$ncc_id][] = $chi_tiet_item;
        }

        if (empty($nhom_theo_ncc)) {
            $loiChiTiet = 'Dữ liệu đặt hàng không hợp lệ.';
            return false;
        }

        $ds_ma_phieu_tao_thanh_cong = array();

        try {
            foreach ($nhom_theo_ncc as $ncc_id => $ds_chi_tiet) {
                $phieu_entity = new PhieuDeNghiDatHang($ma_nv, $ncc_id);
                foreach ($ds_chi_tiet as $ct) {
                    $phieu_entity->themChiTiet($ct);
                }

                $ma_phieu_moi = $this->repo->savePhieuDatHang($phieu_entity);
                if ($ma_phieu_moi) {
                    $ds_ma_phieu_tao_thanh_cong[] = $ma_phieu_moi;
                }
            }
        } catch (Exception $e) {
            error_log('[LapPhieuDatHang] ' . $e->getMessage());
            $loiChiTiet = $e->getMessage();
            return false;
        }

        return !empty($ds_ma_phieu_tao_thanh_cong) ? $ds_ma_phieu_tao_thanh_cong : false;
    }

    public function layThongTinPhieuVuaTao($ma_phieu) {
        return $this->repo->getPhieuVuaTao($ma_phieu);
    }

    public function layChiTietPhieuVuaTao($ma_phieu) {
        return $this->repo->getChiTietPhieuVuaTao($ma_phieu);
    }
}
?>