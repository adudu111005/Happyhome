<?php
// Khung dùng chung cho các trang của Khách thuê (tìm phòng, hóa đơn, phản hồi, đánh giá...).

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['vaiTro'] ?? '') !== 'KhachThue') {
    header('Location: /HappyHome/welcome.php');
    exit();
}

ob_start();
require_once dirname(__DIR__) . '/config/database.php';
ob_end_clean();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/common.php';
hhEnsureSchema($conn);

$maTaiKhoan = (int) $_SESSION['user_id'];
$tenDangNhap = isset($_SESSION['ten_dang_nhap']) ? (string) $_SESSION['ten_dang_nhap'] : 'Khách thuê';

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

function hhKhachMenu(): array
{
    return array(
        array('🏠', 'Trang chủ', '/HappyHome/pages/khachthue/index.php'),
        array('🔍', 'Tìm kiếm phòng', '/HappyHome/pages/khachthue/phong.php'),
        array('📄', 'Hợp đồng của tôi', '/HappyHome/pages/khachthue/hopdong.php'),
        array('🧾', 'Hóa đơn và thanh toán', '/HappyHome/pages/khachthue/hoadon.php'),
        array('📩', 'Kiến nghị / Báo sự cố', '/HappyHome/pages/khachthue/kiennghi.php'),
        array('⭐', 'Đánh giá phòng, dịch vụ', '/HappyHome/pages/khachthue/danhgia.php'),
        array('👤', 'Thông tin cá nhân', '/HappyHome/pages/khachthue/thongtin.php'),
    );
}

function hhKhachHeader(string $title, string $subtitle, string $activeUrl): void
{
    global $tenHienThi;
    $initial = mb_strtoupper(mb_substr($tenHienThi, 0, 1, 'UTF-8'), 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . hhE($title) . ' - HappyHome</title><link rel="stylesheet" href="/HappyHome/assets/css/khachthue.css"><style>' . hhCss()
        . '.hh-btn,.hh-pages .current,.hh-tabs a.active{background:#2563eb;border-color:#2563eb}.hh-btn:hover{background:#1d4ed8}'
        . '.hh-btn.secondary{background:#fff;border-color:#d5dce5;color:#344054}.hh-btn.success{background:#1e8449}.hh-btn.danger{background:#c0392b}'
        . '.hh-heading h1,.hh-stat-value{color:#1e40af}.hh-stat-value.red{color:#b42318}'
        . '.hh-rooms{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px}'
        . '.hh-room{background:#fff;border:1px solid #e3e8ee;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 2px 8px rgba(27,55,80,.05)}'
        . '.hh-room-img{height:120px;background:linear-gradient(135deg,#dbeafe,#eff6ff);display:flex;align-items:center;justify-content:center;font-size:46px}'
        . '.hh-room-body{padding:16px;display:flex;flex-direction:column;gap:8px;flex:1}.hh-room-body h3{font-size:17px;color:#1e293b}'
        . '.hh-price{color:#2563eb;font-size:18px;font-weight:700}.hh-meta{color:#667085;font-size:13px}'
        . '.hh-stars{color:#f5a623;letter-spacing:1px}.hh-stars .off{color:#d0d5dd}'
        . '</style></head><body><div class="container"><aside class="sidebar"><div class="logo">Happy<span>Home</span></div><div class="menu-title">KHÁCH THUÊ</div><nav class="menu">';
    foreach (hhKhachMenu() as $m) {
        echo '<a href="' . hhE($m[2]) . '" class="' . ($m[2] === $activeUrl ? 'active' : '') . '"><span class="menu-icon">' . $m[0] . '</span> ' . hhE($m[1]) . '</a>';
    }
    echo '</nav><div class="sidebar-bottom"><a href="/HappyHome/auth/logout.php"><span>🚪</span> Đăng xuất</a></div></aside>'
        . '<main class="main"><header class="topbar"><div><h2>' . hhE($title) . '</h2><p>' . hhE($subtitle) . '</p></div>'
        . '<div class="user-info"><div class="avatar">' . hhE($initial) . '</div><div><strong>' . hhE($tenHienThi) . '</strong><small>Khách thuê</small></div></div></header>'
        . '<section class="content"><div class="hh-page">';
    $f = hhTakeFlash();
    if ($f) {
        $t = in_array($f['type'], array('success', 'error', 'warning'), true) ? $f['type'] : 'warning';
        echo '<div class="hh-alert ' . $t . '">' . hhE($f['text']) . '</div>';
    }
}

function hhKhachFooter(): void
{
    echo '</div></section><footer class="footer">© 2026 HappyHome - Hệ thống quản lý nhà trọ</footer></main></div></body></html>';
}

// Hiển thị sao: 4.0 -> ★★★★☆
function hhSao(float $n): string
{
    $r = (int) round($n);
    return '<span class="hh-stars">' . str_repeat('★', $r) . '<span class="off">' . str_repeat('★', 5 - $r) . '</span></span>';
}
