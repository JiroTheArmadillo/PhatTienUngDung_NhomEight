# EIGHT Mart - Tài liệu dự án

Tài liệu này mô tả mã nguồn hiện có trong thư mục dự án, các luồng nghiệp vụ chính, cấu trúc file, dữ liệu và những điểm cần lưu ý khi cài đặt. Tài liệu bám theo mã nguồn đã kiểm tra. Các file `.html` là bản mẫu tĩnh, được tách biệt với các trang PHP có xử lý thật.

---

## 1. Tổng quan

EIGHT Mart là ứng dụng web quản lý cửa hàng tiện lợi, viết bằng PHP thuần, HTML/CSS/JavaScript và MySQL. Các chức năng đã có xử lý phía máy chủ:

- Đăng nhập, phiên làm việc và đăng xuất.
- Trang tổng quan (dashboard) theo vai trò.
- Quản lý ca làm việc của thu ngân: mở ca, bán hàng, kết thúc ca.
- Bán hàng, lập hóa đơn, thanh toán tiền mặt hoặc chuyển khoản bằng mã QR, in hóa đơn.
- Quản lý đơn hàng: xem danh sách, xem chi tiết, hủy đơn chưa thanh toán, tạo yêu cầu hoàn trả.
- Quản lý sản phẩm và tồn kho, gán nhà cung cấp cho sản phẩm.
- Quản lý nhà cung cấp.
- Lập phiếu đề nghị đặt hàng, duyệt hoặc từ chối phiếu.
- Lập phiếu nhập kho từ phiếu đặt hàng đã duyệt, xem lịch sử đặt hàng và nhập kho.
- Quản lý chương trình khuyến mãi.
- Quản lý nhân viên và tài khoản nhân viên.
- Báo cáo doanh thu theo nhân viên và theo ca.

Các file `.html` (ví dụ `GD_QuanLyKhuyenMai.html`, `GD_DuyetPhieuDatHang.html`) là mẫu giao diện tĩnh. Chúng không dùng để chạy nghiệp vụ.

---

## 2. Vai trò

| Vai trò (nhãn trên giao diện) | Giá trị trong database | Ghi chú |
|---|---|---|
| Chủ doanh nghiệp | `QuanLy` hoặc `ChuDoanhNghiep` | Được chuẩn hóa thành `ChuDoanhNghiep` khi kiểm tra quyền. |
| Thu ngân | `ThuNgan` | Được chuẩn hóa thành `NhanVien`. Vai trò gốc lưu trong `vai_tro_goc`. |
| Thủ kho | `ThuKho` | Được chuẩn hóa thành `NhanVien`. Vai trò gốc lưu trong `vai_tro_goc`. |
| Nhân viên | `NhanVien` hoặc giá trị khác | Chỉ có hồ sơ cá nhân và trang tổng quan. |

Menu (`html/menu-items.php`) lọc mục theo vai trò gốc. Quyền truy cập thực tế còn được kiểm tra thêm trong từng controller. Hai lớp kiểm tra này không đồng nhất ở một số trang (xem mục 10).

---

## 3. Công nghệ và cấu hình

- PHP thuần. Không có Composer hoặc framework trong project.
- MySQLi với prepared statement qua các hàm trong `db.php`.
- Cấu hình phát triển trong `db.php`: `localhost:3306`, user `root`, mật khẩu rỗng, database `eightmart`, charset `utf8`.
- Môi trường đã được xác định khi kiểm tra: PHP CLI 5.2.6 và MySQL 5.0.51b. Đây là phiên bản rất cũ. Hãy kiểm tra lại máy triển khai trước khi dùng.
- Giao diện viết bằng HTML, CSS và JavaScript trực tiếp trong các trang PHP. Không có bước build frontend.
- Schema dùng kiểu `TIMESTAMP`. Trên MySQL đời cũ, kiểu này có giới hạn ngày, đặc biệt mốc năm 2038.
- Schema dùng `NVARCHAR`. Trên MySQL 5.0, kiểu này tương đương chuỗi với bộ ký tự UTF-8. Kết nối PHP và file SQL phải thống nhất UTF-8.

---

## 4. Cài đặt trên WAMP

1. Đặt project trong `C:\wamp\www`, ví dụ `C:\wamp\www\PTUD\PhatTienUngDung_NhomEight`.
2. Bật Apache và MySQL trong WAMP.
3. Kiểm tra `db.php`. Mặc định ứng dụng kết nối database `eightmart`.
4. Tạo database và import **một** schema: `schema.sql`. Không import lặp file này vào database đã có bảng và dữ liệu.
5. Mở `http://localhost/PTUD/PhatTienUngDung_NhomEight/`. `index.php` chuyển người dùng đã đăng nhập tới trang tổng quan, và người chưa đăng nhập tới trang đăng nhập.
6. Kiểm tra kết nối tại `.../php/kiemtra_ketnoi.php`. Xóa file này trước khi đưa vào sản xuất.

### Lưu ý về SQL và tài khoản mẫu

- `schema.sql` là schema mà code hiện tại dùng, với tên bảng như `NhanVien`, `TaiKhoan`, `HoaDon`, `SanPham`.
- `eightmart.sql` là dump cũ theo kiểu snake_case (`nhan_vien`, `don_hang`). Không tương thích với code hiện tại.
- Mật khẩu tài khoản mẫu trong `schema.sql` lưu dạng MD5. `BaoMat::kiemTraMatKhau` vẫn nhận diện và so sánh được. Tài khoản `dung.pham` đang ngừng hoạt động.
- Nếu dữ liệu tiếng Việt đã bị lỗi mã hóa trong database, đổi kiểu cột không khôi phục được. Cần nhập lại bằng dữ liệu và kết nối UTF-8.
- `db.php` dùng user `root` và mật khẩu rỗng để chạy local. Không dùng cấu hình này trên máy chủ công khai.

---

## 5. Luồng nghiệp vụ

### 5.1 Đăng nhập và phân quyền

1. `index.php` gọi `XacThuc::layNguoiDung` để kiểm tra session, thời gian hoạt động (tối đa 1800 giây) và trạng thái tài khoản, nhân viên trong database.
2. Người chưa đăng nhập được chuyển tới `html/GD_DangNhap.php`.
3. `DangNhapController::xuLy` kiểm tra đầu vào và CSRF token, rồi gọi `TaiKhoanRep::xacThuc`. Đăng nhập được bằng tên đăng nhập hoặc CCCD 12 chữ số.
4. Khi đúng, `XacThuc::dangNhap` tạo lại session ID và lưu thông tin người dùng.
5. Đăng xuất là POST có token, xử lý trong `html/logout.php`.

Mỗi request đều đọc lại tài khoản từ database, nên tài khoản bị khóa hoặc đổi vai trò có hiệu lực ngay.

### 5.2 Ca làm việc (thu ngân)

- Hàm `lay_ca_dang_mo` trong `ThanhToan/xulythanhtoan.php` lấy ca đang mở của nhân viên. Nếu chưa có ca thì tạo ca mới.
- `GD_QuanLyCaLamViec.php` cho phép xem ca và kết thúc ca (`caLamViecController`).
- Không thể kết thúc ca khi còn đơn ở trạng thái `ChoThanhToan`. Hệ thống báo số đơn còn lại. Nhân viên phải thanh toán hoặc hủy đơn đó trước.
- Hủy đơn đang xử lý của ca qua `huyDonDangXuLy`. Đơn phải thuộc ca hiện tại và đang ở trạng thái `ChoThanhToan`.

### 5.3 Bán hàng và thanh toán (thu ngân)

1. `html/GD_QuanLyBanHang.php` tải sản phẩm đang hoạt động và giữ giỏ hàng trong JavaScript.
2. JavaScript gọi `ThanhToan/xulythanhtoan.php?action=tim_sp` để tra sản phẩm. Giá luôn được đọc lại từ database khi tạo hóa đơn.
3. Khi tạo hóa đơn, hệ thống kiểm tra tồn kho và tạo `HoaDon`, `ChiTietHoaDon`, `ThanhToan`.
4. **Tiền mặt:** số tiền khách đưa phải đủ. Hóa đơn chuyển thành `DaThanhToan`, giao dịch thành `ThanhCong`, và tồn kho bị trừ ngay trong một transaction.
5. **Chuyển khoản:** hóa đơn ở `ChoThanhToan`, giao dịch ở `ChoXacNhan`. Hệ thống trả về nội dung chuyển khoản dạng `EIGHT HD<mã hóa đơn>` và mã QR. Hạn QR là 300 giây (5 phút).
6. Khi thu ngân xác nhận (`action=xac_nhan`), hệ thống kiểm tra lại hạn QR và tồn kho. Nếu hợp lệ thì trừ kho và hoàn tất hóa đơn. Nếu hết hạn thì hóa đơn bị hủy với lý do "Ma QR het han".
7. Hủy chuyển khoản (`action=huy`) đánh dấu giao dịch `ThatBai` và hủy hóa đơn.
8. `ThanhToan/hoadon.php?id=...` là trang xem và in hóa đơn, chỉ đọc.

### 5.4 Quản lý đơn hàng

`GD_DanhSachDonHang.php` gọi `DonHangController`:

- Xem danh sách và chi tiết đơn. Mã hiển thị gồm `HD`, `SP`, `NV`, `KH` và số thứ tự.
- Hủy đơn chưa thanh toán (`huyDonHang`). Lý do bắt buộc và tối đa 255 ký tự.
- Sửa đơn qua `suaDonHang.php`, khi quyền cho phép (`choPhepSua`).
- Tạo yêu cầu hoàn trả trên đơn đã thanh toán (`taoYeuCauHoanTra`). Số lượng trả của mỗi sản phẩm không được vượt quá số đã mua và số đã yêu cầu trước đó. Lý do là bắt buộc.

### 5.5 Đặt hàng từ kho (thủ kho)

1. `GD_LapPhieuDatHang.php` gọi `LapPhieuDatHangControl`. Trang liệt kê sản phẩm dưới mức tồn tối thiểu và nhà cung cấp liên kết.
2. Thủ kho nhập số lượng cho từng sản phẩm, từ 1 đến 100.
3. Controller gom sản phẩm theo nhà cung cấp. `PhieuDatHangRepository::savePhieuDatHang` lưu từng phiếu `PhieuDeNghiDatHang` cùng các dòng `ChiTietPhieuDatHang` trong một transaction.
4. Phiếu mới có trạng thái `ChoDuyet`.
5. `GD_LichSuDatHang.php` xem lịch sử phiếu, lọc theo `ChoDuyet`, `DaDuyet`, `TuChoi`.

### 5.6 Duyệt phiếu đặt hàng (chủ doanh nghiệp)

- `GD_DuyetPhieuDatHang.php` gọi `DuyetDatHangController::xuLyDuyetPhieu` và hiển thị danh sách phiếu `ChoDuyet`.
- **Duyệt:** phiếu chuyển thành `DaDuyet`. Chỉ phiếu còn chờ mới được duyệt.
- **Từ chối:** bắt buộc nhập lý do. Phiếu chuyển thành `TuChoi`.
- Mỗi thao tác chạy trong transaction và ghi nhận người duyệt.

### 5.7 Nhập kho (thủ kho)

1. `GD_NhapKho.php` gọi `NhapKhoController` và liệt kê các phiếu đặt hàng `DaDuyet` chưa có phiếu nhập.
2. Thủ kho nhập số lượng thực nhận cho từng dòng, từ 1 đến số lượng đã đặt.
3. `NhapKhoRep::lapPhieuNhapKho` tạo `PhieuNhapKho` và `ChiTietPhieuNhapKho`, rồi tăng tồn kho trong một transaction. Mỗi phiếu đặt hàng chỉ được nhập một lần.
4. `GD_LichSuNhapKho.php` xem lịch sử phiếu nhập.

### 5.8 Sản phẩm, tồn kho và nhà cung cấp

- `GD_QuanLyTonKho.php` gọi `SanPhamController::xuLy($laChuDoanhNghiep)`. Trang này cho phép thêm, sửa và xóa sản phẩm.
- Sản phẩm mới có tồn kho 0, mức tồn tối thiểu 30 và mức tồn mục tiêu 100 (`SanPhamRep`).
- `GD_ChonNhaCungCap.php` gọi `chonNhaCungCapController`. Sản phẩm chưa có nhà cung cấp được gán một hoặc nhiều nhà cung cấp đang hoạt động. Sản phẩm cần có nhà cung cấp trước khi đặt hàng hoặc bán.
- `GD_QuanLyNhaCungCap.php` (chủ doanh nghiệp) quản lý nhà cung cấp. Nhà cung cấp đang được tham chiếu thì không thể xóa.

### 5.9 Khuyến mãi (chủ doanh nghiệp)

- `GD_QuanLyChuongTrinhKhuyenMai.php` gọi `ChuongTrinhKhuyenMaiController`, có thêm, sửa và xóa.
- Hình thức: `PhanTram` (theo phần trăm) hoặc `SoTien` (số tiền cố định).
- Khi bán hàng, `khuyenMaiController` (các hàm tĩnh) lấy khuyến mãi đang hoạt động trong khoảng thời gian áp dụng và tính tiền giảm. Giảm theo số tiền không vượt quá tổng phụ.
- Khuyến mãi đã áp dụng cho hóa đơn không nên xóa. Kiểm tra cụ thể trong `ChuongTrinhKhuyenMaiRep` trước khi thay đổi.

### 5.10 Hoàn trả (chủ doanh nghiệp)

- Yêu cầu hoàn trả được tạo từ trang đơn hàng (mục 5.4), trạng thái `ChoDuyet`.
- `GD_XuLyHoanTra.php` gọi `HoanTraController`. Chủ doanh nghiệp chấp nhận (`chapNhan`) hoặc từ chối (`tuChoi`, bắt buộc có lý do tối đa 500 ký tự).
- Chỉ yêu cầu đang chờ mới được xử lý. Yêu cầu đã xử lý sẽ báo lỗi.
- Chấp nhận hiện chỉ đổi trạng thái sang `DaDuyet`. Không cộng lại tồn kho và không ghi nhận hoàn tiền.
- Mục menu của trang này đang bị comment, nên không hiển thị.

### 5.11 Nhân viên (chủ doanh nghiệp và nhân viên)

- `GD_QuanLyNhanVien.php` cho chủ doanh nghiệp thêm, sửa và xóa nhân viên. Nhân viên thường chỉ xem và sửa hồ sơ cá nhân, không sửa được CCCD.
- Khi thêm nhân viên, CCCD trở thành tên đăng nhập. Mật khẩu mặc định là ngày sinh theo định dạng `ddmmyyyy`, được băm trước khi lưu.
- Không xóa được chủ doanh nghiệp hoặc nhân viên đang có dữ liệu liên quan.

### 5.12 Báo cáo (chủ doanh nghiệp, nhân viên xem báo cáo ca)

- `GD_BaoCao.php` là trang chỉ mục, liệt kê nhân viên và ca.
- `Form_BaoCaoNhanVien.php` và `Form_BaoCaoCa.php` là báo cáo chi tiết. Ngày kết thúc `null` hiển thị "Chưa kết thúc".
- `BaoCao` đếm hóa đơn đã thanh toán và tính doanh thu. Hóa đơn được tính khi có giao dịch thành công. Truy vấn dùng `EXISTS` để không đếm lặp.
- Doanh thu không trừ các khoản hoàn trả.

---

## 6. Cấu trúc thư mục và file

### 6.1 Thư mục gốc

| File | Vai trò |
|---|---|
| `index.php` | Điểm vào, định tuyến theo trạng thái đăng nhập. |
| `db.php` | Cấu hình và hàm MySQLi dùng chung. |
| `schema.sql` | Schema và dữ liệu mẫu đang dùng. |
| `eightmart.sql` | Dump cũ, không tương thích trực tiếp với code. |
| `readme.md` | Tài liệu kiến trúc và vận hành của project. |
| `giao-dien.css`, `khung-giao-dien.css` | CSS giao diện tổng quát và CSS khung, sidebar dùng chung. |

### 6.2 `php/`

| File | Vai trò |
|---|---|
| `BaoMat.php` | So sánh chuỗi, sinh token ngẫu nhiên, băm và xác minh mật khẩu. |
| `XacThuc.php` | Quản lý session, xác minh tài khoản mỗi request, đăng nhập và đăng xuất. |
| `kiemtra_ketnoi.php` | Trang chẩn đoán kết nối MySQL. Cần xóa khi triển khai. |

**`php/Control/`**

| File | Vai trò |
|---|---|
| `dangNhapController.php` | Đăng nhập, kiểm tra biểu mẫu và CSRF. |
| `nhanVienController.php` | CRUD nhân viên và tài khoản. |
| `nhaCungCapController.php` | CRUD nhà cung cấp và kiểm tra tham chiếu. |
| `sanPhamController.php` | CRUD sản phẩm trên trang tồn kho. |
| `chonNhaCungCapController.php` | Gán nhà cung cấp cho sản phẩm. |
| `lapPhieuDatHangControl.php` | Lập phiếu đề nghị đặt hàng theo nhà cung cấp. |
| `duyetDatHangController.php` | Duyệt và từ chối phiếu đặt hàng, lịch sử đặt hàng. |
| `nhapKhoController.php` | Lập phiếu nhập kho và xem lịch sử nhập kho. |
| `donHangController.php` | Danh sách, chi tiết, hủy đơn, tạo yêu cầu hoàn trả. |
| `caLamViecController.php` | Kết thúc ca và hủy đơn đang xử lý của ca. |
| `chuongTrinhKhuyenMaiController.php` | CRUD chương trình khuyến mãi. |
| `khuyenMaiController.php` | Hàm tĩnh lấy khuyến mãi và tính tiền giảm khi bán hàng. |
| `hoanTraController.php` | Chấp nhận hoặc từ chối yêu cầu hoàn trả. |
| `xuLyHoanTra.php` | Endpoint POST cho thao tác hoàn trả. |
| `baoCao.php` | Truy vấn số liệu báo cáo nhân viên và ca. |

**`php/Entity/`**

| File | Vai trò |
|---|---|
| `NhanVien.php` | Nhân viên, chuẩn hóa và kiểm tra dữ liệu, tạo mật khẩu từ ngày sinh. |
| `NhaCungCap.php` | Nhà cung cấp và kiểm tra dữ liệu. |
| `SanPham.php` | Sản phẩm. |
| `ChuongTrinhKhuyenMai.php` | Chương trình khuyến mãi và kiểm tra dữ liệu. |
| `PhieuDeNghiDatHang.php` | Phiếu đề nghị đặt hàng và tổng chi phí. |
| `ChiTietPhieuDatHang.php` | Một dòng sản phẩm của phiếu đặt hàng. |

**`php/Repository/`**

| File | Vai trò |
|---|---|
| `TaiKhoanRep.php` | Đọc tài khoản, chuẩn hóa vai trò và xác thực đăng nhập. |
| `NhanVienRep.php` | Truy vấn và ghi nhân viên cùng tài khoản. |
| `NhaCungCapRep.php` | CRUD nhà cung cấp. |
| `SanPhamRep.php` | Truy vấn và ghi sản phẩm. |
| `PhieuDatHangRepository.php` | Đọc sản phẩm và nhà cung cấp, lưu phiếu đặt hàng. |
| `DuyetDatHangRep.php` | Đọc và cập nhật trạng thái phiếu đặt hàng khi duyệt hoặc từ chối. |
| `NhapKhoRep.php` | Lập phiếu nhập kho và cập nhật tồn kho. |
| `DonHangRepository.php` | Truy vấn và cập nhật đơn hàng. |
| `CaLamViecRepository.php` | Truy vấn và cập nhật ca làm việc. |
| `ChuongTrinhKhuyenMaiRep.php` | CRUD khuyến mãi. |
| `HoanTraRepository.php` | Đọc và cập nhật trạng thái yêu cầu hoàn trả. |

### 6.3 `html/`

| File | Trạng thái và vai trò |
|---|---|
| `GD_DangNhap.php` | Trang đăng nhập thật. |
| `GD_TrangChu.php` | Dashboard thật, lấy thống kê từ phiên và database. |
| `menu-items.php` | Mảng `$menu` dùng chung, lọc theo vai trò và đánh dấu trang hiện tại. |
| `GD_QuanLyCaLamViec.php` | Ca làm việc thật. |
| `GD_QuanLyBanHang.php` | Bán hàng thật. |
| `GD_DanhSachDonHang.php`, `suaDonHang.php`, `chiTietDonHang.php` | Đơn hàng thật. |
| `GD_QuanLyNhanVien.php` | CRUD nhân viên và hồ sơ cá nhân thật. |
| `GD_QuanLyTonKho.php`, `GD_ChonNhaCungCap.php` | Tồn kho và gán nhà cung cấp thật. |
| `GD_QuanLyNhaCungCap.php` | CRUD nhà cung cấp thật. |
| `GD_LapPhieuDatHang.php`, `GD_LichSuDatHang.php` | Lập phiếu và lịch sử đặt hàng thật. |
| `GD_DuyetPhieuDatHang.php` | Duyệt phiếu đặt hàng thật. |
| `GD_NhapKho.php`, `GD_LichSuNhapKho.php` | Nhập kho và lịch sử nhập kho thật. |
| `GD_QuanLyChuongTrinhKhuyenMai.php` | Khuyến mãi thật. |
| `GD_XuLyHoanTra.php` | Xử lý hoàn trả thật, mục menu đang bị ẩn. |
| `GD_BaoCao.php`, `Form_BaoCaoNhanVien.php`, `Form_BaoCaoCa.php` | Báo cáo thật. |
| `logout.php` | Endpoint POST đăng xuất. |
| `*.html` (ví dụ `GD_TrangChu.html`, `GD_QuanLyKhuyenMai.html`, `GD_DuyetPhieuDatHang.html`) | Bản mẫu tĩnh, không kết nối database. |

### 6.4 `ThanhToan/`

| File | Vai trò |
|---|---|
| `helpers.php` | Đọc POST, đọc mã sản phẩm và định dạng mã hiển thị. |
| `xulythanhtoan.php` | API JSON cho tìm sản phẩm, thanh toán, xác nhận, hủy chuyển khoản. |
| `thanh_toan.php` | Trang thanh toán kiểu cũ, không có trong menu, dùng SQL ghép chuỗi. |
| `hoadon.php` | Trang xem và in hóa đơn. |

---

## 7. Hàm và lớp chính

### 7.1 Kết nối MySQLi (`db.php`)

- `eightmart_mysqli_connection()`: tạo và giữ một kết nối duy nhất, đặt charset `utf8`.
- `eightmart_mysqli_execute($sql, $params = array())`: prepare, bind tham số theo kiểu (`i`, `d`, `s`) và thực thi.
- `eightmart_mysqli_fetch_all_assoc`, `..._fetch_one_assoc`, `..._fetch_value`, `..._affected_rows`: đọc kết quả.
- `eightmart_mysqli_begin_transaction()`, `eightmart_mysqli_commit()`, `eightmart_mysqli_rollback()`: quản lý transaction.

Một số file thanh toán cũ và API dùng trực tiếp `mysqli_query`.

### 7.2 Bảo mật và phiên

**`BaoMat` (`php/BaoMat.php`)**

- `bangNhau($a, $b)`: so sánh chuỗi bằng XOR tích lũy.
- `taoNgauNhien($soByte)`: ưu tiên OpenSSL, sau đó mcrypt, cuối cùng là `mt_rand`.
- `bamMatKhau($matKhau)`: PBKDF2-HMAC-SHA256, 30.000 vòng, lưu dạng `pbkdf2_sha256$...`.
- `kiemTraMatKhau($matKhau, $daLuu)`: nhận diện hash MD5 32 ký tự, PBKDF2 hoặc bcrypt.

**`XacThuc` (`php/XacThuc.php`)**

- `batDau()`, `layNguoiDung()`, `yeuCauDangNhap()`, `dangNhap($nguoiDung)`, `layTokenDangXuat()`, `kiemTraTokenDangXuat($token)`, `dangXuat()`.
- `THOI_GIAN_HET_HAN = 1800` giây.

### 7.3 Đăng nhập và tài khoản

- `DangNhapController::kiemTraCuPhapDauVao` và `xuLy`. Phần giới hạn số lần đăng nhập sai (khóa 120 giây) đang bị comment.
- `TaiKhoanRep::chuanHoaVaiTro`, `layNguoiDungTheoTaiKhoan`, `xacThuc`.

### 7.4 Nhân viên và nhà cung cấp

- `NhanVien`: `kiemTra()` kiểm tra CCCD 12 chữ số, điện thoại 10 chữ số, ngày sinh hợp lệ. `getMatKhauNgaySinh()` trả mật khẩu mặc định.
- `NhanVienRep`: `tonTaiCccd`, `them`, `taoTaiKhoan`, `capNhat`, `dangDuocThamChieu`, `xoa` (chạy trong transaction).
- `NhaCungCap`, `NhaCungCapRep`: tương tự, với `tonTaiTen`, `dangDuocThamChieu`, `xoa`.

### 7.5 Đặt hàng, nhập kho và duyệt

- `LapPhieuDatHangControl::xuLyLapPhieu`: nhóm sản phẩm theo nhà cung cấp, số lượng hợp lệ 1 đến 100.
- `PhieuDatHangRepository::savePhieuDatHang`: lưu phiếu và chi tiết trong transaction.
- `DuyetDatHangController::xuLyDuyetPhieu`: duyệt hoặc từ chối (bắt buộc lý do).
- `NhapKhoRep::lapPhieuNhapKho`: tạo phiếu nhập và cộng tồn kho trong transaction.

### 7.6 Đơn hàng và ca làm việc

- `DonHangController`: `layDanhSach`, `layChiTiet`, `huyDonHang($maHoaDon, $lyDo)`, `taoYeuCauHoanTra(...)`, các hàm định dạng mã và tiền. Có hàm tạo và kiểm tra CSRF token.
- `caLamViecController`: `ketThucCa` (chặn nếu còn đơn đang xử lý), `huyDonDangXuLy`.

### 7.7 Hoàn trả và báo cáo

- `HoanTraController`: `layDanhSach`, `chapNhan`, `tuChoi`, `kiemTraDangChoDuyet`.
- `HoanTraRepository::capNhatTrangThai`: cập nhật có điều kiện theo trạng thái cũ.
- `BaoCao`: `getDanhSachNhanVien`, `getDanhSachCa`, `getBaoCaoNhanVien`, `getBaoCaoCa`.

### 7.8 API thanh toán (`ThanhToan/xulythanhtoan.php`)

- `tim_san_pham`, `thanh_toan`, `xac_nhan_chuyen_khoan`, `huy_chuyen_khoan`, `lay_ca_dang_mo`, `danh_dau_huy`, `tra_ve`, `bao_loi`.
- Các action: GET `action=tim_sp`; POST `action=thanh_toan`, `action=xac_nhan`, `action=huy`. Response là JSON.
- Mã QR dùng URL dịch vụ VietQR. Thông tin tài khoản nhận tiền được viết trong giao diện, không phải tích hợp cổng thanh toán tự động.

---

## 8. Cơ sở dữ liệu

Database mặc định là `eightmart`. `schema.sql` tạo các bảng:

| Bảng | Mục đích và liên kết |
|---|---|
| `NhanVien` | Hồ sơ nhân viên, được tham chiếu bởi tài khoản, ca, hóa đơn và phiếu. |
| `TaiKhoan` | Tên đăng nhập, hash mật khẩu, vai trò, trạng thái. Mỗi tài khoản gắn với một nhân viên. |
| `KhachHang` | Khách hàng, mỗi giao dịch bán có thể tạo bản ghi mới. |
| `NhaCungCap` | Nhà cung cấp. |
| `NhaCungCap_SanPham` | Nhà cung cấp nào cung cấp sản phẩm nào. |
| `SanPham` | Tên, giá bán, trạng thái, tồn tối thiểu, tồn mục tiêu, tồn hiện tại. |
| `ChuongTrinhKhuyenMai` | Thời gian, hình thức, mức giảm, trạng thái. |
| `CaLamViec` | Thời gian, trạng thái ca, nhân viên mở và đóng. |
| `HoaDon` | Đầu hóa đơn, liên kết với khách hàng, nhân viên và ca. |
| `HoaDon_ChuongTrinhKhuyenMai` | Khuyến mãi áp dụng cho hóa đơn. |
| `ChiTietHoaDon` | Dòng hóa đơn, khóa chính ghép hóa đơn và sản phẩm. |
| `ThanhToan` | Phương thức, số tiền, trạng thái, người xác nhận, hóa đơn. |
| `PhieuYeuCauTraHang` | Yêu cầu hoàn trả, lý do, trạng thái, người xử lý. |
| `ChiTietPhieuYeuCauTraHang` | Sản phẩm và số lượng trả. |
| `PhieuDeNghiDatHang` | Phiếu đề nghị đặt hàng, người lập, người duyệt, tổng chi phí, trạng thái. |
| `ChiTietPhieuDeNghiDatHang` | Dòng phiếu đặt hàng: sản phẩm, số lượng, đơn giá, nhà cung cấp. |
| `PhieuNhapKho` | Phiếu nhập kho, liên kết phiếu đặt hàng. |
| `ChiTietPhieuNhapKho` | Số lượng thực nhận. |

### Giá trị trạng thái

| Bảng.cột | Giá trị |
|---|---|
| `NhanVien.TrangThai`, `SanPham.TrangThai`, `NhaCungCap.TrangThai` | `HoatDong`, `NgungHoatDong` |
| `HoaDon.TrangThai` | `ChoThanhToan`, `DaThanhToan`, `DaHuy`. Dữ liệu mẫu có thể dùng `HoanThanh`, được coi là đã thanh toán. |
| `ThanhToan.TrangThai` | `ThanhCong`, `ChoXacNhan`, `ThatBai` |
| `ThanhToan.PhuongThucThanhToan` | `TienMat`, `ChuyenKhoan` |
| `CaLamViec.TrangThai` | `DangMo`, `DaDong` |
| `PhieuDeNghiDatHang.TrangThai`, `PhieuYeuCauTraHang.TrangThai` | `ChoDuyet`, `DaDuyet`, `TuChoi` |
| `ChuongTrinhKhuyenMai.HinhThucKhuyenMai` | `PhanTram`, `SoTien` |

---

## 9. Trang và menu

| Mục menu | File | Vai trò hiển thị |
|---|---|---|
| Quản lý ca làm việc | `GD_QuanLyCaLamViec.php` | Chủ doanh nghiệp, thu ngân, nhân viên |
| Quản lý bán hàng | `GD_QuanLyBanHang.php`, `GD_DanhSachDonHang.php` | Chủ doanh nghiệp, thu ngân |
| Quản lý nhân viên / Thông tin cá nhân | `GD_QuanLyNhanVien.php` | Tất cả |
| Quản lý tồn kho | `GD_QuanLyTonKho.php`, `GD_ChonNhaCungCap.php` | Chủ doanh nghiệp, thủ kho |
| Lập phiếu đặt hàng | `GD_LapPhieuDatHang.php` | Thủ kho |
| Lịch sử đặt hàng | `GD_LichSuDatHang.php` | Thủ kho |
| Lập phiếu nhập kho | `GD_NhapKho.php` | Thủ kho |
| Lịch sử nhập kho | `GD_LichSuNhapKho.php` | Thủ kho |
| Duyệt phiếu đặt hàng | `GD_DuyetPhieuDatHang.php` | Chủ doanh nghiệp |
| Quản lý nhà cung cấp | `GD_QuanLyNhaCungCap.php` | Chủ doanh nghiệp |
| Quản lý khuyến mãi | `GD_QuanLyChuongTrinhKhuyenMai.php` | Chủ doanh nghiệp |
| Báo cáo | `GD_BaoCao.php` (kèm `Form_BaoCaoCa.php`, `Form_BaoCaoNhanVien.php`) | Chủ doanh nghiệp |
| Xử lý hoàn trả | `GD_XuLyHoanTra.php` | Đang bị comment, ẩn khỏi menu |

---

## 10. Vấn đề đã biết

Các mục này nên được xử lý trước khi đưa vào sử dụng thật.

1. **Thu ngân bị chặn ở trang ca làm việc.** Menu cho phép thu ngân vào `GD_QuanLyCaLamViec.php`, nhưng trang này kiểm tra vai trò sau khi chuẩn hóa về `nhanvien`, nên thu ngân nhận HTTP 403. Nên kiểm tra theo `vai_tro_goc`.
2. **Khóa đăng nhập bị tắt.** Đoạn kiểm tra `eightmart_khoa_den` trong `dangNhapController.php` đang bị comment, nên có thể thử mật khẩu không giới hạn.
3. **Hoàn trả chưa hoàn chỉnh.** Chấp nhận hoàn trả chỉ đổi trạng thái. Không cộng lại tồn kho, không ghi nhận hoàn tiền và không trừ doanh thu trong báo cáo. Mục menu đang bị ẩn.
4. **Mật khẩu MD5.** Tài khoản mẫu dùng MD5. Đăng nhập vẫn chấp nhận MD5 và không tự băm lại. MD5 không an toàn để lưu mật khẩu thật.
5. **Không có giao diện gán vai trò.** Tài khoản mới đi kèm vai trò nhân viên. Muốn gán thu ngân hoặc thủ kho phải sửa trực tiếp trong database.
6. **Chuyển khoản bị bỏ dở chặn đóng ca.** Hóa đơn `ChoThanhToan` không tự hết hạn. Nếu không có tác vụ định kỳ, thu ngân phải hủy đơn thủ công trước khi kết thúc ca.
7. **Xác nhận chuyển khoản thủ công.** QR không tự đối soát với giao dịch ngân hàng. Tài khoản nhận tiền được viết trong giao diện, nên cần chuyển sang file cấu hình.
8. **Phân quyền không đồng nhất.** Một số controller kiểm tra vai trò chủ doanh nghiệp, một số chỉ yêu cầu đăng nhập. Cần rà soát trước khi triển khai nhiều vai trò.
9. **CSRF không đầy đủ.** Đăng nhập, đăng xuất và nhân viên có token. Một số form bán hàng, nhà cung cấp và hoàn trả chưa thấy token trong các trang đã rà soát.
10. **Trang thanh toán cũ.** `ThanhToan/thanh_toan.php` ghi vào cùng bảng nhưng khác luồng, và dùng SQL ghép chuỗi. Hãy xóa hoặc bảo vệ nếu vẫn truy cập được.
11. **Trang chẩn đoán còn tồn tại.** `php/kiemtra_ketnoi.php` lộ thông tin kết nối. Hãy xóa khi triển khai.
12. **Bản mẫu tĩnh.** Các file `html/*.html` chứa dữ liệu viết cứng và liên kết tới trang không tồn tại. Không dùng chúng làm giao diện thật.
13. **Dữ liệu tiếng Việt và phiên bản cũ.** PHP 5.2.6, MySQL 5.0.51b và `TIMESTAMP` có giới hạn năm 2038. `NVARCHAR` không sửa được dữ liệu đã lỗi mã hóa.
14. **Mật khẩu mặc định dễ đoán.** Mật khẩu nhân viên được tạo từ ngày sinh. Nên yêu cầu đổi mật khẩu khi triển khai.
15. **Mã báo cáo trùng lặp.** `GD_BaoCao.php`, `Form_BaoCaoCa.php` và `Form_BaoCaoNhanVien.php` lặp lại các hàm hỗ trợ.
16. **Không có bộ test tự động.** Cần kiểm tra thủ công các luồng sau khi import schema.

---

## 11. Gợi ý kiểm tra khi có lỗi

- **Lỗi kết nối:** kiểm tra MySQL đang chạy, database `eightmart` đã tồn tại, và cấu hình trong `db.php`.
- **"table" hoặc "column not found":** có thể đã import `eightmart.sql` cũ thay vì `schema.sql`.
- **Không đăng nhập được:** kiểm tra tài khoản và nhân viên đang hoạt động, tên đăng nhập và mật khẩu.
- **Tiếng Việt sai dấu:** kiểm tra file SQL dạng UTF-8, `SET NAMES utf8` và dữ liệu trong database.
- **Không kết thúc được ca:** kiểm tra còn đơn `ChoThanhToan` nào trong ca. Hoàn tất hoặc hủy đơn đó.
- **Hóa đơn chuyển khoản không hoàn tất:** kiểm tra hạn 300 giây, tồn kho và trạng thái thanh toán. API trả lỗi JSON.
- **Bấm nút không có tác dụng:** kiểm tra liên kết có trỏ tới file `.php` hoạt động, không phải `.html` mẫu.
- **Thu ngân không vào được trang ca:** xem Vấn đề đã biết số 1.

---

## 12. Quy ước khi phát triển

- Giữ cú pháp tương thích PHP 5.2: dùng `array()`, không dùng `[]`, `password_hash()` hay `hash_equals()`.
- Đặt quy tắc nghiệp vụ trong `Control`, SQL trong `Repository`, kiểm tra dữ liệu đầu vào trong `Entity`.
- Escape mọi giá trị in ra màn hình. Dùng prepared statement cho mọi truy vấn có dữ liệu đầu vào.
- Bọc thao tác ghi nhiều bước trong transaction và rollback khi lỗi.
- Dùng đúng tên trạng thái và tiền tố mã đã nêu.
- Kiểm tra quyền ở cả menu lẫn bên trong trang.

---

## 13. Thuật ngữ

| Thuật ngữ | Nghĩa |
|---|---|
| Ca làm việc | Ca làm việc (ca) |
| Hóa đơn | Hóa đơn, đơn hàng |
| Tiền mặt, chuyển khoản | Hình thức thanh toán |
| Phiếu đề nghị đặt hàng (PDH) | Phiếu đề nghị đặt hàng gửi nhà cung cấp |
| Phiếu nhập kho (PNK) | Phiếu ghi nhận hàng nhập về |
| Tồn kho | Hàng tồn trong kho |
| Mức tồn tối thiểu, mức tồn mục tiêu | Ngưỡng cần đặt hàng và mức nên đạt |
| Khuyến mãi | Chương trình giảm giá |
| Hoàn trả | Khách trả hàng, yêu cầu hoàn tiền |
| Nhà cung cấp (NCC) | Đơn vị cung cấp hàng |
| Chủ doanh nghiệp | Quản lý cao nhất của cửa hàng |
| Thu ngân | Nhân viên bán hàng và thanh toán |
| Thủ kho | Nhân viên quản lý kho |
| CCCD | Căn cước công dân (12 chữ số) |
| Giá bán | Giá bán lẻ |
| Đơn giá nhập | Giá nhập hàng từ nhà cung cấp |
