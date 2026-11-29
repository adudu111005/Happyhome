<?php

function hhAdminMenu(): array
{
    return array(
        array('icon' => '🏠', 'name' => 'Tổng quan', 'url' => '/HappyHome/pages/admin/index.php'),
        array('icon' => '🚪', 'name' => 'Quản lý phòng', 'url' => '/HappyHome/pages/admin/quanlyphong/index.php'),
        array('icon' => '👥', 'name' => 'Khách thuê', 'url' => '/HappyHome/pages/admin/quanlykhachthue/index.php'),
        array('icon' => '👨‍💼', 'name' => 'Nhân viên', 'url' => '/HappyHome/pages/admin/quanlynhanvien/index.php'),
        array('icon' => '📄', 'name' => 'Hợp đồng', 'url' => '/HappyHome/pages/admin/quanlykhachthue/hopdong.php'),
        array('icon' => '🧾', 'name' => 'Hóa đơn', 'url' => '/HappyHome/pages/admin/quanlytaichinh/hoadon.php'),
        array('icon' => '💰', 'name' => 'Thu chi', 'url' => '/HappyHome/pages/admin/quanlytaichinh/thuchi.php'),
        array('icon' => '🛠️', 'name' => 'Công việc', 'url' => '/HappyHome/pages/admin/quanlycongviec/index.php'),
        array('icon' => '📩', 'name' => 'Kiến nghị', 'url' => '/HappyHome/pages/admin/quanlykhachthue/kiennghi.php'),
        array('icon' => '🔒', 'name' => 'Đổi mật khẩu', 'url' => '/HappyHome/auth/changepass.php'),
    );
}

function hhKhachMenu(string $basePath = '/HappyHome/pages/khachthue/'): array
{
    $basePath = $basePath === '' ? '' : rtrim($basePath, '/') . '/';

    return array(
        array('icon' => '🏠', 'name' => 'Trang chủ', 'url' => $basePath . 'index.php'),
        array('icon' => '🔍', 'name' => 'Tìm kiếm phòng', 'url' => $basePath . 'phong.php'),
        array('icon' => '📄', 'name' => 'Hợp đồng của tôi', 'url' => $basePath . 'hopdong.php'),
        array('icon' => '🧾', 'name' => 'Hóa đơn và thanh toán', 'url' => $basePath . 'hoadon.php'),
        array('icon' => '📩', 'name' => 'Kiến nghị / Báo sự cố', 'url' => $basePath . 'kiennghi.php'),
        array('icon' => '⭐', 'name' => 'Đánh giá phòng, dịch vụ', 'url' => $basePath . 'danhgia.php'),
        array('icon' => '👤', 'name' => 'Thông tin cá nhân', 'url' => $basePath . 'thongtin.php'),
        array('icon' => '🔒', 'name' => 'Đổi mật khẩu', 'url' => '/HappyHome/auth/changepass.php'),
    );
}
