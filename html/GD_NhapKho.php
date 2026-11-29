<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
if ($laChuDoanhNghiep) {
    header('Location: GD_QuanLyTonKho.php');
    exit;
}

$maNhanVien = (int) $nguoiDung['ma_nhan_vien'];
$tenNhanVien = $nguoiDung['ho_ten'];

require_once dirname(__FILE__) . '/../php/Control/nhapKhoController.php';
$ctrl = new NhapKhoController();
$vm = $ctrl->xuLyLapPhieuNhap($maNhanVien);

function hNhapKho($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lập phiếu nhập kho - EIGHT STORE</title>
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
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 12px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr.selected-row { background: #ebf5fb; }
        .card-nhap { background: #fff; border: 1px solid #2ecc71; border-radius: 6px; padding: 20px; margin-top: 20px; }
        input[type="number"] { padding: 6px 10px; border: 1px solid #ccc; border-radius: 4px; width: 100px; }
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
        <input type="hidden" name="csrf_token" value="<?php echo hNhapKho(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Nhân viên thao tác: <b><?php echo hNhapKho($tenNhanVien); ?></b></span>
    </div>
    <div class="content">
        <h2>Lập Phiếu Nhập Kho</h2>

        <div style="margin-bottom: 12px;">
            <a href="GD_QuanLyTonKho.php" class="btn btn-secondary">&larr; Quay lại Quản lý tồn kho</a>
            <a href="GD_LichSuNhapKho.php" class="btn btn-primary">Xem lịch sử nhập kho</a>
        </div>

        <?php if ($vm['thongBao']): ?>
            <div class="alert alert-<?php echo hNhapKho($vm['thongBao'][0]); ?>"><?php echo hNhapKho($vm['thongBao'][1]); ?></div>
        <?php endif; ?>

        <?php if (empty($vm['danhSachPhieuChoNhap'])): ?>
            <div class="alert alert-info">Hiện không có phiếu đề nghị đặt hàng nào đã duyệt đang chờ nhập kho.</div>
        <?php else: ?>
            <p style="font-size: 14px; color: #566573;">Chọn một phiếu đề nghị đặt hàng đã được duyệt để tiến hành nhập kho:</p>
            <table>
                <thead>
                    <tr>
                        <th>Mã phiếu ĐH</th>
                        <th>Ngày lập</th>
                        <th>Ngày duyệt</th>
                        <th>Người duyệt</th>
                        <th>Nhà cung cấp</th>
                        <th>Tổng chi phí</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vm['danhSachPhieuChoNhap'] as $row): ?>
                    <tr class="<?php echo ($vm['maPhieuDHChon'] === (int)$row['ma_phieu']) ? 'selected-row' : ''; ?>">
                        <td><b>PDH<?php echo str_pad((string)$row['ma_phieu'], 4, '0', STR_PAD_LEFT); ?></b></td>
                        <td><?php echo hNhapKho($row['ngay_lap']); ?></td>
                        <td><?php echo hNhapKho($row['ngay_duyet']); ?></td>
                        <td><?php echo hNhapKho($row['ten_nv_duyet']); ?></td>
                        <td><?php echo hNhapKho($row['ten_nha_cung_cap']); ?></td>
                        <td><?php echo number_format($row['tong_chi_phi'], 0, ',', '.'); ?> đ</td>
                        <td>
                            <a href="GD_NhapKho.php?ma_dh=<?php echo (int)$row['ma_phieu']; ?>" class="btn btn-primary">Chọn nhập kho</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($vm['maPhieuDHChon'] > 0 && !empty($vm['chiTietPhieuDH'])): ?>
            <div class="card-nhap">
                <h3 style="color:#27ae60;margin-bottom:10px;">
                    Xác nhận số lượng thực nhận cho phiếu PDH<?php echo str_pad((string)$vm['maPhieuDHChon'], 4, '0', STR_PAD_LEFT); ?>
                </h3>
                <form method="post" action="GD_NhapKho.php">
                    <input type="hidden" name="action_nhap_kho" value="1">
                    <input type="hidden" name="ma_phieu_dh" value="<?php echo (int)$vm['maPhieuDHChon']; ?>">

                    <table>
                        <thead>
                            <tr>
                                <th>Mã SP</th>
                                <th>Tên sản phẩm</th>
                                <th>Tồn hiện tại</th>
                                <th>Số lượng đặt</th>
                                <th>Số lượng thực nhận *</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vm['chiTietPhieuDH'] as $ct):
                                $maCT = (int)$ct['ma_chi_tiet_dh'];
                                $slDat = (int)$ct['so_luong_dat'];
                            ?>
                            <tr>
                                <td>SP<?php echo str_pad((string)$ct['ma_san_pham'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td><b><?php echo hNhapKho($ct['ten_san_pham']); ?></b></td>
                                <td><?php echo (int)$ct['so_luong_ton']; ?></td>
                                <td><b><?php echo $slDat; ?></b></td>
                                <td>
                                    <input type="number" name="so_luong_thuc_nhan[<?php echo $maCT; ?>]" min="1" max="<?php echo $slDat; ?>" value="<?php echo $slDat; ?>" required>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="text-align:right;margin-top:16px;">
                        <button type="submit" class="btn btn-success">Xác nhận nhập kho</button>
                        <a href="GD_NhapKho.php" class="btn btn-secondary">Hủy</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>