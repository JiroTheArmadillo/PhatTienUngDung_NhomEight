<?php
// Trang quản lý bán hàng: lập hóa đơn bằng cách nhập mã sản phẩm.
session_start();
require_once dirname(__FILE__) . '/../db.php';
require_once dirname(__FILE__) . '/../ThanhToan/helpers.php';
require_once dirname(__FILE__) . '/../php/XacThuc.php';
require_once dirname(__FILE__) . '/../php/Control/donHangController.php';
require_once dirname(__FILE__) . '/../php/Control/khuyenMaiController.php';

$nguoiDung = XacThuc::yeuCauDangNhap();
$coQuyenXemDonHang = DonHangController::choPhepXem($nguoiDung);
$coQuyenHoanTra = DonHangController::laChuDoanhNghiep($nguoiDung);
$dsKhuyenMai = KhuyenMaiController::layDanhSachDangHoatDong();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bán hàng - EIGHT STORE</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        h2 { text-align: center; margin-bottom: 20px; }
        .chuyen-giao-dien { display: flex; gap: 10px; justify-content: center; margin: -5px 0 15px; flex-wrap: wrap; }
        .nhap-sp { display: flex; gap: 10px; padding: 15px; margin-bottom: 15px; background: white; border-radius: 6px; }
        .nhap-sp input { padding: 10px; border: 1px solid #ccc; border-radius: 4px; }
        #txtMaSP { flex: 1; } #txtSoLuong { width: 90px; }
        .loi-them-sp { display: none; padding: 10px 14px; margin: -8px 0 15px; background: #fadbd8; color: #c0392b; border: 1px solid #f5b7b1; border-radius: 4px; font-size: 14px; font-weight: 600; }
        table { width: 100%; background: white; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        input.sl { width: 70px; padding: 6px; }
        .khuyen-mai { display: flex; gap: 10px; align-items: center; padding: 12px 15px; margin-top: 15px; background: white; border-radius: 6px; }
        .khuyen-mai label { font-weight: bold; white-space: nowrap; }
        .khuyen-mai select { flex: 1; padding: 9px; border: 1px solid #ccc; border-radius: 4px; }
        .tong { display: flex; justify-content: space-between; align-items: center; padding: 15px; margin-top: 10px; background: white; border-radius: 6px; }
        .chi-tiet-tong { line-height: 1.7; font-size: 15px; }
        .chi-tiet-tong .tong-cuoi { font-size: 19px; font-weight: bold; }
        button, .btn { border: 0; border-radius: 4px; padding: 10px 14px; color: white; cursor: pointer; text-decoration: none; display: inline-block; }
        .primary { background: #3498db; } .success { background: #27ae60; } .danger { background: #e74c3c; } .secondary { background: #7f8c8d; } .warning { background: #e67e22; }
        .modal { display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,.5); align-items: center; justify-content: center; }
        .modal-content { width: 420px; max-width: 92%; padding: 25px; background: white; border-radius: 7px; text-align: center; }
        .buoc { display: none; } #buocChon { display: block; }
        .nut-dong { display: flex; gap: 10px; justify-content: center; margin-top: 15px; }
        .nut-dong button, .nut-dong .btn { flex: 1; }
        .loi { min-height: 20px; margin-top: 10px; color: #c0392b; }
        #txtTienKhachDua { width: 100%; padding: 10px; margin-top: 8px; border: 1px solid #ccc; }
        .qr { max-width: 220px; margin: 12px 0; }
        .thongtin { padding: 10px; background: #f2f4f5; border-radius: 5px; text-align: left; line-height: 1.7; }
        .thong-bao-thanh-cong {
            display: none;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            margin-bottom: 15px;
            background: #d5f5e3;
            color: #1e8449;
            border: 1px solid #a9dfbf;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
        }
        .thong-bao-thanh-cong .nut-tat {
            background: transparent;
            color: #1e8449;
            font-size: 18px;
            padding: 0 6px;
            line-height: 1;
        }
    </style>
    <link rel="stylesheet" href="khung-giao-dien.css">
</head>
<body class="giao-dien-chung">
    <div class="sidebar">
        <div class="logo">EIGHT STORE</div>
        <?php require dirname(__FILE__) . '/menu-items.php'; ?>
        <a href="logout.php">Đăng xuất</a>
    </div>

    <div class="main">
        <h2>Lập hóa đơn bán hàng</h2>
        <div class="chuyen-giao-dien">
            <a class="btn primary" href="GD_QuanLyBanHang.php" aria-current="page">Lập hóa đơn bán hàng</a>
            <?php if ($coQuyenXemDonHang): ?>
            <a class="btn secondary" href="GD_DanhSachDonHang.php">Xem danh sách đơn hàng</a>
            <?php endif; ?>
            <?php if ($coQuyenHoanTra): ?>
            <a class="btn warning" href="GD_XuLyHoanTra.php">Yêu cầu hoàn trả</a>
            <?php endif; ?>
        </div>

        <div id="thongBaoXacNhan" class="thong-bao-thanh-cong">
            <span id="noiDungThongBao"></span>
            <button type="button" class="nut-tat" onclick="anThongBao()" title="Đóng">&times;</button>
        </div>

        <div class="nhap-sp">
            <input type="text" id="txtMaSP" placeholder="Nhập mã SP, ví dụ SP001" autofocus>
            <input type="number" id="txtSoLuong" min="1" value="1" title="Số lượng">
            <button class="primary" onclick="themSanPham()">Thêm vào hóa đơn</button>
        </div>
        <div id="loiThemSP" class="loi-them-sp"></div>

        <table>
            <thead><tr><th>Mã SP</th><th>Tên sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th>Thao tác</th></tr></thead>
            <tbody id="dsSanPham"><tr><td colspan="6" style="text-align:center">Chưa có sản phẩm</td></tr></tbody>
        </table>

        <div class="khuyen-mai">
            <label for="cboKhuyenMai">Khuyến mãi:</label>
            <select id="cboKhuyenMai" onchange="capNhatTong()">
                <option value="">-- Không áp dụng khuyến mãi --</option>
                <?php foreach ($dsKhuyenMai as $km): ?>
                    <?php
                        $nhanGiam = ($km['HinhThucKhuyenMai'] == 'PhanTram')
                            ? ('Giảm ' . floatval($km['MucGiamGia']) . '%')
                            : ('Giảm ' . number_format($km['MucGiamGia'], 0, ',', '.') . ' đ');
                    ?>
                    <option value="<?php echo intval($km['ID']); ?>"
                            data-hinhthuc="<?php echo htmlspecialchars($km['HinhThucKhuyenMai'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-mucgiam="<?php echo floatval($km['MucGiamGia']); ?>">
                        <?php echo htmlspecialchars($km['TenChuongTrinh'], ENT_QUOTES, 'UTF-8') . ' (' . $nhanGiam . ')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="secondary" onclick="boKhuyenMai()">Bỏ chọn</button>
        </div>

        <div class="tong">
            <div class="chi-tiet-tong">
                <div>Tạm tính: <span id="lblTamTinh">0 đ</span></div>
                <div>Giảm giá: <span id="lblGiamGia" style="color:#27ae60">0 đ</span></div>
                <div class="tong-cuoi">Tổng cộng: <span id="lblTongTien" style="color:#e74c3c">0 đ</span></div>
            </div>
            <button class="success" onclick="moThanhToan()">Thanh toán hóa đơn</button>
        </div>
    </div>

    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div id="buocChon" class="buoc">
                <h3>Chọn phương thức thanh toán</h3>
                <p>Tổng tiền: <b class="tongModal"></b></p><br>
                <button class="primary" style="width:100%;margin-bottom:10px" onclick="chonPhuongThuc('TienMat')">Tiền mặt</button>
                <button id="btnChuyenKhoan" class="success" style="width:100%" onclick="chonPhuongThuc('ChuyenKhoan')">Chuyển khoản ngân hàng</button>
                <div id="loiChon" class="loi"></div>
                <div class="nut-dong"><button class="secondary" onclick="dongThanhToan()">Hủy</button></div>
            </div>

            <div id="buocTienMat" class="buoc">
                <h3>Thanh toán tiền mặt</h3>
                <p>Tổng tiền: <b class="tongModal"></b></p>
                <input type="text" id="txtTienKhachDua" placeholder="Tiền khách đưa" oninput="tinhTienThua()">
                <p style="margin-top:10px">Tiền thừa: <b id="lblTienThua">0 đ</b></p>
                <div id="loiTienMat" class="loi"></div>
                <div class="nut-dong"><button class="secondary" onclick="hienBuoc('buocChon')">Quay lại</button><button id="btnTienMat" class="success" onclick="guiThanhToan('TienMat')">Xác nhận</button></div>
            </div>

            <div id="buocChuyenKhoan" class="buoc">
                <h3>Chuyển khoản</h3>
                <p>Vui lòng quét mã QR trong thời gian quy định.</p>
                <p>Mã QR hết hạn sau <b id="lblDemNguoc">05:00</b></p>
                <img id="imgQR" class="qr" alt="QR chuyển khoản">
                <div class="thongtin">
                    Ngân hàng: <b>MB</b><br>
                    Số tài khoản: <b>0123456789</b><br>
                    Chủ tài khoản: <b>EIGHT STORE</b><br>
                    Nội dung: <b id="lblNoiDungCK"></b><br>
                    Số tiền: <b class="tongModal"></b>
                </div>
                <div id="loiXacNhan" class="loi"></div>
                <div class="nut-dong"><button class="danger" onclick="huyDonChuyenKhoan()">Hủy đơn</button><button class="success" onclick="xacNhanChuyenKhoan()">Đã nhận tiền</button></div>
            </div>

            <div id="buocHetHan" class="buoc"><h3>Mã QR đã hết hạn</h3><p>Hóa đơn đã bị hủy.</p><div class="nut-dong"><button class="secondary" onclick="dongThanhToan()">Đóng</button></div></div>

            <div id="buocXong" class="buoc">
                <h3>Thanh toán thành công</h3>
                <p id="lblKetQua"></p>
                <div class="nut-dong">
                    <a id="lnkHoaDon" class="btn primary" href="#" target="_blank">In hóa đơn</a>
                    <button class="success" onclick="xacNhanHoanTat()">Xác nhận thanh toán</button>
                </div>
            </div>
        </div>
    </div>

<script>
const URL_XU_LY = '../ThanhToan/xulythanhtoan.php';
let gioHang = [];
let maThanhToan = 0;
let maHoaDonVuaXong = 0;
let boDem = null;

const tien = so => Number(so).toLocaleString('vi-VN') + ' đ';
const tamTinh = () => gioHang.reduce((tong, sp) => tong + sp.gia * sp.soLuong, 0);

function layKhuyenMaiDangChon() {
    const sel = document.getElementById('cboKhuyenMai');
    if (!sel || !sel.value) return null;
    const opt = sel.options[sel.selectedIndex];
    return {
        id: sel.value,
        hinhThuc: opt.getAttribute('data-hinhthuc') || '',
        mucGiam: parseFloat(opt.getAttribute('data-mucgiam')) || 0
    };
}

function tinhGiamGia() {
    const sub = tamTinh();
    const km = layKhuyenMaiDangChon();
    if (!km || sub <= 0) return 0;
    let giam = 0;
    if (km.hinhThuc === 'PhanTram') giam = Math.round(sub * (km.mucGiam / 100));
    else if (km.hinhThuc === 'SoTien') giam = Math.round(km.mucGiam);
    return Math.min(sub, Math.max(0, giam));
}

const tongTien = () => Math.max(0, tamTinh() - tinhGiamGia());

function boKhuyenMai() {
    document.getElementById('cboKhuyenMai').value = '';
    capNhatTong();
}

function capNhatTong() {
    document.getElementById('lblTamTinh').innerText = tien(tamTinh());
    document.getElementById('lblGiamGia').innerText = '-' + tien(tinhGiamGia());
    document.getElementById('lblTongTien').innerText = tien(tongTien());
}

async function goiAPI(url, phuongThuc = 'GET', duLieu = null) {
    let opt = { method: phuongThuc };
    if (duLieu) {
        opt.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
        opt.body = duLieu;
    }
    const res = await fetch(url, opt);
    const text = await res.text();
    try { return JSON.parse(text); } catch (e) { throw new Error('Lỗi server PHP: ' + text.substring(0, 200)); }
}

function veBang() {
    const tbody = document.getElementById('dsSanPham');
    if (!gioHang.length) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center">Chưa có sản phẩm</td></tr>';
    } else {
        tbody.innerHTML = gioHang.map((sp, i) => `<tr>
            <td>${sp.maHienThi}</td><td>${sp.ten}</td><td>${tien(sp.gia)}</td>
            <td><input class="sl" type="number" min="1" max="${sp.ton}" value="${sp.soLuong}" onchange="doiSoLuong(${i},this.value)"></td>
            <td>${tien(sp.gia * sp.soLuong)}</td>
            <td><button class="danger" onclick="xoaDong(${i})">Xóa</button></td></tr>`).join('');
    }
    capNhatTong();
}

function hienLoiThemSP(noiDung) {
    const el = document.getElementById('loiThemSP');
    if (!noiDung) {
        el.style.display = 'none';
        el.innerText = '';
    } else {
        el.innerText = noiDung;
        el.style.display = 'block';
    }
}

async function themSanPham() {
    anThongBao();
    hienLoiThemSP('');

    const oMa = document.getElementById('txtMaSP');
    const oSoLuong = document.getElementById('txtSoLuong');
    const ma = oMa.value.trim();
    const rawSoLuong = oSoLuong.value.trim();
    const soLuong = parseInt(rawSoLuong, 10);

    if (!ma) return oMa.focus();

    if (rawSoLuong === '' || isNaN(soLuong) || soLuong <= 0) {
        hienLoiThemSP('Số lượng sản phẩm phải lớn hơn 0');
        oSoLuong.select();
        oSoLuong.focus();
        return;
    }

    try {
        const kq = await goiAPI(URL_XU_LY + '?action=tim_sp&ma=' + encodeURIComponent(ma));
        if (!kq.ok) {
            hienLoiThemSP(kq.loi);
            oMa.select();
            oMa.focus();
            return;
        }
        const cu = gioHang.find(sp => sp.ma === kq.ma_san_pham);
        const tongSL = soLuong + (cu ? cu.soLuong : 0);
        if (tongSL > kq.ton) {
            hienLoiThemSP('Sản phẩm chỉ còn ' + kq.ton + ' trong kho');
            return;
        }
        if (cu) cu.soLuong = tongSL;
        else gioHang.push({ ma: kq.ma_san_pham, maHienThi: kq.ma_hien_thi, ten: kq.ten, gia: kq.gia, ton: kq.ton, soLuong });
        oMa.value = '';
        oSoLuong.value = 1;
        oMa.focus();
        veBang();
    } catch (e) {
        hienLoiThemSP(e.message);
    }
}

function doiSoLuong(i, giaTri) {
    let sl = parseInt(giaTri, 10) || 1;
    if (sl > gioHang[i].ton) sl = gioHang[i].ton;
    gioHang[i].soLuong = Math.max(1, sl); veBang();
}
function xoaDong(i) { gioHang.splice(i, 1); veBang(); }

function hienBuoc(id) {
    document.querySelectorAll('.buoc').forEach(el => el.style.display = 'none');
    document.getElementById(id).style.display = 'block';
    document.querySelectorAll('.tongModal').forEach(el => el.innerText = tien(tongTien()));
}
function moThanhToan() {
    if (!gioHang.length) return alert('Hóa đơn chưa có sản phẩm');
    document.getElementById('paymentModal').style.display = 'flex';
    hienBuoc('buocChon');
}
function dongThanhToan() { document.getElementById('paymentModal').style.display = 'none'; }
function chonPhuongThuc(pt) {
    if (pt === 'TienMat') { document.getElementById('txtTienKhachDua').value = ''; hienBuoc('buocTienMat'); }
    else guiThanhToan('ChuyenKhoan');
}

function docSo(chuoi) { return parseInt(String(chuoi).replace(/[^0-9]/g, ''), 10) || 0; }
function tinhTienThua() {
    const dua = docSo(document.getElementById('txtTienKhachDua').value);
    document.getElementById('lblTienThua').innerText = dua >= tongTien() ? tien(dua - tongTien()) : 'Chưa đủ tiền';
}

async function guiThanhToan(phuongThuc) {
    const ds = new URLSearchParams();
    ds.append('action', 'thanh_toan');
    ds.append('phuong_thuc', phuongThuc);

    const km = layKhuyenMaiDangChon();
    if (km) ds.append('khuyen_mai_id', km.id);

    if (phuongThuc === 'TienMat') {
        const dua = docSo(document.getElementById('txtTienKhachDua').value);
        if (dua < tongTien()) return document.getElementById('loiTienMat').innerText = 'Tiền khách đưa chưa đủ';
        ds.append('tien_khach_dua', dua);
    }
    gioHang.forEach(sp => { ds.append('ma_sp[]', sp.ma); ds.append('so_luong[]', sp.soLuong); });
    try {
        const kq = await goiAPI(URL_XU_LY, 'POST', ds.toString());
        if (!kq.ok) return document.getElementById(phuongThuc === 'TienMat' ? 'loiTienMat' : 'loiChon').innerText = kq.loi;
        if (kq.trang_thai === 'ThanhCong') {
            hienKetQua('Hóa đơn HD' + kq.ma_hoa_don + ' đã thanh toán. Tiền thừa: ' + tien(kq.tien_thua), kq.ma_hoa_don);
        } else {
            maThanhToan = kq.ma_thanh_toan;
            document.getElementById('lblNoiDungCK').innerText = kq.noi_dung_ck;
            hienBuoc('buocChuyenKhoan');
            const qr = 'https://img.vietqr.io/image/MB-0123456789-compact.png?amount=' + Math.round(kq.tong_tien) + '&addInfo=' + encodeURIComponent(kq.noi_dung_ck);
            document.getElementById('imgQR').src = qr;
            demNguoc(kq.thoi_han_giay || 300);
        }
    } catch (e) { document.getElementById('loiXacNhan').innerText = e.message; }
}

function demNguoc(giaTri) {
    if (boDem) clearInterval(boDem);
    let conLai = giaTri;
    const capNhat = () => {
        document.getElementById('lblDemNguoc').innerText = String(Math.floor(conLai/60)).padStart(2,'0') + ':' + String(conLai%60).padStart(2,'0');
        if (conLai <= 0) { clearInterval(boDem); hienBuoc('buocHetHan'); huyTheoMa(); }
        conLai--;
    }; capNhat(); boDem = setInterval(capNhat, 1000);
}
async function huyTheoMa() {
    if (!maThanhToan) return;
    const ds = new URLSearchParams({action:'huy', ma_thanh_toan:String(maThanhToan), ly_do:'het_han'});
    await goiAPI(URL_XU_LY, 'POST', ds.toString()); maThanhToan = 0;
}
async function huyDonChuyenKhoan() {
    if (!confirm('Hủy hóa đơn đang chờ chuyển khoản?')) return;
    const ds = new URLSearchParams({action: 'huy', ma_thanh_toan: String(maThanhToan)});
    try {
        const kq = await goiAPI(URL_XU_LY, 'POST', ds.toString());
        if (!kq.ok) return alert(kq.loi);
        clearInterval(boDem);
        maThanhToan = 0;
        dongThanhToan();

        // Hiển thị thông báo hủy đơn thành công
        const maHD = kq.ma_hoa_don ? ('HD' + kq.ma_hoa_don + ' ') : '';
        document.getElementById('noiDungThongBao').innerText =
            'Hủy đơn hàng ' + maHD + 'thành công!';
        document.getElementById('thongBaoXacNhan').style.display = 'flex';
    } catch (e) {
        alert(e.message);
    }
}
async function xacNhanChuyenKhoan() {
    const ds = new URLSearchParams({action:'xac_nhan', ma_thanh_toan:String(maThanhToan)});
    try {
        const kq = await goiAPI(URL_XU_LY, 'POST', ds.toString());
        if (!kq.ok) return document.getElementById('loiXacNhan').innerText = kq.loi;
        clearInterval(boDem); hienKetQua('Hóa đơn HD' + kq.ma_hoa_don + ' đã nhận chuyển khoản.', kq.ma_hoa_don);
    } catch (e) { document.getElementById('loiXacNhan').innerText = e.message; }
}
function hienKetQua(noiDung, maHoaDon) {
    maHoaDonVuaXong = maHoaDon;
    document.getElementById('lblKetQua').innerText = noiDung;
    document.getElementById('lnkHoaDon').href = '../ThanhToan/hoadon.php?id=' + maHoaDon;
    hienBuoc('buocXong');
}

function xacNhanHoanTat() {
    const maHD = maHoaDonVuaXong;
    gioHang = [];
    maThanhToan = 0;
    maHoaDonVuaXong = 0;
    hienLoiThemSP('');
    document.getElementById('cboKhuyenMai').value = '';
    veBang();
    dongThanhToan();

    document.getElementById('noiDungThongBao').innerText =
        'Xác nhận thanh toán thành công! Hóa đơn HD' + maHD +
        ' đã chuyển sang trạng thái Đã thanh toán và giao dịch đã được ghi nhận.';
    document.getElementById('thongBaoXacNhan').style.display = 'flex';
}

function anThongBao() {
    document.getElementById('thongBaoXacNhan').style.display = 'none';
}

document.getElementById('txtMaSP').addEventListener('keydown', e => { if (e.key === 'Enter') themSanPham(); });
veBang();
</script>
</body>
</html>