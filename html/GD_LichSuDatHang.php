<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
$vaiTroGoc = isset($nguoiDung['vai_tro_goc']) ? $nguoiDung['vai_tro_goc'] : 'NhanVien';
$vaiTroHienThi = $laChuDoanhNghiep ? 'Chủ doanh nghiệp' : ($vaiTroGoc === 'ThuKho' ? 'Thủ kho' : 'Nhân viên');

require_once dirname(__FILE__) . '/../php/Control/duyetDatHangController.php';
$ctrl = new DuyetDatHangController();
$vm = $ctrl->xuLyLichSuDatHang();

function hLsDh($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function nhanTrangThaiPhieu($row) {
    if ($row['trang_thai'] === 'ChoDuyet') return '<span style="color:#e67e22;font-weight:600;">Chờ duyệt</span>';
    if ($row['trang_thai'] === 'TuChoi') return '<span style="color:#e74c3c;font-weight:600;">Từ chối</span>';
    if ((int)$row['da_nhap_kho'] > 0) return '<span style="color:#27ae60;font-weight:600;">Đã duyệt (Đã nhập kho)</span>';
    return '<span style="color:#2980b9;font-weight:600;">Đã duyệt (Chờ nhập kho)</span>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lịch sử đặt hàng - EIGHT STORE</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }
        .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px; }
        .btn { padding: 7px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-outline { background: #fff; color: #2c3e50; border: 1px solid #ccc; }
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
        <a href="GD_QuanLyTonKho.php">Quản lý tồn kho</a>
        <a href="GD_DuyetPhieuDatHang.php" class="active" aria-current="page">Duyệt phiếu đặt hàng</a>
        <a href="GD_XuLyHoanTra.php">Xử lý hoàn trả</a>
        <a href="GD_QuanLyNhaCungCap.php">Quản lý nhà cung cấp</a>
        <a href="GD_BaoCao.php">Báo cáo</a>
    <?php else: ?>
        <a href="GD_QuanLyTonKho.php">Quản lý tồn kho</a>
        <a href="GD_LapPhieuDatHang.php">Lập phiếu đặt hàng</a>
        <a href="GD_LichSuDatHang.php" class="active" aria-current="page">Lịch sử đặt hàng</a>
        <a href="GD_NhapKho.php">Lập phiếu nhập kho</a>
        <a href="GD_LichSuNhapKho.php">Lịch sử nhập kho</a>
    <?php endif; ?>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo hLsDh(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Chào mừng, <b><?php echo hLsDh($nguoiDung['ho_ten']); ?> (<?php echo hLsDh($vaiTroHienThi); ?>)</b></span>
    </div>
    <div class="content">
        <h2>Lịch Sử Phiếu Đề Nghị Đặt Hàng</h2>

        <div class="filter-bar">
            <a href="GD_LichSuDatHang.php" class="btn <?php echo $vm['trangThaiLoc'] === '' ? 'btn-primary' : 'btn-outline'; ?>">Tất cả</a>
            <a href="GD_LichSuDatHang.php?trang_thai=ChoDuyet" class="btn <?php echo $vm['trangThaiLoc'] === 'ChoDuyet' ? 'btn-primary' : 'btn-outline'; ?>">Chờ duyệt</a>
            <a href="GD_LichSuDatHang.php?trang_thai=DaDuyet" class="btn <?php echo $vm['trangThaiLoc'] === 'DaDuyet' ? 'btn-primary' : 'btn-outline'; ?>">Đã duyệt</a>
            <a href="GD_LichSuDatHang.php?trang_thai=TuChoi" class="btn <?php echo $vm['trangThaiLoc'] === 'TuChoi' ? 'btn-primary' : 'btn-outline'; ?>">Từ chối</a>
            <a href="<?php echo $laChuDoanhNghiep ? 'GD_DuyetPhieuDatHang.php' : 'GD_LapPhieuDatHang.php'; ?>" class="btn btn-secondary">&larr; Quay lại</a>
        </div>

        <?php if ($vm['phieuDangXem']): $p = $vm['phieuDangXem']; ?>
        <div class="detail-card">
            <h3 style="margin-bottom:10px;color:#2c3e50;">Chi tiết phiếu: PDH<?php echo str_pad((string)$p['ma_phieu'], 4, '0', STR_PAD_LEFT); ?></h3>
            <p><b>Ngày lập:</b> <?php echo hLsDh($p['ngay_lap']); ?> &nbsp;|&nbsp; <b>Người lập:</b> <?php echo hLsDh($p['ten_nv_lap']); ?></p>
            <p style="margin-top:6px;"><b>Nhà cung cấp:</b> <?php echo hLsDh($p['ten_nha_cung_cap']); ?> &nbsp;|&nbsp; <b>Trạng thái:</b> <?php echo nhanTrangThaiPhieu($p); ?></p>
            <?php if (!empty($p['ten_nv_duyet'])): ?>
                <p style="margin-top:6px;"><b>Người duyệt:</b> <?php echo hLsDh($p['ten_nv_duyet']); ?> (<?php echo hLsDh($p['ngay_duyet']); ?>)</p>
            <?php endif; ?>
            <?php if (!empty($p['ly_do_tu_choi'])): ?>
                <p style="margin-top:6px;color:#c0392b;"><b>Lý do từ chối:</b> <?php echo hLsDh($p['ly_do_tu_choi']); ?></p>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Tên sản phẩm</th>
                        <th>Số lượng đặt</th>
                        <th>Đơn giá nhập</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vm['chiTietDangXem'] as $ct): ?>
                    <tr>
                        <td><b><?php echo hLsDh($ct['ten_san_pham']); ?></b></td>
                        <td><?php echo (int)$ct['so_luong']; ?></td>
                        <td><?php echo number_format($ct['don_gia'], 0, ',', '.'); ?> đ</td>
                        <td><?php echo number_format($ct['so_luong'] * $ct['don_gia'], 0, ',', '.'); ?> đ</td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align:right;font-weight:bold;">TỔNG CHI PHÍ:</td>
                        <td style="color:#e74c3c;font-weight:bold;"><?php echo number_format($p['tong_chi_phi'], 0, ',', '.'); ?> đ</td>
                    </tr>
                </tbody>
            </table>
            <div style="text-align:right;margin-top:12px;">
                <a href="GD_LichSuDatHang.php<?php echo $vm['trangThaiLoc'] !== '' ? '?trang_thai=' . hLsDh($vm['trangThaiLoc']) : ''; ?>" class="btn btn-secondary">Đóng chi tiết</a>
            </div>
        </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Ngày lập</th>
                    <th>Người lập</th>
                    <th>Nhà cung cấp</th>
                    <th>Tổng chi phí</th>
                    <th>Trạng thái</th>
                    <th>Ghi chú / Lý do</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vm['danhSach'])): ?>
                    <tr><td colspan="8" style="text-align:center;color:#777;padding:20px;">Không có dữ liệu lịch sử đặt hàng.</td></tr>
                <?php else: foreach ($vm['danhSach'] as $row): ?>
                    <tr>
                        <td><b>PDH<?php echo str_pad((string)$row['ma_phieu'], 4, '0', STR_PAD_LEFT); ?></b></td>
                        <td><?php echo hLsDh($row['ngay_lap']); ?></td>
                        <td><?php echo hLsDh($row['ten_nv_lap']); ?></td>
                        <td><?php echo hLsDh($row['ten_nha_cung_cap']); ?></td>
                        <td><?php echo number_format($row['tong_chi_phi'], 0, ',', '.'); ?> đ</td>
                        <td><?php echo nhanTrangThaiPhieu($row); ?></td>
                        <td><?php echo !empty($row['ly_do_tu_choi']) ? hLsDh($row['ly_do_tu_choi']) : '—'; ?></td>
                        <td>
                            <a href="GD_LichSuDatHang.php?<?php echo $vm['trangThaiLoc'] !== '' ? 'trang_thai=' . hLsDh($vm['trangThaiLoc']) . '&amp;' : ''; ?>id=<?php echo (int)$row['ma_phieu']; ?>" class="btn btn-primary">Chi tiết</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>