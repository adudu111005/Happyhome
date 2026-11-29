<?php
require_once __DIR__ . '/includes/auth.php';
$currentUser = hhRequireAuth();
$vaiTro = $currentUser['role'];

switch ($vaiTro) {
    case 'QuanLy':
    case 'Admin':
        header("Location: /HappyHome/pages/admin/index.php");
        exit();

    case 'NhanVien':
        header("Location: /HappyHome/pages/nhanvien/index.php");
        exit();

    case 'KhachThue':
        header("Location: /HappyHome/pages/khachthue/index.php");
        exit();

    default:
        session_unset();
        session_destroy();
        header("Location: /HappyHome/welcome.php");
        exit();
}