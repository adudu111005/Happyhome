<?php
// Hàm dùng chung cho việc tạo / phân công công việc (trang Công việc và trang Kiến nghị của Quản lý).

const HH_BOPHAN = array(
    'KyThuat' => 'Kỹ thuật',
    'VeSinh' => 'Vệ sinh',
);

// Danh sách nhân viên đang hoạt động
function hhNhanVienHoatDong(mysqli $conn): array
{
    $sql = "SELECT nv.MaNhanVien, nv.HoTen, nv.ChucVu AS LoaiNhanVien
        FROM nhanvien nv JOIN taikhoan tk ON tk.MaNhanVien = nv.MaNhanVien
        WHERE tk.TrangThai = 'HoatDong' AND nv.TrangThai = 'DangLam'
        ORDER BY nv.ChucVu, nv.HoTen";
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// Kiểm tra nhân viên được phân công: tồn tại, còn hoạt động, đúng bộ phận. Trả về chuỗi lỗi hoặc null.
function hhKiemTraPhanCong(mysqli $conn, int $maNhanVien, string $boPhan): ?string
{
    if (!isset(HH_BOPHAN[$boPhan])) {
        return 'Vui lòng chọn bộ phận (kỹ thuật hoặc vệ sinh).';
    }
    if ($maNhanVien < 1) {
        return 'Vui lòng chọn nhân viên phụ trách.';
    }
    $sql = "SELECT nv.ChucVu AS LoaiNhanVien, tk.TrangThai AS TrangThaiTaiKhoan,
                nv.TrangThai AS TrangThaiNhanVien
            FROM nhanvien nv
            JOIN taikhoan tk ON tk.MaNhanVien = nv.MaNhanVien
            WHERE nv.MaNhanVien = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $maNhanVien);
    $stmt->execute();
    $nv = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$nv) {
        return 'Không tìm thấy nhân viên được chọn.';
    }
    if (($nv['TrangThaiTaiKhoan'] !== null && $nv['TrangThaiTaiKhoan'] !== 'HoatDong')
        || ($nv['TrangThaiNhanVien'] !== null && $nv['TrangThaiNhanVien'] !== 'DangLam')) {
        return 'Nhân viên này đã ngừng hoạt động nên không thể phân công.';
    }
    if ($nv['LoaiNhanVien'] !== $boPhan) {
        return 'Nhân viên không thuộc bộ phận ' . mb_strtolower(HH_BOPHAN[$boPhan], 'UTF-8') . ' của công việc này.';
    }
    return null;
}

// Tạo công việc mới, trả về mã công việc
function hhTaoCongViec(
    mysqli $conn,
    int $maNhanVien,
    ?int $maPhong,
    string $ten,
    string $moTa,
    ?string $han,
    string $uuTien,
    ?int $maKienNghi = null
): int {
    $stmt = $conn->prepare(
        "INSERT INTO congviec (
            MaNhanVien, MaPhong, TenCongViec, MoTa, NgayGiao, HanHoanThanh,
            TrangThai, MucDoUuTien, MaKienNghi
        ) VALUES (?, ?, ?, ?, NOW(), ?, 'ChoXuLy', ?, ?)"
    );
    $stmt->bind_param('iissssi', $maNhanVien, $maPhong, $ten, $moTa, $han, $uuTien, $maKienNghi);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    return $id;
}

// "2026-12-01T10:30" (input datetime-local) -> "2026-12-01 10:30:00"; trả về null nếu rỗng, false nếu sai
function hhParseDatetimeLocal(string $v)
{
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $v);
    return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:s') : false;
}
