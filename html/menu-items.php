<?php
$menuNguoiDung = isset($nguoiDung) && is_array($nguoiDung)
    ? $nguoiDung
    : (isset($nguoiDungDangNhap) && is_array($nguoiDungDangNhap) ? $nguoiDungDangNhap : array());
$menuLaChuDoanhNghiep = isset($menuNguoiDung['vai_tro']) && $menuNguoiDung['vai_tro'] === 'ChuDoanhNghiep';
$menuVaiTroGoc = isset($menuNguoiDung['vai_tro_goc'])
    ? $menuNguoiDung['vai_tro_goc']
    : (isset($menuNguoiDung['vai_tro']) ? $menuNguoiDung['vai_tro'] : 'NhanVien');
$menuQuyenHienTai = $menuLaChuDoanhNghiep ? 'ChuDoanhNghiep' : $menuVaiTroGoc;
$menuTrangHienTai = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : '';

$menu = array(
    array(
        'ten' => 'Quản lý ca làm việc',
        'file' => 'GD_QuanLyCaLamViec.php',
        // 'quyen' => array('ChuDoanhNghiep', 'ThuNgan', 'NhanVien')
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan')

    ),
    array(
        'ten' => 'Quản lý Bán Hàng',
        'file' => 'GD_QuanLyBanHang.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan'),
        'active_files' => array('GD_QuanLyBanHang.php', 'GD_DanhSachDonHang.php')
    ),
    array(
        'ten' => $menuLaChuDoanhNghiep ? 'Quản lý nhân viên' : 'Thông tin cá nhân',
        'file' => 'GD_QuanLyNhanVien.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuNgan', 'ThuKho', 'NhanVien')
    ),
    array(
        'ten' => 'Quản lý tồn kho',
        'file' => 'GD_QuanLyTonKho.php',
        'quyen' => array('ChuDoanhNghiep', 'ThuKho'),
        'active_files' => array('GD_QuanLyTonKho.php', 'GD_ChonNhaCungCap.php')
    ),
    array(
        'ten' => 'Lập phiếu đặt hàng',
        'file' => 'GD_LapPhieuDatHang.php',
        'quyen' => array('ThuKho','ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Lịch sử đặt hàng',
        'file' => 'GD_LichSuDatHang.php',
        'quyen' => array('ThuKho','ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Lập phiếu nhập kho',
        'file' => 'GD_NhapKho.php',
        'quyen' => array('ThuKho','ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Lịch sử nhập kho',
        'file' => 'GD_LichSuNhapKho.php',
        'quyen' => array('ThuKho','ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Duyệt phiếu đặt hàng',
        'file' => 'GD_DuyetPhieuDatHang.php',
        'quyen' => array('ChuDoanhNghiep')
    ),
    // array(
    //     'ten' => 'Xử lý hoàn trả',
    //     'file' => 'GD_XuLyHoanTra.php',
    //     'quyen' => array('ChuDoanhNghiep', 'ThuNgan')
    // ),
    array(
        'ten' => 'Quản lý Nhà Cung cấp',
        'file' => 'GD_QuanLyNhaCungCap.php',
        'quyen' => array('ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Quản lý khuyến mãi',
        'file' => 'GD_QuanLyChuongTrinhKhuyenMai.php',
        'quyen' => array('ChuDoanhNghiep')
    ),
    array(
        'ten' => 'Báo cáo',
        'file' => 'GD_BaoCao.php',
        'quyen' => array('ChuDoanhNghiep'),
        'active_files' => array('GD_BaoCao.php', 'Form_BaoCaoCa.php', 'Form_BaoCaoNhanVien.php')
    )
);

if ($menuTrangHienTai === 'GD_TrangChu.php') {
    echo '<a href="GD_TrangChu.php" class="active" aria-current="page">Trang chủ</a>';
} else {
    echo '<a href="GD_TrangChu.php">Trang chủ</a>';
}

foreach ($menu as $muc) {
    if (!in_array($menuQuyenHienTai, $muc['quyen'], true)) continue;

    $cacTrangActive = isset($muc['active_files']) ? $muc['active_files'] : array($muc['file']);
    $dangActive = in_array($menuTrangHienTai, $cacTrangActive, true);
    $href = htmlspecialchars($muc['file'], ENT_QUOTES, 'UTF-8');
    $ten = htmlspecialchars($muc['ten'], ENT_QUOTES, 'UTF-8');

    if (is_file(dirname(__FILE__) . '/' . $muc['file'])) {
        echo '<a href="' . $href . '"' . ($dangActive ? ' class="active" aria-current="page"' : '') . '>' . $ten . '</a>';
    } else {
        echo '<span class="side-disabled"' . ($dangActive ? ' aria-current="page"' : '') . '>' . $ten . '</span>';
    }
}
?>
