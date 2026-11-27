<?php
// Tự động bổ sung các cột / bảng còn thiếu để các chức năng mới chạy được
// trên CSDL happyhome hiện có (không làm mất dữ liệu cũ).
// Có thể chạy tay bằng file update_schema.sql nếu muốn.

if (!function_exists('hhEnsureColumn')) {
    function hhEnsureColumn(mysqli $conn, string $table, string $column, string $definition): void
    {
        $t = $conn->real_escape_string($table);
        $c = $conn->real_escape_string($column);
        $res = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
        if ($res && $res->num_rows === 0) {
            $conn->query("ALTER TABLE `$t` ADD COLUMN `$column` $definition");
        }
    }

    function hhEnsureSchema(mysqli $conn): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        // Công việc: ghi chú / kết quả (nhân viên) + xác nhận của quản lý
        hhEnsureColumn($conn, 'congviec', 'GhiChu', 'TEXT NULL');
        hhEnsureColumn($conn, 'congviec', 'KetQua', 'TEXT NULL');
        hhEnsureColumn($conn, 'congviec', 'MucDoUuTien', 'VARCHAR(20) NULL');
        hhEnsureColumn($conn, 'congviec', 'DaXacNhan', 'TINYINT(1) NOT NULL DEFAULT 0');
        hhEnsureColumn($conn, 'congviec', 'NgayXacNhan', 'DATETIME NULL');
        hhEnsureColumn($conn, 'congviec', 'NhanXetQuanLy', 'TEXT NULL');
        hhEnsureColumn($conn, 'congviec', 'MaKienNghi', 'INT NULL');

        // Kiến nghị / báo sự cố
        hhEnsureColumn($conn, 'kiennghi', 'Loai', "VARCHAR(20) NOT NULL DEFAULT 'KienNghi'");
        hhEnsureColumn($conn, 'kiennghi', 'MaPhong', 'INT NULL');
        hhEnsureColumn($conn, 'kiennghi', 'HinhAnh', 'VARCHAR(255) NULL');
        hhEnsureColumn($conn, 'kiennghi', 'MaNhanVien', 'INT NULL');
        hhEnsureColumn($conn, 'kiennghi', 'MaCongViec', 'INT NULL');
        hhEnsureColumn($conn, 'kiennghi', 'NgayTiepNhan', 'DATETIME NULL');

        // Đánh giá phòng / dịch vụ
        hhEnsureColumn($conn, 'danhgia', 'MaPhong', 'INT NULL');
        hhEnsureColumn($conn, 'danhgia', 'LoaiDanhGia', "VARCHAR(20) NOT NULL DEFAULT 'DichVu'");

        // Thanh toán: yêu cầu của khách thuê cần quản lý xác nhận
        hhEnsureColumn($conn, 'thanhtoan', 'TrangThai', "VARCHAR(20) NOT NULL DEFAULT 'DaXacNhan'");
        hhEnsureColumn($conn, 'thanhtoan', 'MaNguoiXacNhan', 'INT NULL');
        hhEnsureColumn($conn, 'thanhtoan', 'NgayXacNhan', 'DATETIME NULL');
        hhEnsureColumn($conn, 'thanhtoan', 'LyDoTuChoi', 'VARCHAR(255) NULL');
        hhEnsureColumn($conn, 'thanhtoan', 'NguoiGui', "VARCHAR(20) NOT NULL DEFAULT 'QuanLy'");
    }
}
