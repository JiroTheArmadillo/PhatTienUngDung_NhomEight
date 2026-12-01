<?php
/** Control UC42 - Chọn nhà cung cấp cho sản phẩm */
require_once dirname(__FILE__) . '/../Repository/SanPhamRep.php';

class Ctrl_ChonNhaCungCap
{
    private $rep;

    public function __construct()
    {
        $this->rep = new SanPhamRep();
    }

    public function laySanPhamChuaCoNCC()
    {
        return $this->rep->laySanPhamChuaCoNCC();
    }

    public function layDSNCCDangHoatDong()
    {
        return $this->rep->layDSNCCDangHoatDong();
    }

    public function ganNhaCungCap($maSP, $dsMaNCC, &$thongBaoLoi = '')
    {
        $maSP = (int) $maSP;
        if ($maSP <= 0) {
            $thongBaoLoi = 'Vui lòng chọn một sản phẩm cần gán nhà cung cấp.';
            return false;
        }
        if (empty($dsMaNCC) || !is_array($dsMaNCC)) {
            $thongBaoLoi = 'Vui lòng chọn ít nhất một nhà cung cấp cho sản phẩm.';
            return false;
        }

        try {
            $this->rep->batDauGiaoDich();
            $this->rep->ganNhaCungCap($maSP, $dsMaNCC);
            $this->rep->xacNhan();
            return true;
        } catch (Exception $e) {
            $this->rep->hoanTac();
            error_log('[UC42_ChonNCC] ' . $e->getMessage());
            $thongBaoLoi = 'Không thể lưu nhà cung cấp cho sản phẩm.';
            return false;
        }
    }
}