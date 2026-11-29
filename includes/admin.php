<?php
// Khung dùng chung cho các trang của Quản lý (hợp đồng, hóa đơn, công việc, kiến nghị).
// Chỉ Quản lý / Admin được truy cập.

require_once __DIR__ . '/auth.php';
$currentUser = hhRequireRole(array('QuanLy', 'Admin'));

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
$tenDangNhap = $currentUser['username'];
$vaiTro = $currentUser['role'];
