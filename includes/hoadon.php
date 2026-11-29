<?php
// Các phép tính và cập nhật trạng thái hóa đơn dựa trên thanh toán.

function hhDaThu(mysqli $conn, int $maHoaDon): float
{
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(SoTien), 0) AS s
         FROM thanhtoan
         WHERE MaHoaDon = ? AND TrangThai = 'DaXacNhan'"
    );
    $stmt->bind_param('i', $maHoaDon);
    $stmt->execute();
    $soTien = (float) $stmt->get_result()->fetch_assoc()['s'];
    $stmt->close();
    return $soTien;
}

function hhCapNhatTrangThaiHoaDon(mysqli $conn, int $maHoaDon): string
{
    $stmt = $conn->prepare('SELECT TongTien FROM hoadon WHERE MaHoaDon = ?');
    $stmt->bind_param('i', $maHoaDon);
    $stmt->execute();
    $hoaDon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$hoaDon) {
        return 'ChuaThanhToan';
    }

    $daThu = hhDaThu($conn, $maHoaDon);
    $tongTien = (float) $hoaDon['TongTien'];
    $trangThai = $daThu <= 0
        ? 'ChuaThanhToan'
        : ($daThu + 0.001 >= $tongTien ? 'DaThanhToan' : 'ThanhToanMotPhan');

    $stmt = $conn->prepare('UPDATE hoadon SET TrangThai = ? WHERE MaHoaDon = ?');
    $stmt->bind_param('si', $trangThai, $maHoaDon);
    $stmt->execute();
    $stmt->close();

    return $trangThai;
}

function ghiThuChi(mysqli $conn, int $maThanhToan, int $maHoaDon, float $soTien, string $ngay): void
{
    $noiDung = 'Tiền thuê phòng';
    $ghiChu = 'Thu tiền hóa đơn HDON' . $maHoaDon;
    $ngayGiaoDich = substr($ngay, 0, 10);
    $stmt = $conn->prepare(
        "INSERT INTO thuchi (MaThanhToan, Loai, NoiDung, SoTien, NgayGiaoDich, GhiChu)
         VALUES (?, 'Thu', ?, ?, ?, ?)"
    );
    $stmt->bind_param('isdss', $maThanhToan, $noiDung, $soTien, $ngayGiaoDich, $ghiChu);
    $stmt->execute();
    $stmt->close();
}

function loadHoaDon(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        "SELECT h.*,
            STR_TO_DATE(CONCAT(h.Nam, '-', LPAD(h.Thang, 2, '0'), '-01'), '%Y-%m-%d') AS KyThang,
            h.NgayLap AS NgayTao, hd.MaPhong, hd.MaKhachThue, hd.GiaThue, kt.HoTen, p.TenPhong
         FROM hoadon h
         JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong
         JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue
         JOIN phong p ON p.MaPhong = hd.MaPhong
         WHERE h.MaHoaDon = ?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $hoaDon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $hoaDon ?: null;
}

function hhHoaDonCuaKhach(mysqli $conn, int $maHoaDon, int $maKhachThue): ?array
{
    $stmt = $conn->prepare(
        "SELECT h.*,
            STR_TO_DATE(CONCAT(h.Nam, '-', LPAD(h.Thang, 2, '0'), '-01'), '%Y-%m-%d') AS KyThang,
            h.NgayLap AS NgayTao, p.TenPhong
         FROM hoadon h
         JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong
         JOIN phong p ON p.MaPhong = hd.MaPhong
         WHERE h.MaHoaDon = ? AND hd.MaKhachThue = ?"
    );
    $stmt->bind_param('ii', $maHoaDon, $maKhachThue);
    $stmt->execute();
    $hoaDon = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $hoaDon ?: null;
}

function hhTongThanhToanCho(mysqli $conn, int $maHoaDon): float
{
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(SoTien), 0) AS s
         FROM thanhtoan
         WHERE MaHoaDon = ? AND TrangThai = 'ChoXacNhan'"
    );
    $stmt->bind_param('i', $maHoaDon);
    $stmt->execute();
    $soTien = (float) $stmt->get_result()->fetch_assoc()['s'];
    $stmt->close();

    return $soTien;
}
