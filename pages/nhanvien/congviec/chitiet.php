<?php
require_once __DIR__ . "/../../../includes/nhanvien.php";

$maNhanVien = (int) $nhanVien["MaNhanVien"];
$maCongViec = (int) ($_GET["id"] ?? 0);
$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $trangThai = $_POST["trang_thai"] ?? "";
    $ghiChu = trim($_POST["ghi_chu"] ?? "");
    $ketQua = trim($_POST["ket_qua"] ?? "");
    $allowed = ["ChoXuLy", "DangXuLy", "HoanThanh"];

    $stmt = $conn->prepare("SELECT TrangThai, DaXacNhan FROM congviec WHERE MaCongViec = ? AND MaNhanVien = ?");
    $stmt->bind_param("ii", $maCongViec, $maNhanVien);
    $stmt->execute();
    $hienTai = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$hienTai) {
        $error = "Công việc không thuộc quyền phụ trách của bạn.";
    } elseif ($hienTai["TrangThai"] === "DaHuy" || ($hienTai["TrangThai"] === "HoanThanh" && (int) $hienTai["DaXacNhan"] === 1)) {
        $error = "Công việc đã được quản lý xác nhận hoặc đã hủy nên không thể cập nhật.";
    } elseif (!in_array($trangThai, $allowed, true)) {
        $error = "Trạng thái không hợp lệ.";
    } elseif ($trangThai === "HoanThanh" && $ketQua === "") {
        $error = "Vui lòng nhập kết quả thực hiện trước khi hoàn thành.";
    } else {
        $ngayHoanThanh = $trangThai === "HoanThanh" ? date("Y-m-d H:i:s") : null;
        $stmt = $conn->prepare("UPDATE congviec SET TrangThai = ?, GhiChu = ?, KetQua = ?, NgayHoanThanh = ? WHERE MaCongViec = ? AND MaNhanVien = ?");
        $stmt->bind_param("ssssii", $trangThai, $ghiChu, $ketQua, $ngayHoanThanh, $maCongViec, $maNhanVien);
        if ($stmt->execute()) {
            $message = "Cập nhật công việc thành công.";
        } else {
            $error = "Không thể cập nhật công việc.";
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT cv.*, p.TenPhong FROM congviec cv LEFT JOIN phong p ON p.MaPhong = cv.MaPhong WHERE cv.MaCongViec = ? AND cv.MaNhanVien = ? LIMIT 1");
$stmt->bind_param("ii", $maCongViec, $maNhanVien);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$task) {
    hienThiKhungNhanVien("Chi tiết công việc", "tasks");
    echo '<div class="notice error">Không tìm thấy công việc hoặc công việc không thuộc tài khoản của bạn.</div>';
    hienThiDongKhungNhanVien();
    exit();
}

hienThiKhungNhanVien("Chi tiết công việc", "tasks");
?>
<?php if ($message): ?><div class="notice success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="detail-grid">
    <div class="panel">
        <div class="panel-header">
            <h3>#CV<?php echo (int) $task["MaCongViec"]; ?> - <?php echo htmlspecialchars($task["TenCongViec"]); ?></h3>
            <span class="status <?php echo lopTrangThai($task["TrangThai"]); ?>"><?php echo tenTrangThai($task["TrangThai"]); ?></span>
        </div>
        <div class="detail-list">
            <div class="detail-item"><span>Mô tả chi tiết</span><strong><?php echo nl2br(htmlspecialchars($task["MoTa"] ?: "Không có mô tả")); ?></strong></div>
            <div class="detail-item"><span>Phòng / khu vực</span><strong><?php echo htmlspecialchars($task["TenPhong"] ?: "Khu vực chung"); ?></strong></div>
            <div class="detail-item"><span>Ngày giao</span><strong><?php echo date("d/m/Y H:i", strtotime($task["NgayGiao"])); ?></strong></div>
            <div class="detail-item"><span>Hạn hoàn thành</span><strong><?php echo $task["HanHoanThanh"] ? date("d/m/Y H:i", strtotime($task["HanHoanThanh"])) : "Chưa đặt"; ?></strong></div>
            <div class="detail-item"><span>Mức độ ưu tiên</span><strong><?php echo htmlspecialchars($task["MucDoUuTien"] ?: "Bình thường"); ?></strong></div>
            <div class="detail-item"><span>Bộ phận</span><strong><?php echo $nhanVien["LoaiNhanVien"] === "KyThuat" ? "Nhân viên kỹ thuật" : "Nhân viên vệ sinh"; ?></strong></div>
        </div>

    </div>

    <div class="panel">
        <h3>Cập nhật công việc</h3>
        <?php if (!empty($task["NhanXetQuanLy"])): ?>
            <div class="notice <?php echo $task["TrangThai"] === "DangXuLy" ? "error" : "success"; ?>" style="margin-top:12px"><strong>Nhận xét của quản lý:</strong><br><?php echo nl2br(htmlspecialchars($task["NhanXetQuanLy"])); ?></div>
        <?php endif; ?>
        <?php if ($task["TrangThai"] === "DaHuy" || ((int) $task["DaXacNhan"] === 1)): ?>
            <p style="margin-top:12px;color:#64748b">Công việc đã được quản lý <?php echo $task["TrangThai"] === "DaHuy" ? "hủy" : "xác nhận hoàn thành"; ?>, không thể chỉnh sửa.</p>
        <?php else: ?>
        <?php if ($task["TrangThai"] === "HoanThanh"): ?><p style="margin-top:12px;color:#a35f00">Đã báo hoàn thành - đang chờ quản lý xác nhận.</p><?php endif; ?>
        <form method="post" style="margin-top:16px">
            <div class="form-group">
                <label for="trang_thai">Trạng thái</label>
                <select class="form-control" id="trang_thai" name="trang_thai">
                    <option value="ChoXuLy" <?php echo $task["TrangThai"] === "ChoXuLy" ? "selected" : ""; ?>>Chờ xử lý</option>
                    <option value="DangXuLy" <?php echo $task["TrangThai"] === "DangXuLy" ? "selected" : ""; ?>>Đang thực hiện</option>
                    <option value="HoanThanh" <?php echo $task["TrangThai"] === "HoanThanh" ? "selected" : ""; ?>>Xác nhận hoàn thành</option>
                </select>
            </div>
            <div class="form-group">
                <label for="ghi_chu">Ghi chú quá trình</label>
                <textarea class="form-control" id="ghi_chu" name="ghi_chu" rows="4"><?php echo htmlspecialchars($task["GhiChu"] ?? ""); ?></textarea>
            </div>
            <div class="form-group">
                <label for="ket_qua">Kết quả thực hiện</label>
                <textarea class="form-control" id="ket_qua" name="ket_qua" rows="4"><?php echo htmlspecialchars($task["KetQua"] ?? ""); ?></textarea>
            </div>
            <button class="btn" type="submit">Lưu cập nhật</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php hienThiDongKhungNhanVien(); ?>