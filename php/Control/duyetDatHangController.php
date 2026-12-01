<?php
/** Controller UC14 (Duyệt phiếu đặt hàng) & UC13 (Lịch sử đặt hàng) */
require_once dirname(__FILE__) . '/../Repository/DuyetDatHangRep.php';

class DuyetDatHangController
{
    private $rep;

    public function __construct()
    {
        $this->rep = new DuyetDatHangRep();
    }

    /** Xử lý trang UC14 - Duyệt phiếu đề nghị đặt hàng (Chỉ Chủ doanh nghiệp) */
    public function xuLyDuyetPhieu($maNhanVienDuyet)
    {
        if (!session_id()) session_start();
        $vm = array(
            'danhSachChoDuyet' => array(),
            'phieuDangXem' => null,
            'chiTietDangXem' => array(),
            'thongBao' => null
        );

        if (isset($_SESSION['duyet_dh_tb'])) {
            $vm['thongBao'] = $_SESSION['duyet_dh_tb'];
            unset($_SESSION['duyet_dh_tb']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = isset($_POST['action']) ? $_POST['action'] : '';
            $maPhieu = isset($_POST['ma_phieu']) ? (int) $_POST['ma_phieu'] : 0;

            if ($action === 'duyet') {
                try {
                    $this->rep->batDauGiaoDich();
                    $ok = $this->rep->duyetPhieu($maPhieu, $maNhanVienDuyet);
                    $this->rep->xacNhan();
                    if ($ok) {
                        $_SESSION['duyet_dh_tb'] = array('success', 'Đã duyệt phiếu đặt hàng PDH' . str_pad((string)$maPhieu, 4, '0', STR_PAD_LEFT) . '.');
                    } else {
                        $_SESSION['duyet_dh_tb'] = array('danger', 'Phiếu không tồn tại hoặc đã được xử lý trước đó.');
                    }
                } catch (Exception $e) {
                    $this->rep->hoanTac();
                    error_log('[UC14_Duyet] ' . $e->getMessage());
                    $_SESSION['duyet_dh_tb'] = array('danger', 'Không thể duyệt phiếu đặt hàng.');
                }
                header('Location: GD_DuyetPhieuDatHang.php');
                exit;
            } elseif ($action === 'tu_choi') {
                $lyDo = isset($_POST['ly_do_tu_choi']) ? trim((string) $_POST['ly_do_tu_choi']) : '';
                if ($lyDo === '') {
                    $vm['thongBao'] = array('danger', 'Vui lòng nhập lý do từ chối phiếu đề nghị đặt hàng.');
                    $_GET['id'] = $maPhieu;
                } else {
                    try {
                        $this->rep->batDauGiaoDich();
                        $ok = $this->rep->tuChoiPhieu($maPhieu, $maNhanVienDuyet, $lyDo);
                        $this->rep->xacNhan();
                        if ($ok) {
                            $_SESSION['duyet_dh_tb'] = array('success', 'Đã từ chối phiếu đặt hàng PDH' . str_pad((string)$maPhieu, 4, '0', STR_PAD_LEFT) . '.');
                        } else {
                            $_SESSION['duyet_dh_tb'] = array('danger', 'Phiếu không tồn tại hoặc đã được xử lý trước đó.');
                        }
                    } catch (Exception $e) {
                        $this->rep->hoanTac();
                        error_log('[UC14_TuChoi] ' . $e->getMessage());
                        $_SESSION['duyet_dh_tb'] = array('danger', 'Không thể từ chối phiếu đặt hàng.');
                    }
                    header('Location: GD_DuyetPhieuDatHang.php');
                    exit;
                }
            }
        }

        $vm['danhSachChoDuyet'] = $this->rep->layDanhSachPhieu('ChoDuyet');

        $idXem = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($idXem > 0) {
            $phieu = $this->rep->layPhieuTheoMa($idXem);
            if ($phieu) {
                $vm['phieuDangXem'] = $phieu;
                $vm['chiTietDangXem'] = $this->rep->layChiTietPhieu($idXem);
            }
        }

        return $vm;
    }

    /** Xử lý trang UC13 - Lịch sử đặt hàng (Quản lý & Thủ kho) */
    public function xuLyLichSuDatHang()
    {
        $trangThaiLoc = isset($_GET['trang_thai']) ? trim((string) $_GET['trang_thai']) : '';
        if (!in_array($trangThaiLoc, array('', 'ChoDuyet', 'DaDuyet', 'TuChoi'), true)) {
            $trangThaiLoc = '';
        }

        $vm = array(
            'trangThaiLoc' => $trangThaiLoc,
            'danhSach' => $this->rep->layDanhSachPhieu($trangThaiLoc),
            'phieuDangXem' => null,
            'chiTietDangXem' => array()
        );

        $idXem = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($idXem > 0) {
            $phieu = $this->rep->layPhieuTheoMa($idXem);
            if ($phieu) {
                $vm['phieuDangXem'] = $phieu;
                $vm['chiTietDangXem'] = $this->rep->layChiTietPhieu($idXem);
            }
        }

        return $vm;
    }
}