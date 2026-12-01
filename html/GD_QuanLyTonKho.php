<?php
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDungDangNhap = XacThuc::yeuCauDangNhap();
$laChuDoanhNghiep = isset($nguoiDungDangNhap['vai_tro']) && $nguoiDungDangNhap['vai_tro'] === 'ChuDoanhNghiep';
$vaiTroGoc = isset($nguoiDungDangNhap['vai_tro_goc']) ? $nguoiDungDangNhap['vai_tro_goc'] : 'NhanVien';
$vaiTroHienThi = $laChuDoanhNghiep ? 'Chủ doanh nghiệp' : ($vaiTroGoc === 'ThuKho' ? 'Thủ kho' : 'Nhân viên');

require_once dirname(__FILE__) . '/../php/Control/sanPhamController.php';
$controller = new SanPhamController();
$vm = $controller->xuLy($laChuDoanhNghiep);
$self = basename($_SERVER['SCRIPT_NAME']);

function hTonKho($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function trangThaiSp($status) { return $status === 'HoatDong' ? 'Hoạt động' : 'Ngừng hoạt động'; }
function dinhDangGia($gia) {
    $chuoi = number_format((float) $gia, 2, ',', '.');
    return rtrim(rtrim($chuoi, '0'), ',');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý tồn kho - EIGHT STORE</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin: 15px 0; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #2ecc71; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
        .alert { padding: 12px 15px; border-radius: 4px; margin: 10px 0; font-size: 14px; }
        .alert-success { background: #eafaf1; color: #1e8449; border: 1px solid #a9dfbf; }
        .alert-danger { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 15px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; vertical-align: top; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr:hover { background: #f1f5f9; }
        tr.selected-row { background: #ebf5fb; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-ok { background: #eafaf1; color: #1e8449; }
        .badge-warn { background: #fef5e7; color: #d35400; }
        .badge-low { background: #fdedec; color: #c0392b; }

        /* Khung hiển thị thông tin chi tiết (không phải form) */
        .detail-card { max-width: 640px; background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #3498db; margin-bottom: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .detail-card h3 { color: #2c3e50; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #eee; }
        .detail-grid { display: grid; grid-template-columns: 180px 1fr; row-gap: 10px; column-gap: 12px; font-size: 14px; }
        .detail-label { font-weight: 600; color: #566573; }
        .detail-value { color: #2c3e50; }

        /* Khung form thêm / cập nhật */
        .form-sp { max-width: 600px; background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #d5dbdb; margin-bottom: 20px; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .form-group input[type="text"], .form-group input[type="number"], .form-group select { width: 100%; padding: 9px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-group input[readonly] { background: #f4f6f7; color: #566573; }
        .ncc-checklist { border: 1px solid #ccc; border-radius: 4px; padding: 10px; max-height: 160px; overflow-y: auto; background: #fafafa; }
        .ncc-checklist label { font-weight: normal; display: flex; align-items: center; gap: 8px; margin-bottom: 6px; cursor: pointer; }
        .form-group .error-text { color: #e74c3c; font-size: 12px; margin-top: 4px; }
        .has-error { border-color: #e74c3c !important; }
        .form-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 18px; padding-top: 12px; border-top: 1px solid #eee; }

        .modal-overlay { display: none; position: fixed; z-index: 9999; inset: 0; background: rgba(0,0,0,.5); align-items: center; justify-content: center; padding: 16px; }
        .modal-overlay.is-open { display: flex; }
        .modal-box { width: 100%; max-width: 430px; border-radius: 9px; padding: 24px; background: #fff; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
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
        <input type="hidden" name="csrf_token" value="<?php echo hTonKho(XacThuc::layTokenDangXuat()); ?>">
        <button type="submit">Đăng xuất</button>
    </form>
</div>

<div class="main-content">
    <div class="header">
        <span>Chào mừng, <b><?php echo hTonKho($nguoiDungDangNhap['ho_ten']); ?> (<?php echo hTonKho($vaiTroHienThi); ?>)</b></span>
    </div>
    <div class="content">
        <h2>Quản lý tồn kho &amp; Danh mục sản phẩm</h2>

        <?php if ($vm['thongBao']): ?>
            <div class="alert alert-<?php echo hTonKho($vm['thongBao'][0]); ?>"><?php echo hTonKho($vm['thongBao'][1]); ?></div>
        <?php endif; ?>

        <div class="toolbar">
            <?php if ($laChuDoanhNghiep): ?>
                <a href="<?php echo $self; ?>?action=them" class="btn btn-primary">+ Thêm sản phẩm mới</a>
                <a href="GD_LichSuNhapKho.php" class="btn btn-secondary">Lịch sử nhập kho</a>
            <?php else: ?>
                <a href="GD_ChonNhaCungCap.php" class="btn btn-warning">Chọn nhà cung cấp</a>
                <a href="GD_NhapKho.php" class="btn btn-success">Lập phiếu nhập kho</a>
                <a href="GD_LichSuNhapKho.php" class="btn btn-secondary">Lịch sử nhập kho</a>
            <?php endif; ?>
        </div>

        <?php /* 1. KHUNG XEM CHI TIẾT SẢN PHẨM (HIỆN SAU KHI ẤN NÚT "CHỌN") */ ?>
        <?php if ($laChuDoanhNghiep && $vm['chiTiet']): $ct = $vm['chiTiet']; $dsNccCt = $ct->getDanhSachTenNCC(); ?>
        <div class="detail-card">
            <h3>Thông tin chi tiết sản phẩm</h3>
            <div class="detail-grid">
                <div class="detail-label">Mã sản phẩm:</div>
                <div class="detail-value"><b><?php echo hTonKho($ct->getMaHienThi()); ?></b></div>

                <div class="detail-label">Tên sản phẩm:</div>
                <div class="detail-value"><b><?php echo hTonKho($ct->getTen()); ?></b></div>

                <div class="detail-label">Giá bán:</div>
                <div class="detail-value"><?php echo dinhDangGia($ct->getGiaBan()); ?> VNĐ</div>

                <div class="detail-label">Số lượng tồn hiện tại:</div>
                <div class="detail-value"><b><?php echo (int) $ct->getSoLuongTon(); ?></b></div>

                <div class="detail-label">Mức tồn tối thiểu:</div>
                <div class="detail-value"><?php echo (int) $ct->getMucTonToiThieu(); ?></div>

                <div class="detail-label">Mức tồn mục tiêu:</div>
                <div class="detail-value"><?php echo (int) $ct->getMucTonMucTieu(); ?></div>

                <div class="detail-label">Nhà cung cấp hợp tác:</div>
                <div class="detail-value">
                    <?php if (empty($dsNccCt)): ?>
                        <span class="badge badge-warn">Chưa có nhà cung cấp</span>
                    <?php else: ?>
                        <?php echo hTonKho(implode(', ', $dsNccCt)); ?>
                    <?php endif; ?>
                </div>

                <div class="detail-label">Trạng thái:</div>
                <div class="detail-value"><?php echo hTonKho(trangThaiSp($ct->getTrangThai())); ?></div>
            </div>

            <div class="form-actions">
                <a href="<?php echo $self; ?>?action=sua&amp;id=<?php echo (int) $ct->getMa(); ?>" class="btn btn-primary">Cập nhật thông tin sản phẩm</a>
                <button type="button" class="btn btn-danger btn-xoa" data-ma="<?php echo (int) $ct->getMa(); ?>" data-ten="<?php echo hTonKho($ct->getTen()); ?>">Xóa sản phẩm khỏi kho</button>
                <a href="<?php echo $self; ?>" class="btn btn-secondary">Đóng</a>
            </div>
        </div>
        <?php endif; ?>

        <?php /* 2. KHUNG FORM (CHỈ HIỆN KHI ẤN "+ THÊM SẢN PHẨM MỚI" HOẶC ẤN "CẬP NHẬT THÔNG TIN SẢN PHẨM") */ ?>
        <?php if ($laChuDoanhNghiep && $vm['form']): $f = $vm['form']; $e = $f['errors']; $v = $f['values']; ?>
        <div class="form-sp">
            <h3 style="margin-bottom:12px; color:#2c3e50;">
                <?php echo $f['mode'] === 'them' ? 'Thêm sản phẩm mới vào kho' : 'Cập nhật thông tin sản phẩm'; ?>
            </h3>
            <?php if ($f['loiChung']): ?><div class="alert alert-danger"><?php echo hTonKho($f['loiChung']); ?></div><?php endif; ?>
            <?php if ($e): ?><div class="alert alert-danger">Vui lòng kiểm tra lại các trường được đánh dấu.</div><?php endif; ?>

            <form method="post" action="<?php echo $self; ?>">
                <input type="hidden" name="action" value="<?php echo $f['mode'] === 'sua' ? 'sua' : 'them'; ?>">
                <?php if ($f['mode'] === 'sua'): ?>
                    <input type="hidden" name="ma_san_pham" value="<?php echo (int) $f['ma']; ?>">
                    <div class="form-group">
                        <label>Mã sản phẩm</label>
                        <input type="text" value="SP<?php echo str_pad((string) $f['ma'], 3, '0', STR_PAD_LEFT); ?>" readonly>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Tên sản phẩm *</label>
                    <input type="text" name="ten_san_pham" value="<?php echo hTonKho($v['ten_san_pham']); ?>" maxlength="200" class="<?php echo isset($e['ten']) ? 'has-error' : ''; ?>">
                    <?php if (isset($e['ten'])): ?><div class="error-text"><?php echo hTonKho($e['ten']); ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Giá bán (VNĐ) *</label>
                    <input type="number" name="gia_ban" min="1" step="1" value="<?php echo hTonKho($v['gia_ban']); ?>" class="<?php echo isset($e['gia_ban']) ? 'has-error' : ''; ?>">
                    <?php if (isset($e['gia_ban'])): ?><div class="error-text"><?php echo hTonKho($e['gia_ban']); ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Mức tồn tối thiểu *</label>
                    <input type="number" name="muc_ton_toi_thieu" min="0" value="<?php echo hTonKho($v['muc_ton_toi_thieu']); ?>" class="<?php echo isset($e['muc_ton_toi_thieu']) ? 'has-error' : ''; ?>">
                    <?php if (isset($e['muc_ton_toi_thieu'])): ?><div class="error-text"><?php echo hTonKho($e['muc_ton_toi_thieu']); ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Mức tồn mục tiêu *</label>
                    <input type="number" name="muc_ton_muc_tieu" min="1" value="<?php echo hTonKho($v['muc_ton_muc_tieu']); ?>" class="<?php echo isset($e['muc_ton_muc_tieu']) ? 'has-error' : ''; ?>">
                    <?php if (isset($e['muc_ton_muc_tieu'])): ?><div class="error-text"><?php echo hTonKho($e['muc_ton_muc_tieu']); ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Số lượng tồn hiện tại *</label>
                    <input type="number" name="so_luong_ton" min="0" value="<?php echo hTonKho($v['so_luong_ton']); ?>" class="<?php echo isset($e['so_luong_ton']) ? 'has-error' : ''; ?>">
                    <?php if (isset($e['so_luong_ton'])): ?><div class="error-text"><?php echo hTonKho($e['so_luong_ton']); ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Trạng thái *</label>
                    <select name="trang_thai" class="<?php echo isset($e['trang_thai']) ? 'has-error' : ''; ?>">
                        <option value="HoatDong" <?php echo $v['trang_thai'] === 'HoatDong' ? 'selected' : ''; ?>>Hoạt động</option>
                        <option value="NgungHoatDong" <?php echo $v['trang_thai'] === 'NgungHoatDong' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                    </select>
                </div>

                <?php if ($f['mode'] === 'sua'): ?>
                <div class="form-group">
                    <label>Nhà cung cấp hợp tác</label>
                    <div class="ncc-checklist">
                        <?php if (empty($vm['dsNCCActive'])): ?>
                            <span style="color:#777;font-size:13px">Chưa có nhà cung cấp nào đang hoạt động.</span>
                        <?php else: foreach ($vm['dsNCCActive'] as $ncc):
                            $checked = in_array((int) $ncc['ma_nha_cung_cap'], $v['ds_ma_ncc'], true);
                        ?>
                            <label>
                                <input type="checkbox" name="ds_ma_ncc[]" value="<?php echo (int) $ncc['ma_nha_cung_cap']; ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                <?php echo hTonKho($ncc['ten_nha_cung_cap']); ?>
                            </label>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Lưu</button>
                    <a href="<?php echo $self; ?>" class="btn btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($vm['loiTai']): ?>
            <div class="alert alert-danger"><?php echo hTonKho($vm['loiTai']); ?></div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã SP</th>
                        <th>Tên sản phẩm</th>
                        <th>Giá bán</th>
                        <th>Số lượng tồn</th>
                        <th>Tối thiểu / Mục tiêu</th>
                        <th>Nhà cung cấp</th>
                        <th>Trạng thái</th>
                        <?php if ($laChuDoanhNghiep): ?><th>Thao tác</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$vm['danhSach']): ?>
                        <tr><td colspan="<?php echo $laChuDoanhNghiep ? 8 : 7; ?>" style="text-align:center;color:#777">Chưa có sản phẩm trong kho</td></tr>
                    <?php else:
                        $maDangChon = 0;
                        if ($vm['chiTiet']) $maDangChon = $vm['chiTiet']->getMa();
                        elseif ($vm['form'] && $vm['form']['mode'] === 'sua') $maDangChon = (int) $vm['form']['ma'];

                        foreach ($vm['danhSach'] as $sp):
                            $dsTenNCC = $sp->getDanhSachTenNCC();
                            $tonThap = $sp->getSoLuongTon() <= $sp->getMucTonToiThieu();
                            $dangChon = ($maDangChon === $sp->getMa());
                    ?>
                        <tr class="<?php echo $dangChon ? 'selected-row' : ''; ?>">
                            <td><?php echo hTonKho($sp->getMaHienThi()); ?></td>
                            <td><b><?php echo hTonKho($sp->getTen()); ?></b></td>
                            <td><?php echo dinhDangGia($sp->getGiaBan()); ?> đ</td>
                            <td>
                                <span class="badge <?php echo $tonThap ? 'badge-low' : 'badge-ok'; ?>">
                                    <?php echo (int) $sp->getSoLuongTon(); ?>
                                </span>
                            </td>
                            <td><?php echo (int) $sp->getMucTonToiThieu(); ?> / <?php echo (int) $sp->getMucTonMucTieu(); ?></td>
                            <td>
                                <?php if (empty($dsTenNCC)): ?>
                                    <span class="badge badge-warn">Chưa có nhà cung cấp</span>
                                <?php else: ?>
                                    <?php echo hTonKho(implode(', ', $dsTenNCC)); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo hTonKho(trangThaiSp($sp->getTrangThai())); ?></td>
                            <?php if ($laChuDoanhNghiep): ?>
                            <td>
                                <a href="<?php echo $self; ?>?action=chon&amp;id=<?php echo (int) $sp->getMa(); ?>" class="btn btn-primary">Chọn</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($laChuDoanhNghiep): ?>
<div class="modal-overlay" id="modalXoa" role="dialog" aria-modal="true">
    <div class="modal-box">
        <h3>Xác nhận xóa sản phẩm</h3>
        <p id="noiDungXoa">Bạn có chắc muốn xóa sản phẩm này khỏi kho?</p>
        <form method="post" action="<?php echo $self; ?>" id="formXoa">
            <input type="hidden" name="action" value="xoa">
            <input type="hidden" name="ma_san_pham" id="maXoa">
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="nutHuy">Hủy</button>
                <button type="submit" class="btn btn-danger">Xác nhận xóa</button>
            </div>
        </form>
    </div>
</div>
<script>
(function(){
    var modal = document.getElementById('modalXoa'), ma = document.getElementById('maXoa'), noiDung = document.getElementById('noiDungXoa');
    document.querySelectorAll('.btn-xoa').forEach(function(btn){
        btn.addEventListener('click', function(){
            ma.value = this.getAttribute('data-ma');
            noiDung.textContent = 'Bạn có chắc muốn xóa sản phẩm "' + this.getAttribute('data-ten') + '" khỏi kho?';
            modal.classList.add('is-open');
        });
    });
    document.getElementById('nutHuy').addEventListener('click', function(){ modal.classList.remove('is-open'); });
    modal.addEventListener('click', function(e){ if (e.target === modal) modal.classList.remove('is-open'); });
})();
</script>
<?php endif; ?>
</body>
</html>