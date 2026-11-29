<?php
// Khung dùng chung cho các trang của Khách thuê (tìm phòng, hóa đơn, phản hồi, đánh giá...).

require_once __DIR__ . '/auth.php';
$currentUser = hhRequireRole(array('KhachThue'));

ob_start();
require_once dirname(__DIR__) . '/config/database.php';
ob_end_clean();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/navigation.php';
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/footer.php';
hhEnsureSchema($conn);

$maTaiKhoan = $currentUser['id'];
$tenDangNhap = $currentUser['username'] !== '' ? $currentUser['username'] : 'Khách thuê';

// Hồ sơ khách thuê gắn với tài khoản đang đăng nhập
$stmt = $conn->prepare('SELECT * FROM khachthue WHERE MaTaiKhoan = ? LIMIT 1');
$stmt->bind_param('i', $maTaiKhoan);
$stmt->execute();
$khach = $stmt->get_result()->fetch_assoc();
$stmt->close();
$maKhachThue = $khach ? (int) $khach['MaKhachThue'] : 0;
$tenHienThi = $khach ? $khach['HoTen'] : $tenDangNhap;

if (!$khach) {
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>HappyHome</title></head><body style="font-family:Arial;padding:40px">'
        . '<h3>Tài khoản chưa có hồ sơ khách thuê</h3><p>Vui lòng liên hệ Quản lý để được tạo hồ sơ.</p><p><a href="/HappyHome/auth/logout.php">Đăng xuất</a></p></body></html>';
    exit();
}

// Các phòng khách đã / đang thuê (dùng cho gửi phản hồi, đánh giá)
function hhPhongCuaKhach(mysqli $conn, int $maKhachThue, bool $chiDangThue = false): array
{
    $sql = "SELECT DISTINCT p.MaPhong, p.TenPhong, MAX(hd.TrangThai = 'HieuLuc') AS DangThue
            FROM hopdong hd JOIN phong p ON p.MaPhong = hd.MaPhong
            WHERE hd.MaKhachThue = ? AND hd.TrangThai IN ('HieuLuc','HetHan')"
        . ($chiDangThue ? " AND hd.TrangThai = 'HieuLuc'" : '') . ' GROUP BY p.MaPhong, p.TenPhong ORDER BY p.TenPhong';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $maKhachThue);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $r;
}

// Hiển thị sao: 4.0 -> ★★★★☆
function hhSao(float $n): string
{
    $r = (int) round($n);
    return '<span class="hh-stars">' . str_repeat('★', $r) . '<span class="off">' . str_repeat('★', 5 - $r) . '</span></span>';
}
