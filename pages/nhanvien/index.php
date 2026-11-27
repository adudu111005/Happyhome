<?php
require_once __DIR__ . "/../../includes/nhanvien.php";

$maNhanVien = (int) $nhanVien["MaNhanVien"];

$stmt = $conn->prepare(
    "SELECT
        SUM(TrangThai = 'ChoXuLy') AS Cho,
        SUM(TrangThai = 'DangXuLy') AS Dang,
        SUM(TrangThai = 'HoanThanh') AS Xong,
        SUM(TrangThai IN ('ChoXuLy','DangXuLy') AND HanHoanThanh IS NOT NULL AND HanHoanThanh < NOW()) AS QuaHan
     FROM congviec WHERE MaNhanVien = ?"
);
$stmt->bind_param("i", $maNhanVien);
$stmt->execute();
$stat = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare(
    "SELECT cv.*, p.TenPhong FROM congviec cv
     LEFT JOIN phong p ON p.MaPhong = cv.MaPhong
     WHERE cv.MaNhanVien = ? AND cv.TrangThai IN ('ChoXuLy','DangXuLy')
     ORDER BY (cv.HanHoanThanh IS NULL), cv.HanHoanThanh ASC LIMIT 5"
);
$stmt->bind_param("i", $maNhanVien);
$stmt->execute();
$tasks = $stmt->get_result();

hienThiKhungNhanVien("Tổng quan", "dashboard");
?>
<div class="welcome-panel">
    <div>
        <h2>Xin chào, <?php echo htmlspecialchars($nhanVien["HoTen"]); ?>!</h2>
        <p>Bạn có <?php echo (int) $stat["Cho"] + (int) $stat["Dang"]; ?> công việc đang cần xử lý.</p>
    </div>
    <div class="emoji">🛠️</div>
</div>

<div class="stats-grid">
    <div class="stat-card"><span>Chờ xử lý</span><strong><?php echo (int) $stat["Cho"]; ?></strong></div>
    <div class="stat-card"><span>Đang thực hiện</span><strong><?php echo (int) $stat["Dang"]; ?></strong></div>
    <div class="stat-card"><span>Đã hoàn thành</span><strong><?php echo (int) $stat["Xong"]; ?></strong></div>
    <div class="stat-card"><span>Quá hạn</span><strong style="color:#dc2626"><?php echo (int) $stat["QuaHan"]; ?></strong></div>
</div>

<div class="panel">
    <div class="panel-header">
        <h3>Công việc cần làm</h3>
        <a class="btn btn-secondary" href="congviec/index.php">Xem tất cả</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Công việc</th><th>Phòng / khu vực</th><th>Hạn hoàn thành</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            <?php if ($tasks->num_rows === 0): ?>
                <tr><td colspan="5">Hiện không có công việc nào cần xử lý.</td></tr>
            <?php else: while ($t = $tasks->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($t["TenCongViec"]); ?></td>
                    <td><?php echo htmlspecialchars($t["TenPhong"] ?: "Khu vực chung"); ?></td>
                    <td><?php echo $t["HanHoanThanh"] ? date("d/m/Y H:i", strtotime($t["HanHoanThanh"])) : "-"; ?></td>
                    <td><span class="status <?php echo lopTrangThai($t["TrangThai"]); ?>"><?php echo tenTrangThai($t["TrangThai"]); ?></span></td>
                    <td><a class="btn btn-secondary" href="congviec/chitiet.php?id=<?php echo (int) $t["MaCongViec"]; ?>">Xem</a></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$stmt->close();
hienThiDongKhungNhanVien();
