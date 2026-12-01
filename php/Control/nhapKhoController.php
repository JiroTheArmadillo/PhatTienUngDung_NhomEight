<?php
/** Controller UC18 (Lập phiếu nhập kho) & UC12 (Lịch sử nhập kho) */
require_once dirname(__FILE__) . '/../Repository/NhapKhoRep.php';

class NhapKhoController
{
    private $rep;

    public function __construct()
    {
        $this->rep = new NhapKhoRep();
    }

    /** UC18: Lập phiếu nhập kho */
    public function xuLyLapPhieuNhap($maNhanVien)
    {
        if (!session_id()) session_start();
        $vm = array(
            'danhSachPhieuChoNhap' => array(),
            'maPhieuDHChon' => isset($_GET['ma_dh']) ? (int) $_GET['ma_dh'] : 0,
            'chiTietPhieuDH' => array(),
            'thongBao' => null
        );

        if (isset($_SESSION['nhapkho_tb'])) {
            $vm['thongBao'] = $_SESSION['nhapkho_tb'];
            unset($_SESSION['nhapkho_tb']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_nhap_kho'])) {
            $maPhieuDH = isset($_POST['ma_phieu_dh']) ? (int) $_POST['ma_phieu_dh'] : 0;
            $dsThucNhan = isset($_POST['so_luong_thuc_nhan']) && is_array($_POST['so_luong_thuc_nhan'])
                ? $_POST['so_luong_thuc_nhan'] : array();
            $vm['maPhieuDHChon'] = $maPhieuDH;

            try {
                $this->rep->batDauGiaoDich();
                $maPNMoi = $this->rep->lapPhieuNhapKho($maNhanVien, $maPhieuDH, $dsThucNhan);
                $this->rep->xacNhan();

                $_SESSION['nhapkho_tb'] = array(
                    'success',
                    'Lập phiếu nhập kho PNK' . str_pad((string)$maPNMoi, 4, '0', STR_PAD_LEFT) . ' thành công và đã cập nhật tồn kho!'
                );
                header('Location: GD_NhapKho.php');
                exit;
            } catch (InvalidArgumentException $e) {
                $this->rep->hoanTac();
                $vm['thongBao'] = array('danger', $e->getMessage());
            } catch (Exception $e) {
                $this->rep->hoanTac();
                error_log('[UC18_NhapKho] ' . $e->getMessage());
                $vm['thongBao'] = array('danger', 'Không thể lập phiếu nhập kho.');
            }
        }

        $vm['danhSachPhieuChoNhap'] = $this->rep->layPhieuDatHangChoNhapKho();
        if ($vm['maPhieuDHChon'] > 0) {
            $vm['chiTietPhieuDH'] = $this->rep->layChiTietPhieuDatHang($vm['maPhieuDHChon']);
        }

        return $vm;
    }

    /** UC12: Lịch sử nhập kho */
    public function xuLyLichSuNhapKho()
    {
        $vm = array(
            'danhSach' => $this->rep->layLichSuNhapKho(),
            'phieuDangXem' => null,
            'chiTietDangXem' => array()
        );

        $idXem = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($idXem > 0) {
            $pn = $this->rep->layPhieuNhapTheoMa($idXem);
            if ($pn) {
                $vm['phieuDangXem'] = $pn;
                $vm['chiTietDangXem'] = $this->rep->layChiTietPhieuNhap($idXem);
            }
        }

        return $vm;
    }
}