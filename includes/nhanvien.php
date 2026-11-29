<?php
require_once __DIR__ . "/auth.php";
$currentUser = hhRequireRole(array("NhanVien"));
require_once dirname(__DIR__) . "/config/database.php";
require_once __DIR__ . "/common.php";
$maTaiKhoan = $currentUser["id"];
$sql = "SELECT nv.*, nv.ChucVu AS LoaiNhanVien, tk.TenDangNhap
        FROM nhanvien nv
        JOIN taikhoan tk ON tk.MaNhanVien = nv.MaNhanVien
        WHERE tk.MaTaiKhoan = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $maTaiKhoan);
$stmt->execute();
$nhanVien = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$nhanVien) {
    session_destroy();
    header("Location: /HappyHome/welcome.php");
    exit();
}

require_once __DIR__ . "/schema.php";
hhEnsureSchema($conn);
require_once __DIR__ . "/header.php";
require_once __DIR__ . "/footer.php";

$baseUrl = "/HappyHome";
$currentPage = basename($_SERVER["PHP_SELF"]);

function tenTrangThai($trangThai)
{
    return [
        "ChoXuLy" => "Chờ xử lý",
        "DangXuLy" => "Đang thực hiện",
        "HoanThanh" => "Đã hoàn thành",
        "DaHuy" => "Đã hủy",
    ][$trangThai] ?? $trangThai;
}

function lopTrangThai($trangThai)
{
    return [
        "ChoXuLy" => "pending",
        "DangXuLy" => "progress",
        "HoanThanh" => "completed",
        "DaHuy" => "cancelled",
    ][$trangThai] ?? "pending";
}
