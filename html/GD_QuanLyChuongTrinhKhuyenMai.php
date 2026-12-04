<?php
// ============================================================
// GD_QuanLyKhuyenMai.php: giao diện quản lý chương trình khuyến mãi.
// Giao diện chỉ HIỂN THỊ. Mọi xử lý nằm ở Controller.
// ============================================================

// --- PHẦN 1: đầu file, chạy trước khi in HTML ---

// Nạp file kiểm tra đăng nhập; chưa đăng nhập sẽ bị chuyển sang trang đăng nhập.
require_once dirname(__FILE__) . '/../php/XacThuc.php';
$nguoiDungDangNhap = XacThuc::yeuCauDangNhap();
if (!isset($nguoiDungDangNhap['vai_tro']) || $nguoiDungDangNhap['vai_tro'] !== 'ChuDoanhNghiep') {
    header('Location: GD_TrangChu.php');
    exit;
}

// Nạp controller khuyến mãi rồi gọi xuLy() để lấy "cái khay" $vm
// ($vm gồm: danhSach, thongBao, loiTai, form).
require_once dirname(__FILE__) . '/../php/Control/chuongTrinhKhuyenMaiController.php';
$controller = new ChuongTrinhKhuyenMaiController();
$vm = $controller->xuLy();
$laChuDoanhNghiep = isset($nguoiDungDangNhap['vai_tro']) && $nguoiDungDangNhap['vai_tro'] === 'ChuDoanhNghiep';

// Tên file hiện tại (GD_QuanLyKhuyenMai.php), dùng cho link và action của form
// để mọi thao tác đều gửi về chính trang này.
$self = basename($_SERVER['SCRIPT_NAME']);
$menuTrangChu = array(
    array('ten' => 'Quản lý Bán Hàng', 'file' => 'GD_QuanLyBanHang.php', 'chiChu' => true),
    array('ten' => $laChuDoanhNghiep ? 'Quản lý nhân viên' : 'Thông tin cá nhân', 'file' => 'GD_QuanLyNhanVien.php', 'chiChu' => false),
    array('ten' => 'Lập phiếu đặt hàng', 'file' => 'GD_LapPhieuDatHang.php', 'chiChu' => true),
    array('ten' => 'Duyệt phiếu đặt hàng', 'file' => 'GD_DuyetPhieuDatHang.php', 'chiChu' => true),
    array('ten' => 'Xử lý hoàn trả', 'file' => 'GD_XuLyHoanTra.php', 'chiChu' => true),
    array('ten' => 'Quản lý Nhà Cung cấp', 'file' => 'GD_QuanLyNhaCungCap.php', 'chiChu' => true),
    array('ten' => 'Quản lý chương trình khuyến mãi', 'file' => 'GD_QuanLyChuongTrinhKhuyenMai.php', 'chiChu' => true),
    array('ten' => 'Báo cáo', 'file' => 'GD_BaoCao.php', 'chiChu' => true)
);

// Hàm h(): chống XSS. Mọi dữ liệu in ra HTML đều phải đi qua hàm này.
function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

// Đổi mã hình thức trong DB thành chữ tiếng Việt để hiển thị.
function tenHinhThuc($ma) { return $ma === 'PhanTram' ? 'Phần trăm' : 'Số tiền'; }

// Đổi mã trạng thái thành chữ tiếng Việt.
function tenTrangThai($ma) { return $ma === 'HoatDong' ? 'Hoạt động' : 'Ngừng hoạt động'; }

// Hiển thị mức giảm: Phần trăm -> "10%", Số tiền -> "5.000đ".
function hienMucGiam($hinhThuc, $so)
{
    if ($hinhThuc === 'PhanTram') {
        return rtrim(rtrim(number_format($so, 2, ',', '.'), '0'), ',') . '%';
    }
    return number_format($so, 0, ',', '.') . 'đ';
}

// Đổi ngày từ dạng DB (2026-11-01 00:00:00) sang dạng dễ đọc (01/11/2026 00:00).
function hienNgay($v)
{
    if ($v === '' || $v === null) return '—';
    return date('d/m/Y H:i', strtotime($v));
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý khuyến mãi - EIGHT STORE</title>
    <link rel="stylesheet" href="khung-giao-dien.css">
    <style>
        * { box-sizing: border-box; }
        h2 { margin-bottom: 15px; color: #2c3e50; }

        /* Các loại nút */
        .btn { display: inline-block; padding: 8px 16px; border: 0; border-radius: 4px; color: #fff;
               cursor: pointer; font-size: 13px; font-weight: 600; text-decoration: none; }
        .btn-primary { background: #3498db; }
        .btn-success { background: #2ecc71; }
        .btn-danger { background: #e74c3c; }
        .btn-secondary { background: #95a5a6; }

        /* Khung thông báo: xanh (success) hoặc đỏ (danger) */
        .alert { padding: 12px 15px; border-radius: 4px; margin: 10px 0; font-size: 14px; }
        .alert-success { background: #eafaf1; color: #1e8449; border: 1px solid #a9dfbf; }
        .alert-danger { background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; }

        /* Bảng danh sách */
        table { width: 100%; margin-top: 15px; border-collapse: collapse; background: #fff; }
        th, td { padding: 12px 15px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; font-size: 14px; }
        th { background: #f8f9fa; color: #2c3e50; }
        tr:hover { background: #f1f5f9; }
        .table-wrap { overflow-x: auto; }

        /* Form thêm/sửa */
        .form-km { max-width: 520px; padding: 15px 0; background: #fff; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; padding: 9px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-group textarea { min-height: 70px; resize: vertical; }
        .error-text { color: #e74c3c; font-size: 12px; margin-top: 4px; }  /* dòng chữ lỗi dưới ô */
        .has-error { border-color: #e74c3c !important; }                  /* viền đỏ của ô bị lỗi */
        .form-actions { margin-top: 18px; text-align: right; }

        /* Hộp xác nhận xóa (ẩn mặc định, thêm class is-open thì hiện) */
        .modal-overlay { display: none; position: fixed; inset: 0; z-index: 9999; align-items: center;
                         justify-content: center; padding: 16px; background: rgba(0,0,0,.5); }
        .modal-overlay.is-open { display: flex; }
        .modal-box { width: 100%; max-width: 430px; padding: 24px; border-radius: 9px; background: #fff; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    </style>
</head>
<body class="giao-dien-chung">

    <!-- ========== THANH MENU BÊN TRÁI ========== -->
    <aside class="sidebar">
        <div class="logo">EIGHT STORE</div>
        <a href="GD_TrangChu.php"<?php if ($self === 'GD_TrangChu.php') echo ' class="active" aria-current="page"'; ?>>Trang chủ</a>
        <?php foreach ($menuTrangChu as $muc): ?>
            <?php if ($muc['chiChu'] && !$laChuDoanhNghiep) continue; ?>
            <?php if (is_file(dirname(__FILE__) . '/' . $muc['file'])): ?>
                <a href="<?php echo h($muc['file']); ?>"<?php if ($self === $muc['file']) echo ' class="active" aria-current="page"'; ?>><?php echo h($muc['ten']); ?></a>
            <?php else: ?>
                <span class="side-disabled" title="Chức năng chưa khả dụng"><?php echo h($muc['ten']); ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
        <a href="GD_BaoCao.php">Báo cáo doanh thu</a>
        <form class="logout" method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?php echo h(XacThuc::layTokenDangXuat()); ?>">
            <button type="submit">Đăng xuất</button>
        </form>
    </aside>

    <div class="main-content">

        <!-- Dòng chào người dùng đang đăng nhập -->
        <div class="header">
            <span>Chào mừng, <b><?php echo h($nguoiDungDangNhap['ho_ten']); ?>
                (<?php echo h($nguoiDungDangNhap['vai_tro'] === 'ChuDoanhNghiep' ? 'Chủ doanh nghiệp' : 'Nhân viên'); ?>)</b></span>
        </div>

        <div class="content">
            <h2>Danh sách chương trình khuyến mãi</h2>

            <!-- ========== THÔNG BÁO sau khi thêm/sửa/xóa ========== -->
            <!-- $vm['thongBao'] là null hoặc mảng array(loại, nội dung).
                 [0] = 'success' hoặc 'danger' -> ghép vào class alert-success / alert-danger.
                 [1] = câu thông báo. -->
            <?php if ($vm['thongBao']): ?>
                <div class="alert alert-<?php echo h($vm['thongBao'][0]); ?>">
                    <?php echo h($vm['thongBao'][1]); ?>
                </div>
            <?php endif; ?>

            <!-- Nút mở form thêm: là link GET ?action=them, controller sẽ trả form trống -->
            <div style="margin:15px 0">
                <a href="<?php echo h($self); ?>?action=them" class="btn btn-primary">+ Thêm khuyến mãi mới</a>
            </div>

            <!-- ========== FORM THÊM / SỬA ========== -->
            <!-- Chỉ in form khi controller trả $vm['form'] khác null
                 (bấm Thêm, bấm Sửa, hoặc Lưu bị lỗi). -->
            <?php if ($vm['form']):
                $f = $vm['form'];        // cả "cái hộp" từ bieuMau()
                $e = $f['errors'];       // lỗi từng ô: VD $e['ten']
                $v = $f['values'];       // giá trị điền sẵn: VD $v['ten']
            ?>
            <div class="form-km">
                <h3 style="margin-bottom:12px">
                    <?php echo $f['mode'] === 'them' ? 'Thêm khuyến mãi mới' : 'Cập nhật khuyến mãi'; ?>
                </h3>

                <!-- Lỗi chung (ví dụ lỗi database) -->
                <?php if ($f['loiChung']): ?>
                    <div class="alert alert-danger"><?php echo h($f['loiChung']); ?></div>
                <?php endif; ?>

                <!-- Có ít nhất 1 lỗi từng ô thì nhắc người dùng kiểm tra lại -->
                <?php if ($e): ?>
                    <div class="alert alert-danger">Vui lòng kiểm tra lại các trường được đánh dấu.</div>
                <?php endif; ?>

                <!-- Bấm Lưu: gửi POST về chính trang này, controller đọc $_POST -->
                <form method="post" action="<?php echo h($self); ?>">

                    <!-- Input ẩn "action": cho controller biết là thêm (them) hay sửa (sua) -->
                    <input type="hidden" name="action" value="<?php echo $f['mode'] === 'sua' ? 'sua' : 'them'; ?>">

                    <!-- Khi sửa phải gửi kèm mã để biết sửa dòng nào -->
                    <?php if ($f['mode'] === 'sua'): ?>
                        <input type="hidden" name="ma_khuyen_mai" value="<?php echo (int) $f['ma']; ?>">
                    <?php endif; ?>

                    <!-- Ô TÊN: name="ten" -> controller đọc layPost('ten') -->
                    <div class="form-group">
                        <label>Tên chương trình *</label>
                        <input type="text" name="ten" maxlength="255"
                               value="<?php echo h($v['ten']); ?>"
                               class="<?php echo isset($e['ten']) ? 'has-error' : ''; ?>">
                        <?php if (isset($e['ten'])): ?>
                            <div class="error-text"><?php echo h($e['ten']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô MÔ TẢ -->
                    <div class="form-group">
                        <label>Mô tả</label>
                        <textarea name="mo_ta" maxlength="255"
                                  class="<?php echo isset($e['mo_ta']) ? 'has-error' : ''; ?>"><?php echo h($v['mo_ta']); ?></textarea>
                        <?php if (isset($e['mo_ta'])): ?>
                            <div class="error-text"><?php echo h($e['mo_ta']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô THỜI GIAN BẮT ĐẦU: datetime-local cho chọn ngày + giờ -->
                    <div class="form-group">
                        <label>Thời gian bắt đầu *</label>
                        <input type="datetime-local" name="bat_dau"
                               value="<?php echo h($v['bat_dau']); ?>"
                               class="<?php echo isset($e['bat_dau']) ? 'has-error' : ''; ?>">
                        <?php if (isset($e['bat_dau'])): ?>
                            <div class="error-text"><?php echo h($e['bat_dau']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô THỜI GIAN KẾT THÚC (có thể để trống) -->
                    <div class="form-group">
                        <label>Thời gian kết thúc</label>
                        <input type="datetime-local" name="ket_thuc"
                               value="<?php echo h($v['ket_thuc']); ?>"
                               class="<?php echo isset($e['ket_thuc']) ? 'has-error' : ''; ?>">
                        <?php if (isset($e['ket_thuc'])): ?>
                            <div class="error-text"><?php echo h($e['ket_thuc']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô HÌNH THỨC: value là mã lưu DB, chữ giữa thẻ option là chữ hiển thị.
                         Option nào trùng giá trị đang có thì thêm "selected" để được chọn sẵn. -->
                    <div class="form-group">
                        <label>Hình thức *</label>
                        <select name="hinh_thuc" class="<?php echo isset($e['hinh_thuc']) ? 'has-error' : ''; ?>">
                            <option value="PhanTram" <?php echo $v['hinh_thuc'] === 'PhanTram' ? 'selected' : ''; ?>>Phần trăm (%)</option>
                            <option value="SoTien" <?php echo $v['hinh_thuc'] === 'SoTien' ? 'selected' : ''; ?>>Số tiền (đ)</option>
                        </select>
                        <?php if (isset($e['hinh_thuc'])): ?>
                            <div class="error-text"><?php echo h($e['hinh_thuc']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô MỨC GIẢM: nhập số (phần trăm hoặc số tiền tùy hình thức ở trên) -->
                    <div class="form-group">
                        <label>Mức giảm *</label>
                        <input type="text" name="muc_giam"
                               value="<?php echo h($v['muc_giam']); ?>"
                               class="<?php echo isset($e['muc_giam']) ? 'has-error' : ''; ?>">
                        <?php if (isset($e['muc_giam'])): ?>
                            <div class="error-text"><?php echo h($e['muc_giam']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Ô TRẠNG THÁI -->
                    <div class="form-group">
                        <label>Trạng thái *</label>
                        <select name="trang_thai" class="<?php echo isset($e['trang_thai']) ? 'has-error' : ''; ?>">
                            <option value="HoatDong" <?php echo $v['trang_thai'] === 'HoatDong' ? 'selected' : ''; ?>>Hoạt động</option>
                            <option value="NgungHoatDong" <?php echo $v['trang_thai'] === 'NgungHoatDong' ? 'selected' : ''; ?>>Ngừng hoạt động</option>
                        </select>
                        <?php if (isset($e['trang_thai'])): ?>
                            <div class="error-text"><?php echo h($e['trang_thai']); ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Nút Lưu (gửi form) và Hủy (về trang danh sách, không có ?action) -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">Lưu</button>
                        <a href="<?php echo h($self); ?>" class="btn btn-secondary">Hủy</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- ========== LỖI TẢI DANH SÁCH ========== -->
            <?php if ($vm['loiTai']): ?>
                <div class="alert alert-danger"><?php echo h($vm['loiTai']); ?></div>
            <?php endif; ?>

            <!-- ========== BẢNG DANH SÁCH ========== -->
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Tên chương trình</th>
                            <th>Mô tả</th>
                            <th>Bắt đầu</th>
                            <th>Kết thúc</th>
                            <th>Hình thức</th>
                            <th>Mức giảm</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$vm['danhSach']): ?>
                            <!-- Danh sách rỗng: in một dòng thông báo trải hết 9 cột -->
                            <tr><td colspan="9" style="text-align:center;color:#777">Chưa có chương trình khuyến mãi</td></tr>
                        <?php else: foreach ($vm['danhSach'] as $km): ?>
                            <!-- Mỗi $km là một đối tượng ChuongTrinhKhuyenMai, lấy dữ liệu bằng getter -->
                            <tr>
                                <td><?php echo h($km->getMaHienThi()); ?></td>
                                <td><?php echo h($km->getTen()); ?></td>
                                <td><?php echo h($km->getMoTa()); ?></td>
                                <td><?php echo h(hienNgay($km->getThoiGianBatDau())); ?></td>
                                <td><?php echo h(hienNgay($km->getThoiGianKetThuc())); ?></td>
                                <td><?php echo h(tenHinhThuc($km->getHinhThuc())); ?></td>
                                <td><?php echo h(hienMucGiam($km->getHinhThuc(), $km->getMucGiamGia())); ?></td>
                                <td><?php echo h(tenTrangThai($km->getTrangThai())); ?></td>
                                <td>
                                    <!-- Sửa: link GET kèm id, controller lấy dữ liệu cũ điền vào form -->
                                    <a href="<?php echo h($self); ?>?action=sua&amp;id=<?php echo (int) $km->getMa(); ?>"
                                       class="btn btn-primary">Sửa</a>
                                    <!-- Xóa: chưa xóa ngay, chỉ mở hộp xác nhận.
                                         data-ma, data-ten để JavaScript lấy mã và tên đưa vào hộp. -->
                                    <button type="button" class="btn btn-danger btn-xoa"
                                            data-ma="<?php echo (int) $km->getMa(); ?>"
                                            data-ten="<?php echo h($km->getTen()); ?>">Xóa</button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========== HỘP XÁC NHẬN XÓA ========== -->
    <div class="modal-overlay" id="modalXoa" role="dialog" aria-modal="true">
        <div class="modal-box">
            <h3>Xác nhận xóa</h3>
            <p id="noiDungXoa">Bạn có chắc muốn xóa khuyến mãi này?</p>
            <!-- Bấm Xóa: gửi POST action=xoa kèm mã khuyến mãi -->
            <form method="post" action="<?php echo h($self); ?>">
                <input type="hidden" name="action" value="xoa">
                <input type="hidden" name="ma_khuyen_mai" id="maXoa">
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="nutHuyXoa">Hủy</button>
                    <button type="submit" class="btn btn-danger">Xóa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========== JAVASCRIPT: chỉ làm việc mở/đóng hộp xác nhận xóa ========== -->
    <script>
        var modal = document.getElementById('modalXoa');

        // Với mỗi nút "Xóa" trong bảng: khi bấm thì điền mã + tên vào hộp rồi hiện hộp
        document.querySelectorAll('.btn-xoa').forEach(function (nut) {
            nut.addEventListener('click', function () {
                document.getElementById('maXoa').value = this.getAttribute('data-ma');
                document.getElementById('noiDungXoa').textContent =
                    'Bạn có chắc muốn xóa khuyến mãi "' + this.getAttribute('data-ten') + '"?';
                modal.classList.add('is-open');     // hiện hộp
            });
        });

        // Nút Hủy trong hộp: ẩn hộp
        document.getElementById('nutHuyXoa').addEventListener('click', function () {
            modal.classList.remove('is-open');
        });
    </script>
</body>
</html>