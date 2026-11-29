<?php
require_once __DIR__ . "/../../includes/nhanvien.php";

$maNhanVien = (int) $nhanVien["MaNhanVien"];

$stmt = $conn->prepare(
    "SELECT cv.*, p.TenPhong FROM congviec cv
     LEFT JOIN phong p ON p.MaPhong = cv.MaPhong
     WHERE cv.MaNhanVien = ? AND cv.TrangThai IN ('ChoXuLy','DangXuLy')
     ORDER BY cv.HanHoanThanh ASC"
);
$stmt->bind_param("i", $maNhanVien);
$stmt->execute();
$tasks = $stmt->get_result();

hienThiKhungNhanVien("Tổng quan", "dashboard");
?>
<section class="welcome-banner">
    <div>
        <h1>Xin chào, <?php echo htmlspecialchars($nhanVien["HoTen"]); ?>!</h1>
        <p>Dưới đây là các công việc được giao cần xử lý.</p>
    </div>
    <span>🛠️</span>
</section>

<section class="section hh-card">
    <div class="panel-header">
        <h3>Công việc đang xử lý</h3>
    </div>
    <div class="table-wrap hh-table-wrap">
        <table class="hh-table">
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
</section>
<?php
$stmt->close();
hienThiDongKhungNhanVien();
