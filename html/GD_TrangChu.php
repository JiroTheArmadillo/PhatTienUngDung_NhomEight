<?php
/**
 * GIAO DIỆN TRANG CHỦ - EIGHT STORE
 * Hiển thị menu điều hướng phân quyền theo vai trò tài khoản (QuanLy/ChuDoanhNghiep, ThuKho, ThuNgan, NhanVien).
 * Tương thích PHP 5.2 trở lên.
 */
require_once dirname(__FILE__) . '/../php/XacThuc.php';
require_once dirname(__FILE__) . '/../db.php';

require_once dirname(__FILE__) . '/../php/Repository/CaLamViecRepository.php';
$nguoiDung = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDung['vai_tro']) && $nguoiDung['vai_tro'] === 'ChuDoanhNghiep';
$tenNguoiDung = isset($nguoiDung['ho_ten']) ? $nguoiDung['ho_ten'] : '';
$tenTaiKhoan = isset($nguoiDung['ten_dang_nhap']) ? $nguoiDung['ten_dang_nhap'] : '';
$vaiTroGoc = isset($nguoiDung['vai_tro_goc']) ? $nguoiDung['vai_tro_goc'] : 'NhanVien';

if ($laChuDoanhNghiep) {
    $vaiTroHienThi = 'Chủ doanh nghiệp';
} elseif ($vaiTroGoc === 'ThuNgan') {
    $vaiTroHienThi = 'Thu ngân';
} elseif ($vaiTroGoc === 'ThuKho') {
    $vaiTroHienThi = 'Thủ kho';
} else {
    $vaiTroHienThi = 'Nhân viên';
}

function hTrangChu($chuoi)
{
    return htmlspecialchars((string) $chuoi, ENT_QUOTES, 'UTF-8');
}

// Đọc số liệu thống kê thực từ CSDL khi đăng nhập bằng tài khoản Chủ doanh nghiệp (QuanLy)
$soSanPhamTrongKho = '—';
$soHoaDonDaThanhToan = '—';
$tongDoanhThu = '—';
$loiThongKe = false;

if ($laChuDoanhNghiep) {
    try {
        $soLuongTon = eightmart_mysqli_fetch_value(
            eightmart_mysqli_execute('SELECT COALESCE(SUM(SoLuongTon), 0) FROM SanPham')
        );
        $soHoaDon = eightmart_mysqli_fetch_value(
            eightmart_mysqli_execute("SELECT COUNT(DISTINCT HoaDonID) FROM ThanhToan WHERE TrangThai IN ('DaThanhToan', 'ThanhCong')")
        );
        $doanhThu = eightmart_mysqli_fetch_value(
            eightmart_mysqli_execute("SELECT COALESCE(SUM(SoTien), 0) FROM ThanhToan WHERE TrangThai IN ('DaThanhToan', 'ThanhCong')")
        );
        $soSanPhamTrongKho = number_format((float) $soLuongTon, 0, ',', '.');
        $soHoaDonDaThanhToan = number_format((float) $soHoaDon, 0, ',', '.');
        $tongDoanhThu = number_format((float) $doanhThu, 0, ',', '.') . ' đ';
    } catch (Exception $e) {
        error_log('[TrangChu] Khong the tai thong ke: ' . $e->getMessage());
        $loiThongKe = true;
    }
}

$quyenHienTai = $laChuDoanhNghiep ? 'ChuDoanhNghiep' : $vaiTroGoc;

// Cấu hình danh sách menu chính của hệ thống theo đúng phân quyền từng vai trò
$menuTrangChu = array(
    array(
        'ten' => 'Quản lý Bán Hàng',
        'file' => 'GD_QuanLyBanHang.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan')
    ),
    array(
        'ten' => $laChuDoanhNghiep ? 'Quản lý nhân viên' : 'Thông tin cá nhân',
        'file' => 'GD_QuanLyNhanVien.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan', 'ThuKho', 'NhanVien')
    ),
    array(
        'ten' => 'Quản lý tồn kho',
        'file' => 'GD_QuanLyTonKho.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuKho')
    ),
    array(
        'ten' => 'Lập phiếu đặt hàng',
        'file' => 'GD_LapPhieuDatHang.php',
        'quyen' => array('ThuKho')
    ),

    
    array(
        'ten' => 'Lịch sử đặt hàng',
        'file' => 'GD_LichSuDatHang.php',
        'quyen' => array('ThuKho')
    ),
    array(
        'ten' => 'Lập phiếu nhập kho',
        'file' => 'GD_NhapKho.php',
        'quyen' => array('ThuKho')
    ),
    array(
        'ten' => 'Lịch sử nhập kho',
        'file' => 'GD_LichSuNhapKho.php',
        'quyen' => array('ThuKho')
    ),

    array(
        'ten' => 'Duyệt phiếu đặt hàng',
        'file' => 'GD_DuyetPhieuDatHang.php',
        'quyen' => array('ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Xử lý hoàn trả',
        'file' => 'GD_XuLyHoanTra.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan')
    ),
    array(
        'ten' => 'Quản lý Nhà Cung cấp',
        'file' => 'GD_QuanLyNhaCungCap.php',
        'quyen' => array('ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Báo cáo',
        'file' => 'GD_BaoCao.php',
        'quyen' => array('ChuDoanhNghiep')
    )
// Ca làm việc hiện tại của nhân viên đang đăng nhập (hiển thị ở thẻ "Ca làm việc"); null nếu không tải được.
$caDangMo = null;
$daTaiTrangThaiCa = false;
try {
    $maNhanVienCa = isset($nguoiDung['ma_nhan_vien']) ? (int) $nguoiDung['ma_nhan_vien'] : 0;
    if ($maNhanVienCa > 0) {
        $repCa = new CaLamViecRepository();
        $caDangMo = $repCa->layCaDangMo($maNhanVienCa);
        $daTaiTrangThaiCa = true;
    }
} catch (Exception $e) {
    error_log('[TrangChu] Khong the tai trang thai ca lam viec: ' . $e->getMessage());
}

// Giữ các mục menu đúng theo giao diện HTML mẫu.
// Chuc nang chua co file: hien thi nhan nhung khong dan den trang 404.
$menuTrangChu = array(
    array('ten' => 'Quản lý ca làm việc', 'file' => 'GD_QuanLyCaLamViec.php', 'chiChu' => false),
    array('ten' => 'Quản lý Bán Hàng', 'file' => 'GD_QuanLyBanHang.php', 'chiChu' => false),
    array('ten' => $laChuDoanhNghiep ? 'Quản lý nhân viên' : 'Thông tin cá nhân', 'file' => 'GD_QuanLyNhanVien.php', 'chiChu' => true),
    array('ten' => 'Lập phiếu đặt hàng', 'file' => 'GD_LapPhieuDatHang.php', 'chiChu' => false),
    array('ten' => 'Duyệt phiếu đặt hàng', 'file' => 'GD_DuyetPhieuDatHang.php', 'chiChu' => false),
    array('ten' => 'Xử lý hoàn trả', 'file' => 'GD_XuLyHoanTra.php', 'chiChu' => false),
    array('ten' => 'Quản lý Nhà Cung cấp', 'file' => 'GD_QuanLyNhaCungCap.php', 'chiChu' => false),
    array('ten' => 'Báo cáo', 'file' => 'GD_BaoCao.php', 'chiChu' => false)
);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang Chủ - Hệ Thống Quản Lý Cửa Hàng</title>
    <style>
        * { margin: 0; padding: 0; }
        .main-content .content h2 { text-align: center; }
        .info-card {
            background: white;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 15px;
        }
        .stats-heading {
            margin-top: 30px;
            margin-bottom: 10px;
            color: #2c3e50;
            font-size: 18px;
        }
        .stats-container { display: flex; margin-top: 20px; }
        .stat-box {
            flex: 1;
            min-width: 0;
            background: white;
            padding: 20px;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border-left: 4px solid #3498db;
        }
        .stat-box h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .stat-box .number {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            overflow-wrap: anywhere;
        }
        .stats-warning { margin: 15px 20px; color: #a65008; font-size: 13px; }
        @media (max-width: 840px) {
            .stats-container { flex-wrap: wrap; }
            .stat-box { flex: 1 1 180px; }
        }
        @media (max-width: 540px) {
            .stats-container { display: block; }
            .stat-box { margin-bottom: 8px; }
        }
    </style>
    <link rel="stylesheet" href="khung-giao-dien.css">
</head>
<body class="giao-dien-chung">
    <aside class="sidebar">
        <div class="logo">EIGHT STORE</div>
        <a href="GD_TrangChu.php" class="active" aria-current="page">Trang chủ</a>
        <?php foreach ($menuTrangChu as $muc): ?>
            <?php if (!in_array($quyenHienTai, $muc['quyen'], true)) continue; ?>
            <?php if (!$laChuDoanhNghiep && $muc['file'] !== 'GD_QuanLyNhanVien.php' && $muc['file'] !== 'GD_QuanLyCaLamViec.php') continue; ?>
            <?php if (is_file(dirname(__FILE__) . '/' . $muc['file'])): ?>
                <a href="<?php echo hTrangChu($muc['file']); ?>"><?php echo hTrangChu($muc['ten']); ?></a>
            <?php else: ?>
                <span class="side-disabled" title="Chức năng chưa khả dụng"><?php echo hTrangChu($muc['ten']); ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
        <form class="logout" method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?php echo hTrangChu(XacThuc::layTokenDangXuat()); ?>">
            <button type="submit">Đăng xuất</button>
        </form>
    </aside>

    <main class="main-content">
        <div class="header">
            <div class="user-info">Chào mừng, <b><?php echo hTrangChu($tenNguoiDung); ?> (<?php echo hTrangChu($vaiTroHienThi); ?>)</b></div>
        </div>
        <div class="content">
            <h2>Tổng Quan Hệ Thống</h2>

            <div class="info-card">
                <b>🏪 Giới thiệu cửa hàng:</b>
                Chào mừng bạn đến với hệ thống quản lý chuỗi Cửa hàng Tiện lợi <b>EIGHT Store</b>.
                Hệ thống hỗ trợ tối ưu hóa quy trình bán hàng, kiểm soát kho hàng, quản lý nhân sự
                và theo dõi doanh thu một cách nhanh chóng, minh bạch.
            </div>

            <div class="info-card">
                <b>👤 Thông tin tài khoản hiện tại:</b>
                <span>Tên tài khoản: <b><?php echo hTrangChu($tenTaiKhoan); ?></b></span>
                <span class="divider">|</span>
                <span>Họ và tên: <b><?php echo hTrangChu($tenNguoiDung); ?></b></span>
                <span class="divider">|</span>
                <span>Vai trò: <b><?php echo hTrangChu($vaiTroHienThi); ?></b></span>
            </div>

            <?php if ($daTaiTrangThaiCa): ?>
            <div class="info-card">
                <b>🕒 Ca làm việc:</b>
                <?php if ($caDangMo !== null): ?>
                    <span>Đang mở - Ca #<?php echo (int) $caDangMo['ma_ca']; ?>, bắt đầu lúc <b><?php echo hTrangChu(date('d/m/Y H:i', strtotime($caDangMo['bat_dau']))); ?></b></span>
                <?php else: ?>
                    <span>Bạn chưa có ca làm việc đang mở.</span>
                <?php endif; ?>
                <a style="display:inline-block;margin-left:12px;color:#168f8b" href="GD_QuanLyCaLamViec.php">Quản lý ca làm việc</a>
            </div>
            <?php endif; ?>

            <?php if ($laChuDoanhNghiep): ?>
            <h3 class="stats-heading">Thống kê hoạt động kinh doanh</h3>
            <div class="stats-container">
                <div class="stat-box" style="border-left-color: #3498db;">
                    <h3>Sản phẩm trong kho</h3>
                    <div class="number"><?php echo hTrangChu($soSanPhamTrongKho); ?></div>
                </div>
                <div class="stat-box" style="border-left-color: #2ecc71;">
                    <h3>Hóa đơn đã thanh toán</h3>
                    <div class="number"><?php echo hTrangChu($soHoaDonDaThanhToan); ?></div>
                </div>
                <div class="stat-box" style="border-left-color: #e67e22;">
                    <h3>Tổng doanh thu</h3>
                    <div class="number"><?php echo hTrangChu($tongDoanhThu); ?></div>
                </div>
            </div>
            <?php if ($loiThongKe): ?>
                <p class="stats-warning">Chưa tải được dữ liệu thống kê. Vui lòng kiểm tra kết nối MySQL.</p>
            <?php endif; ?>
            <?php else: ?>
                <div class="info-card">
                    <b>Thông tin của bạn:</b> Bạn chỉ được xem và cập nhật hồ sơ của chính mình.
                    <a style="display:inline-block;margin-left:12px;color:#168f8b" href="GD_QuanLyNhanVien.php?action=sua&amp;id=<?php echo (int)$nguoiDung['ma_nhan_vien']; ?>">Sửa thông tin cá nhân</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>