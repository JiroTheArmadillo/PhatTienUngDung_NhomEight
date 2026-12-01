<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
if ($laChuDoanhNghiep) {
    header('Location: GD_QuanLyTonKho.php');
    exit;
}

$tenNhanVien = isset($nguoiDung['ho_ten']) ? $nguoiDung['ho_ten'] : '';
require_once dirname(__FILE__) . '/../php/Control/chonNhaCungCapController.php';

function hChonNcc($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$ctrl = new Ctrl_ChonNhaCungCap();
$thongBao = null;
$maSPDangChon = isset($_GET['ma_sp']) ? (int) $_GET['ma_sp'] : 0;

if (isset($_SESSION['uc42_thongbao'])) {
    $thongBao = $_SESSION['uc42_thongbao'];
    unset($_SESSION['uc42_thongbao']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_luu_ncc'])) {
    $maSPDangChon = isset($_POST['ma_san_pham']) ? (int) $_POST['ma_san_pham'] : 0;
    $dsMaNCC = isset($_POST['ds_ma_ncc']) ? $_POST['ds_ma_ncc'] : array();
    $loi = '';

    if ($ctrl->ganNhaCungCap($maSPDangChon, $dsMaNCC, $loi)) {
        $_SESSION['uc42_thongbao'] = array('success', 'Gán nhà cung cấp cho sản phẩm thành công.');
        header('Location: GD_ChonNhaCungCap.php');
        exit;
    } else {
        $thongBao = array('danger', $loi);
    }
}

$dsSPChuaCoNCC = $ctrl->laySanPhamChuaCoNCC();
$dsNCCDangHoatDong = $ctrl->layDSNCCDangHoatDong();

// Nếu chưa chọn cụ thể và danh sách có phần tử, tự chọn sẵn sản phẩm đầu tiên hoặc theo query
$sanPhamDangChonObj = null;
if ($maSPDangChon > 0) {
    foreach ($dsSPChuaCoNCC as $sp) {
        if ($sp->getMa() === $maSPDangChon) {
            $sanPhamDangChonObj = $sp;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chọn nhà cung cấp cho sản phẩm - EIGHT STORE</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #2ecc71; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .alert { padding: 12px 15px; border-radius: 4px; margin: 12px 0; font-size: 14px; }
        .alert-success { background: #eafaf1; color: #1e8449; border: 1px solid #a9dfbf; }
        .alert-danger { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; }
        .alert-info { background: #ebf5fb; color: #21618c; border: 1px solid #aed6f1; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 15px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr.selected-row { background: #ebf5fb; }
        .card-chon-ncc { background: #fff; border: 1px solid #d5dbdb; border-radius: 6px; padding: 20px; margin-top: 20px; max-width: 600px; }
        .ncc-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-bottom: 1px solid #f2f3f4; cursor: pointer; }
        .ncc-item:hover { background: #f8f9f9; }
    </style>
    <link rel="stylesheet" href="khung-giao-dien.css">
</head>
<body class="giao-dien-chung">
<div class="sidebar">
    <div class="logo">EIGHT STORE</div>
    <a href="GD_TrangChu.php">Trang chủ</a>
    <a href="GD_QuanLyTonKho.php" class="active" aria-current="page">Quản lý tồn kho</a>
    <a href="GD_LapPhieuDatHang.php">Lập phiếu đặt hàng</a>
    <a href="GD_LichSuDatHang.php">Lịch sử đặt hàng</a>
    <a href="GD_NhapKho.php">Lập phiếu nhập kho</a>
    <a href="GD_LichSuNhapKho.php">Lịch sử nhập kho</a>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo hChonNcc(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Nhân viên thao tác: <b><?php echo hChonNcc($tenNhanVien); ?></b></span>
    </div>
    <div class="content">
        <h2>Chọn nhà cung cấp cho sản phẩm</h2>

        <div style="margin-bottom: 12px;">
            <a href="GD_QuanLyTonKho.php" class="btn btn-secondary">&larr; Quay lại Quản lý tồn kho</a>
        </div>

        <?php if ($thongBao): ?>
            <div class="alert alert-<?php echo hChonNcc($thongBao[0]); ?>"><?php echo hChonNcc($thongBao[1]); ?></div>
        <?php endif; ?>

        <?php if (empty($dsSPChuaCoNCC)): ?>
            <div class="alert alert-info">Tất cả sản phẩm trong kho đều đã có nhà cung cấp.</div>
        <?php else: ?>
            <p style="font-size: 14px; color: #566573;">Danh sách các sản phẩm hiện chưa có nhà cung cấp hợp tác:</p>
            <table>
                <thead>
                    <tr>
                        <th>Mã SP</th>
                        <th>Tên sản phẩm</th>
                        <th>Giá bán</th>
                        <th>Số lượng tồn</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsSPChuaCoNCC as $sp): ?>
                        <tr class="<?php echo ($sanPhamDangChonObj && $sanPhamDangChonObj->getMa() === $sp->getMa()) ? 'selected-row' : ''; ?>">
                            <td><?php echo hChonNcc($sp->getMaHienThi()); ?></td>
                            <td><b><?php echo hChonNcc($sp->getTen()); ?></b></td>
                            <td><?php echo number_format($sp->getGiaBan(), 0, ',', '.'); ?> đ</td>
                            <td><?php echo (int) $sp->getSoLuongTon(); ?></td>
                            <td><?php echo $sp->getTrangThai() === 'HoatDong' ? 'Hoạt động' : 'Ngừng hoạt động'; ?></td>
                            <td>
                                <a href="GD_ChonNhaCungCap.php?ma_sp=<?php echo (int) $sp->getMa(); ?>" class="btn btn-primary">Chọn NCC</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($sanPhamDangChonObj): ?>
            <div class="card-chon-ncc">
                <h3 style="margin-bottom: 10px; color: #2c3e50;">
                    Gán nhà cung cấp cho: <span style="color:#2980b9"><?php echo hChonNcc($sanPhamDangChonObj->getMaHienThi() . ' - ' . $sanPhamDangChonObj->getTen()); ?></span>
                </h3>
                <form method="post" action="GD_ChonNhaCungCap.php">
                    <input type="hidden" name="action_luu_ncc" value="1">
                    <input type="hidden" name="ma_san_pham" value="<?php echo (int) $sanPhamDangChonObj->getMa(); ?>">

                    <div style="border: 1px solid #e5e7eb; border-radius: 4px; margin: 12px 0;">
                        <?php if (empty($dsNCCDangHoatDong)): ?>
                            <p style="padding: 12px; color: #7f8c8d;">Hiện không có nhà cung cấp nào đang hoạt động.</p>
                        <?php else: foreach ($dsNCCDangHoatDong as $ncc): ?>
                            <label class="ncc-item">
                                <input type="checkbox" name="ds_ma_ncc[]" value="<?php echo (int) $ncc['ma_nha_cung_cap']; ?>">
                                <span>
                                    <b><?php echo hChonNcc($ncc['ten_nha_cung_cap']); ?></b>
                                    <?php if (!empty($ncc['loai_san_pham_cung_cap'])): ?>
                                        <small style="color:#7f8c8d"> (<?php echo hChonNcc($ncc['loai_san_pham_cung_cap']); ?>)</small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; endif; ?>
                    </div>

                    <div style="text-align: right;">
                        <button type="submit" class="btn btn-success">Lưu</button>
                        <a href="GD_ChonNhaCungCap.php" class="btn btn-secondary">Hủy</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>