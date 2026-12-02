<?php
// Endpoint POST: xử lý chấp nhận / từ chối yêu cầu hoàn trả từ GD_XuLyHoanTra.php
session_start();

require_once dirname(__FILE__) . '/hoanTraController.php';
require_once dirname(__FILE__) . '/donHangController.php';
require_once dirname(__FILE__) . '/../XacThuc.php';

$trangQuayVe = '../../html/GD_XuLyHoanTra.php';

$nguoiDung = XacThuc::yeuCauDangNhap();
if (!DonHangController::laChuDoanhNghiep($nguoiDung)) {
    $_SESSION['flash'] = array(
        'ok' => false,
        'message' => 'Bạn không có quyền xử lý yêu cầu hoàn trả.'
    );
    header('Location: ' . $trangQuayVe);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $trangQuayVe);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$lyDoTuChoi = isset($_POST['ly_do_tu_choi']) ? (string)$_POST['ly_do_tu_choi'] : '';
$maNguoiXuLy = isset($nguoiDung['ma_nhan_vien']) ? (int)$nguoiDung['ma_nhan_vien'] : null;

$controller = new HoanTraController();

if ($action === 'accept') {
    $kq = $controller->chapNhan($id, $maNguoiXuLy);
} elseif ($action === 'reject') {
    $kq = $controller->tuChoi($id, $lyDoTuChoi, $maNguoiXuLy);
} else {
    $kq = array(
        'ok' => false,
        'message' => 'Thao tác không hợp lệ.'
    );
}

$_SESSION['flash'] = array(
    'ok' => !empty($kq['ok']),
    'message' => isset($kq['message']) ? (string)$kq['message'] : ''
);

header('Location: ' . $trangQuayVe);
exit;