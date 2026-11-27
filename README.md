# Trang-Web-Qu-n-L-Ph-ng-Tr-Happyhome
---
## Cập nhật: các chức năng bổ sung (Khách thuê / Nhân viên / Quản lý)

**Cách cài:** import một file duy nhất `happyhome.sql` (đã gồm cấu trúc đầy đủ + dữ liệu mẫu tuỳ chọn, mật khẩu tài khoản mẫu `MatKhauMoi123`). Nếu dùng CSDL cũ, các cột còn thiếu vẫn được tự thêm khi mở trang (`includes/schema.php`).

| Vai trò | Chức năng | File |
|---|---|---|
| Khách thuê | Tìm kiếm phòng theo loại, giá, diện tích | `pages/khachthue/phong.php` |
| Khách thuê | Xem chi tiết phòng | `pages/khachthue/chitietphong.php` |
| Khách thuê | Xem hóa đơn, công nợ, lịch sử; gửi thông tin thanh toán | `hoadon.php`, `chitiethoadon.php` |
| Khách thuê | Gửi phản hồi / báo sự cố (kèm ảnh), theo dõi xử lý | `kiennghi.php` |
| Khách thuê | Đánh giá phòng, dịch vụ | `danhgia.php` |
| Nhân viên | Danh sách công việc, cập nhật tiến độ | `pages/nhanvien/congviec/*` |
| Quản lý | Lập hóa đơn hằng tháng | `pages/admin/quanlytaichinh/hoadon.php?tab=lap` |
| Quản lý | Xác nhận thanh toán, ghi nhận tiền mặt / chuyển khoản | `hoadon.php` (tab Xác nhận, trang chi tiết) |
| Quản lý | Tạo & phân công công việc, kiểm tra / xác nhận kết quả | `pages/admin/quanlycongviec/*` |
| Quản lý | Tiếp nhận & phân công xử lý phản hồi | `pages/admin/quanlykhachthue/kiennghi.php` |
| Quản lý | Hợp đồng (cần để lập hóa đơn) | `pages/admin/quanlykhachthue/hopdong.php` |

Dùng chung: `includes/common.php`, `admin.php`, `khachthue.php`, `congviec.php`.
