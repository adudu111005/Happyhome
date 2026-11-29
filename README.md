# Trang-Web-Qu-n-L-Ph-ng-Tr-Happyhome
---
## Cập nhật: các chức năng bổ sung (Khách thuê / Nhân viên / Quản lý)

**Cách cài:** import một file duy nhất `happyhome.sql` (đã gồm cấu trúc đầy đủ + dữ liệu mẫu tuỳ chọn, mật khẩu tài khoản mẫu `MatKhauMoi123`). Nếu dùng CSDL cũ, các cột còn thiếu vẫn được tự thêm khi mở trang (`includes/schema.php`).

| Vai trò | Chức năng | File |
|---|---|---|
| Khách thuê | Tìm kiếm phòng theo loại, giá, diện tích | `pages/khachthue/phong.php` |
| Khách thuê | Xem chi tiết phòng | `pages/khachthue/chitietphong.php` |
| Khách thuê | Xem hóa đơn, công nợ, lịch sử; gửi thông tin thanh toán | `hoadon.php`, `chitiethoadon.php` |
| Khách thuê | Gửi phản hồi / báo sự cố, theo dõi xử lý | `kiennghi.php` |
| Khách thuê | Đánh giá phòng, dịch vụ | `danhgia.php` |
| Nhân viên | Danh sách công việc, cập nhật tiến độ | `pages/nhanvien/congviec/*` |
| Quản lý | Lập hóa đơn hằng tháng | `pages/admin/quanlytaichinh/hoadon.php?tab=lap` |
| Quản lý | Xác nhận thanh toán, ghi nhận tiền mặt / chuyển khoản | `hoadon.php` (tab Xác nhận, trang chi tiết) |
| Quản lý | Tạo & phân công công việc, kiểm tra / xác nhận kết quả | `pages/admin/quanlycongviec/*` |
| Quản lý | Tiếp nhận & phân công xử lý phản hồi | `pages/admin/quanlykhachthue/kiennghi.php` |
| Quản lý | Hợp đồng (cần để lập hóa đơn) | `pages/admin/quanlykhachthue/hopdong.php` |

## Tổ chức mã nguồn

- `config/database.php`: kết nối MySQL.
- `includes/auth.php`: session, tài khoản hiện tại và kiểm tra quyền theo vai trò.
- `auth/changepass.php`: trang đổi mật khẩu dùng chung cho mọi vai trò.
- `includes/admin.php`, `khachthue.php`, `nhanvien.php`: khởi tạo ngữ cảnh và bảo vệ trang theo vai trò.
- `includes/header.php`, `footer.php`, `navigation.php`: khung giao diện và menu.
- `includes/common.php`: tiện ích chung, CSRF, thông báo và nhãn trạng thái.
- `includes/congviec.php`, `hoadon.php`: xử lý nghiệp vụ công việc và hóa đơn.
- `includes/schema.php`: bổ sung các cột tương thích cho cơ sở dữ liệu hiện có.
- `assets/css/app.css`: giao diện thống nhất cho Quản lý, Khách thuê và Nhân viên.
- `assets/css/welcome.css`: giao diện trang chào/đăng nhập; `assets/js/script.js`: tương tác phía trình duyệt.
- `pages/`: nội dung từng trang, chia theo vai trò và nghiệp vụ.
- `pages/admin/index.php`: dashboard dành cho Quản lý/Admin; Nhân viên và Khách thuê được chuyển về dashboard theo vai trò.
