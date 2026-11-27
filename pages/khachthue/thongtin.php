<?php
require_once __DIR__ . '/../../includes/khachthue.php';
$self = '/HappyHome/pages/khachthue/thongtin.php';
$stmt = $conn->prepare('SELECT Email, SoDienThoai, TenDangNhap FROM taikhoan WHERE MaTaiKhoan = ?');
$stmt->bind_param('i', $maTaiKhoan);
$stmt->execute();
$tk = $stmt->get_result()->fetch_assoc() ?: array();
$stmt->close();
$sdt = $khach['SoDienThoai'] ?? ($tk['SoDienThoai'] ?? '');
hhKhachHeader('Thông tin cá nhân', 'Hồ sơ khách thuê của bạn', $self);
?>
<div class="hh-card" style="max-width:760px"><h3>Hồ sơ khách thuê</h3>
    <div class="hh-detail">
        <div><span>Họ tên</span><strong><?php echo hhE($khach['HoTen']); ?></strong></div>
        <div><span>Tên đăng nhập</span><strong><?php echo hhE($tk['TenDangNhap'] ?? $tenDangNhap); ?></strong></div>
        <div><span>CCCD</span><strong><?php echo hhE($khach['CCCD'] ?: 'Chưa cập nhật'); ?></strong></div>
        <div><span>Số điện thoại</span><strong><?php echo hhE($sdt ?: 'Chưa cập nhật'); ?></strong></div>
        <div><span>Email</span><strong><?php echo hhE($tk['Email'] ?? '') ?: 'Chưa cập nhật'; ?></strong></div>
        <div><span>Ngày sinh</span><strong><?php echo hhDate($khach['NgaySinh'] ?? null); ?></strong></div>
        <div style="grid-column:1/-1"><span>Địa chỉ</span><strong><?php echo hhE($khach['DiaChi'] ?: 'Chưa cập nhật'); ?></strong></div>
    </div>
    <p class="hh-note">Cần thay đổi thông tin? Vui lòng liên hệ Quản lý để được cập nhật.</p></div>
<?php hhKhachFooter();
