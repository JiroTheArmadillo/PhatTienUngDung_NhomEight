<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
if (!$laChuDoanhNghiep) {
    header('Location: GD_TrangChu.php');
    exit;
}

$maNhanVien = (int) $nguoiDung['ma_nhan_vien'];
$tenNhanVien = $nguoiDung['ho_ten'];

require_once dirname(__FILE__) . '/../php/Control/duyetDatHangController.php';
$ctrl = new DuyetDatHangController();
$vm = $ctrl->xuLyDuyetPhieu($maNhanVien);

function hDuyet($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Duyệt phiếu đặt hàng - EIGHT STORE</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #2ecc71; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .alert { padding: 12px 15px; border-radius: 4px; margin: 12px 0; font-size: 14px; }
        .alert-success { background: #eafaf1; color: #1e8449; border: 1px solid #a9dfbf; }
        .alert-danger { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 12px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr:hover { background: #f1f5f9; }
        tr.selected-row { background: #ebf5fb; }
        .detail-card { background: #fff; border: 1px solid #3498db; border-radius: 6px; padding: 20px; margin-bottom: 20px; }
        .detail-card h3 { color: #2c3e50; margin-bottom: 12px; }
        .action-box { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-top: 18px; padding-top: 15px; border-top: 1px solid #eee; }
        .reject-group { flex: 1; min-width: 260px; }
        .reject-group input { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; margin-top: 5px; }
    </style>
    <link rel="stylesheet" href="khung-giao-dien.css">
</head>
<body class="giao-dien-chung">
<div class="sidebar">
    <div class="logo">EIGHT STORE</div>
    <a href="GD_TrangChu.php">Trang chủ</a>
    <a href="GD_QuanLyBanHang.php">Quản lý Bán Hàng</a>
    <a href="GD_QuanLyNhanVien.php">Quản lý nhân viên</a>
    <a href="GD_QuanLyTonKho.php">Quản lý tồn kho</a>
    <a href="GD_DuyetPhieuDatHang.php" class="active" aria-current="page">Duyệt phiếu đặt hàng</a>
    <a href="GD_XuLyHoanTra.php">Xử lý hoàn trả</a>
    <a href="GD_QuanLyNhaCungCap.php">Quản lý nhà cung cấp</a>
    <a href="GD_BaoCao.php">Báo cáo</a>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo hDuyet(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Chào mừng, <b><?php echo hDuyet($tenNhanVien); ?> (Chủ doanh nghiệp)</b></span>
    </div>
    <div class="content">
        <div class="toolbar">
            <h2>Duyệt Phiếu Đề Nghị Đặt Hàng</h2>
            <a href="GD_LichSuDatHang.php" class="btn btn-secondary">Lịch sử đặt hàng</a>
        </div>

        <?php if ($vm['thongBao']): ?>
            <div class="alert alert-<?php echo hDuyet($vm['thongBao'][0]); ?>"><?php echo hDuyet($vm['thongBao'][1]); ?></div>
        <?php endif; ?>

        <?php if ($vm['phieuDangXem']): $p = $vm['phieuDangXem']; ?>
        <div class="detail-card">
            <h3>Chi tiết phiếu đề nghị: PDH<?php echo str_pad((string)$p['ma_phieu'], 4, '0', STR_PAD_LEFT); ?></h3>
            <p><b>Ngày lập:</b> <?php echo hDuyet($p['ngay_lap']); ?> &nbsp;|&nbsp; <b>Nhân viên lập:</b> <?php echo hDuyet($p['ten_nv_lap']); ?></p>
            <p style="margin-top:6px;"><b>Nhà cung cấp:</b> <?php echo hDuyet($p['ten_nha_cung_cap']); ?> &nbsp;|&nbsp; <b>Tổng chi phí:</b> <span style="color:#e74c3c;font-weight:bold;"><?php echo number_format($p['tong_chi_phi'], 0, ',', '.'); ?> đ</span></p>

            <table>
                <thead>
                    <tr>
                        <th>Mã SP</th>
                        <th>Tên sản phẩm</th>
                        <th>Tồn hiện tại</th>
                        <th>Số lượng đặt</th>
                        <th>Đơn giá nhập</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vm['chiTietDangXem'] as $ct): ?>
                    <tr>
                        <td>SP<?php echo str_pad((string)$ct['ma_san_pham'], 3, '0', STR_PAD_LEFT); ?></td>
                        <td><b><?php echo hDuyet($ct['ten_san_pham']); ?></b></td>
                        <td><?php echo (int)$ct['so_luong_ton']; ?></td>
                        <td><b><?php echo (int)$ct['so_luong']; ?></b></td>
                        <td><?php echo number_format($ct['don_gia'], 0, ',', '.'); ?> đ</td>
                        <td><?php echo number_format($ct['so_luong'] * $ct['don_gia'], 0, ',', '.'); ?> đ</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($p['trang_thai'] === 'ChoDuyet'): ?>
            <div class="action-box">
                <form method="post" action="GD_DuyetPhieuDatHang.php">
                    <input type="hidden" name="action" value="duyet">
                    <input type="hidden" name="ma_phieu" value="<?php echo (int)$p['ma_phieu']; ?>">
                    <button type="submit" class="btn btn-success">✓ Duyệt phiếu đặt hàng</button>
                </form>

                <form method="post" action="GD_DuyetPhieuDatHang.php" style="display:flex; flex:1; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                    <input type="hidden" name="action" value="tu_choi">
                    <input type="hidden" name="ma_phieu" value="<?php echo (int)$p['ma_phieu']; ?>">
                    <div class="reject-group">
                        <label style="font-size:13px;font-weight:600;">Lý do từ chối (nếu từ chối):</label>
                        <input type="text" name="ly_do_tu_choi" maxlength="255" placeholder="Nhập lý do từ chối...">
                    </div>
                    <button type="submit" class="btn btn-danger">✕ Từ chối phiếu</button>
                    <a href="GD_DuyetPhieuDatHang.php" class="btn btn-secondary">Đóng</a>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <p style="font-size: 14px; color: #566573;">Danh sách phiếu đề nghị đang chờ phê duyệt:</p>
        <table>
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Ngày lập</th>
                    <th>Nhân viên lập</th>
                    <th>Nhà cung cấp</th>
                    <th>Tổng chi phí</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vm['danhSachChoDuyet'])): ?>
                    <tr><td colspan="7" style="text-align:center;color:#777;padding:20px;">Hiện không có phiếu đề nghị đặt hàng nào đang chờ duyệt.</td></tr>
                <?php else:
                    $idDangXem = $vm['phieuDangXem'] ? (int)$vm['phieuDangXem']['ma_phieu'] : 0;
                    foreach ($vm['danhSachChoDuyet'] as $row):
                ?>
                    <tr class="<?php echo ($idDangXem === (int)$row['ma_phieu']) ? 'selected-row' : ''; ?>">
                        <td><b>PDH<?php echo str_pad((string)$row['ma_phieu'], 4, '0', STR_PAD_LEFT); ?></b></td>
                        <td><?php echo hDuyet($row['ngay_lap']); ?></td>
                        <td><?php echo hDuyet($row['ten_nv_lap']); ?></td>
                        <td><?php echo hDuyet($row['ten_nha_cung_cap']); ?></td>
                        <td><b><?php echo number_format($row['tong_chi_phi'], 0, ',', '.'); ?> đ</b></td>
                        <td><span style="color:#e67e22;font-weight:600;">Chờ duyệt</span></td>
                        <td>
                            <a href="GD_DuyetPhieuDatHang.php?id=<?php echo (int)$row['ma_phieu']; ?>" class="btn btn-primary">Xem &amp; Duyệt</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>