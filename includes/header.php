<?php
function hhRoleHeader(
    string $title,
    string $subtitle,
    string $activeName,
    string $userName,
    string $roleName,
    string $menuTitle,
    array $menu
): void
{
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . hhE($title) . ' - HappyHome</title>'
        . '<link rel="stylesheet" href="/HappyHome/assets/css/app.css"></head><body><div class="container app-shell">'
        . '<aside class="sidebar" id="roleSidebar"><div class="logo">Happy<span>Home.</span></div>'
        . '<p class="menu-title">' . hhE($menuTitle) . '</p><nav>';
    foreach ($menu as $m) {
        echo '<a href="' . hhE($m['url']) . '" class="' . ($m['name'] === $activeName ? 'active' : '') . '"><span>' . hhE($m['icon']) . '</span> ' . hhE($m['name']) . '</a>';
    }
    echo '</nav><div class="sidebar-bottom"><a href="/HappyHome/auth/logout.php" class="logout">🚪 Đăng xuất</a></div></aside>'
        . '<main class="main-content"><header class="topbar"><div class="page-heading">'
        . '<button class="mobile-menu" type="button" id="roleMenuButton" aria-label="Mở menu">☰</button>'
        . '<div><h2>' . hhE($title) . '</h2><p>' . hhE($subtitle) . '</p></div></div>'
        . '<div class="user-info"><div class="avatar">👤</div><div><strong>' . hhE($userName) . '</strong><p>'
        . hhE($roleName) . '</p></div></div></header><section class="hh-page">';
    $f = hhTakeFlash();
    if ($f) {
        $t = in_array($f['type'], array('success', 'error', 'warning'), true) ? $f['type'] : 'warning';
        echo '<div class="hh-alert ' . $t . '">' . hhE($f['text']) . '</div>';
    }
}

function hhAdminHeader(string $title, string $subtitle, string $activeName): void
{
    global $tenDangNhap, $vaiTro;
    hhRoleHeader(
        $title,
        $subtitle,
        $activeName,
        $tenDangNhap,
        $vaiTro === 'Admin' ? 'Admin' : 'Quản lý',
        'MENU CHÍNH',
        hhAdminMenu()
    );
}

function hhKhachHeader(string $title, string $subtitle, string $activeUrl): void
{
    global $tenHienThi;
    $menu = hhKhachMenu();
    $activeName = '';
    foreach ($menu as $item) {
        if ($item['url'] === $activeUrl) {
            $activeName = $item['name'];
            break;
        }
    }
    hhRoleHeader($title, $subtitle, $activeName, $tenHienThi, 'Khách thuê', 'KHÁCH THUÊ', $menu);
}

function hienThiKhungNhanVien($title, $activePage)
{
    global $baseUrl, $nhanVien;

    $roleName = $nhanVien['LoaiNhanVien'] === 'KyThuat'
        ? "Nhân viên kỹ thuật"
        : "Nhân viên vệ sinh";
    $activeNames = array(
        'dashboard' => 'Tổng quan',
        'tasks' => 'Công việc',
        'history' => 'Lịch sử công việc',
        'profile' => 'Thông tin cá nhân',
        'password' => 'Đổi mật khẩu',
    );
    $menu = array(
        array('icon' => '🏠', 'name' => 'Tổng quan', 'url' => $baseUrl . '/pages/nhanvien/index.php'),
        array('icon' => '🛠️', 'name' => 'Công việc', 'url' => $baseUrl . '/pages/nhanvien/congviec/index.php'),
        array('icon' => '🕘', 'name' => 'Lịch sử công việc', 'url' => $baseUrl . '/pages/nhanvien/congviec/lichsu.php'),
        array('icon' => '👤', 'name' => 'Thông tin cá nhân', 'url' => $baseUrl . '/pages/nhanvien/thongtin.php'),
        array('icon' => '🔒', 'name' => 'Đổi mật khẩu', 'url' => $baseUrl . '/auth/changepass.php'),
    );
    hhRoleHeader(
        $title,
        'Trang làm việc của nhân viên',
        $activeNames[$activePage] ?? '',
        $nhanVien['HoTen'] ?? 'Nhân viên',
        $roleName,
        'NHÂN VIÊN',
        $menu
    );
}