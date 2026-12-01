<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
$vaiTroGoc = isset($nguoiDung['vai_tro_goc']) ? $nguoiDung['vai_tro_goc'] : 'NhanVien';
$vaiTroHienThi = $laChuDoanhNghiep ? 'Chủ doanh nghiệp' : ($vaiTroGoc === 'ThuKho' ? 'Thủ kho' : 'Nhân viên');

require_once dirname(__FILE__) . '/../php/Control/nhapKhoController.php';
$ctrl = new NhapKhoController();
$vm = $ctrl->xuLyLichSuNhapKho();

function hLsNk($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lịch sử nhập kho - EIGHT STORE</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 12px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr:hover { background: #f1f5f9; }
        .detail-card { background: #fff; border: 1px solid #3498db; border-radius: 6px; padding: 20px; margin-bottom: 20px; }
    </style>
    <link rel="stylesheet" href="khung-giao-dien.css">
</head>
<body class="giao-dien-chung">
<div class="sidebar">
    <div class="logo">EIGHT STORE</div>
    <a href="GD_TrangChu.php">Trang chủ</a>
    <?php if ($laChuDoanhNghiep): ?>
        <a href="GD_QuanLyBanHang.php">Quản lý Bán Hàng</a>
        <a href="GD_QuanLyNhanVien.php">Quản lý nhân viên</a>
        <a href="GD_QuanLyTonKho.php" class="active" aria-current="page">Quản lý tồn kho</a>
        <a href="GD_DuyetPhieuDatHang.php">Duyệt phiếu đặt hàng</a>
        <a href="GD_XuLyHoanTra.php">Xử lý hoàn trả</a>
        <a href="GD_QuanLyNhaCungCap.php">Quản lý nhà cung cấp</a>
        <a href="GD_BaoCao.php">Báo cáo</a>
    <?php else: ?>
        <a href="GD_QuanLyTonKho.php" class="active" aria-current="page">Quản lý tồn kho</a>
        <a href="GD_LapPhieuDatHang.php">Lập phiếu đặt hàng</a>
        <a href="GD_LichSuDatHang.php">Lịch sử đặt hàng</a>
        <a href="GD_NhapKho.php">Lập phiếu nhập kho</a>
        <a href="GD_LichSuNhapKho.php">Lịch sử nhập kho</a>
    <?php endif; ?>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo hLsNk(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Chào mừng, <b><?php echo hLsNk($nguoiDung['ho_ten']); ?> (<?php echo hLsNk($vaiTroHienThi); ?>)</b></span>
    </div>
    <div class="content">
        <h2>Lịch Sử Nhập Kho</h2>

        <div style="margin-bottom: 12px;">
            <a href="GD_QuanLyTonKho.php" class="btn btn-secondary">&larr; Quay lại Quản lý tồn kho</a>
        </div>

        <?php if ($vm['phieuDangXem']): $pn = $vm['phieuDangXem']; ?>
        <div class="detail-card">
            <h3 style="color:#2c3e50;margin-bottom:10px;">
                Chi tiết phiếu nhập kho: PNK<?php echo str_pad((string)$pn['ma_phieu_nhap'], 4, '0', STR_PAD_LEFT); ?>
            </h3>
            <p><b>Ngày nhập:</b> <?php echo hLsNk($pn['ngay_nhap']); ?> &nbsp;|&nbsp; <b>Nhân viên nhập:</b> <?php echo hLsNk($pn['ten_nv_nhap']); ?></p>
            <p style="margin-top:6px;"><b>Theo phiếu đặt hàng:</b> PDH<?php echo str_pad((string)$pn['ma_phieu_dh'], 4, '0', STR_PAD_LEFT); ?> &nbsp;|&nbsp; <b>Nhà cung cấp:</b> <?php echo hLsNk($pn['ten_nha_cung_cap']); ?></p>

            <table>
                <thead>
                    <tr>
                        <th>Mã SP</th>
                        <th>Tên sản phẩm</th>
                        <th>Số lượng đặt</th>
                        <th>Số lượng thực nhận</th>
                        <th>Đơn giá nhập</th>
                        <th>Thành tiền thực nhập</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $tongTienNhap = 0; foreach ($vm['chiTietDangXem'] as $ct):
                        $thanhTien = $ct['so_luong_thuc_nhan'] * $ct['don_gia'];
                        $tongTienNhap += $thanhTien;
                    ?>
                    <tr>
                        <td>SP<?php echo str_pad((string)$ct['ma_san_pham'], 3, '0', STR_PAD_LEFT); ?></td>
                        <td><b><?php echo hLsNk($ct['ten_san_pham']); ?></b></td>
                        <td><?php echo (int)$ct['so_luong_dat']; ?></td>
                        <td><b style="color:#27ae60;"><?php echo (int)$ct['so_luong_thuc_nhan']; ?></b></td>
                        <td><?php echo number_format($ct['don_gia'], 0, ',', '.'); ?> đ</td>
                        <td><?php echo number_format($thanhTien, 0, ',', '.'); ?> đ</td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="5" style="text-align:right;font-weight:bold;">TỔNG GIÁ TRỊ NHẬP KHO:</td>
                        <td style="color:#e74c3c;font-weight:bold;"><?php echo number_format($tongTienNhap, 0, ',', '.'); ?> đ</td>
                    </tr>
                </tbody>
            </table>
            <div style="text-align:right;margin-top:12px;">
                <a href="GD_LichSuNhapKho.php" class="btn btn-secondary">Đóng chi tiết</a>
            </div>
        </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Mã phiếu nhập</th>
                    <th>Ngày nhập</th>
                    <th>Theo phiếu ĐH</th>
                    <th>Nhà cung cấp</th>
                    <th>Nhân viên nhập</th>
                    <th>Tổng SL thực nhận</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vm['danhSach'])): ?>
                    <tr><td colspan="7" style="text-align:center;color:#777;padding:20px;">Chưa có lịch sử nhập kho.</td></tr>
                <?php else: foreach ($vm['danhSach'] as $row): ?>
                    <tr>
                        <td><b>PNK<?php echo str_pad((string)$row['ma_phieu_nhap'], 4, '0', STR_PAD_LEFT); ?></b></td>
                        <td><?php echo hLsNk($row['ngay_nhap']); ?></td>
                        <td>PDH<?php echo str_pad((string)$row['ma_phieu_dh'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo hLsNk($row['ten_nha_cung_cap']); ?></td>
                        <td><?php echo hLsNk($row['ten_nv_nhap']); ?></td>
                        <td><b><?php echo (int)$row['tong_sl_nhap']; ?></b></td>
                        <td>
                            <a href="GD_LichSuNhapKho.php?id=<?php echo (int)$row['ma_phieu_nhap']; ?>" class="btn btn-primary">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>