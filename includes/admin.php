<?php
// Khung dùng chung cho các trang của Quản lý (hợp đồng, hóa đơn, công việc, kiến nghị).
// Chỉ Quản lý / Admin được truy cập.

session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['vaiTro']) || !is_string($_SESSION['vaiTro'])
    || !in_array($_SESSION['vaiTro'], array('QuanLy', 'Admin'), true)) {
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
$tenDangNhap = isset($_SESSION['ten_dang_nhap']) ? (string) $_SESSION['ten_dang_nhap'] : '';
$vaiTro = (string) $_SESSION['vaiTro'];


/* ---------- Khung giao diện ---------- */
function hhAdminMenu(): array
{
    return array(
        array('🏠', 'Tổng quan', '/HappyHome/pages/admin/index.php'),
        array('🚪', 'Quản lý phòng', '/HappyHome/pages/admin/quanlyphong/index.php'),
        array('👥', 'Khách thuê', '/HappyHome/pages/admin/quanlykhachthue/index.php'),
        array('👨‍💼', 'Nhân viên', '/HappyHome/pages/admin/quanlynhanvien/index.php'),
        array('📄', 'Hợp đồng', '/HappyHome/pages/admin/quanlykhachthue/hopdong.php'),
        array('🧾', 'Hóa đơn', '/HappyHome/pages/admin/quanlytaichinh/hoadon.php'),
        array('💰', 'Thu chi', '/HappyHome/pages/admin/quanlytaichinh/thuchi.php'),
        array('🛠️', 'Công việc', '/HappyHome/pages/admin/quanlycongviec/index.php'),
        array('📩', 'Kiến nghị', '/HappyHome/pages/admin/quanlykhachthue/kiennghi.php'),
    );
}

function hhAdminHeader(string $title, string $subtitle, string $activeName): void
{
    global $tenDangNhap, $vaiTro;
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . hhE($title) . ' - HappyHome</title>'
        . '<link rel="stylesheet" href="/HappyHome/assets/css/dashboard.css">'
        . '<style>' . hhCss() . '</style></head><body><div class="container">'
        . '<aside class="sidebar"><div class="logo">Happy<span>Home.</span></div><p class="menu-title">MENU CHÍNH</p><nav>';
    foreach (hhAdminMenu() as $m) {
        echo '<a href="' . hhE($m[2]) . '" class="' . ($m[1] === $activeName ? 'active' : '') . '"><span>' . hhE($m[0]) . '</span> ' . hhE($m[1]) . '</a>';
    }
    echo '</nav><div class="sidebar-bottom"><a href="/HappyHome/auth/logout.php" class="logout">🚪 Đăng xuất</a></div></aside>'
        . '<main class="main-content"><header class="topbar"><div><h2>' . hhE($title) . '</h2><p>' . hhE($subtitle) . '</p></div>'
        . '<div class="user-info"><div class="avatar">👤</div><div><strong>' . hhE($tenDangNhap) . '</strong><p>'
        . ($vaiTro === 'Admin' ? 'Admin' : 'Quản lý') . '</p></div></div></header><section class="hh-page">';
    $f = hhTakeFlash();
    if ($f) {
        $t = in_array($f['type'], array('success', 'error', 'warning'), true) ? $f['type'] : 'warning';
        echo '<div class="hh-alert ' . $t . '">' . hhE($f['text']) . '</div>';
    }
}

function hhAdminFooter(): void
{
    echo '</section><footer>© 2026 HappyHome - Hệ thống quản lý nhà trọ</footer></main></div></body></html>';
}

