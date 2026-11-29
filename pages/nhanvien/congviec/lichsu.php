<?php
require_once __DIR__ . "/../../../includes/nhanvien.php";

$maNhanVien = (int) $nhanVien["MaNhanVien"];
$search = isset($_GET["q"]) && is_string($_GET["q"]) ? trim($_GET["q"]) : "";
$like = "%" . $search . "%";
$stmt = $conn->prepare(
    "SELECT cv.*, p.TenPhong
     FROM congviec cv
     LEFT JOIN phong p ON p.MaPhong = cv.MaPhong
     WHERE cv.MaNhanVien = ?
       AND cv.TrangThai = 'HoanThanh'
       AND (? = '' OR cv.TenCongViec LIKE ? OR cv.KetQua LIKE ? OR p.TenPhong LIKE ?)
     ORDER BY cv.NgayHoanThanh DESC"
);
$stmt->bind_param("issss", $maNhanVien, $search, $like, $like, $like);
$stmt->execute();
$history = $stmt->get_result();

hienThiKhungNhanVien("Lịch sử công việc", "history");
?>
<div class="panel">
    <form class="toolbar" method="get">
        <input type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, "UTF-8"); ?>" placeholder="Tìm công việc, phòng hoặc kết quả">
        <button class="btn" type="submit">Tìm kiếm</button>
        <?php if ($search !== ""): ?><a class="btn btn-secondary" href="lichsu.php">Xóa tìm kiếm</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tên công việc</th><th>Phòng / khu vực</th><th>Ngày hoàn thành</th><th>Kết quả thực hiện</th><th>Ghi chú</th></tr></thead>
            <tbody>
            <?php if ($history->num_rows === 0): ?>
                <tr><td colspan="5">Không có công việc đã hoàn thành.</td></tr>
            <?php else:
                while ($task = $history->fetch_assoc()):
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($task["TenCongViec"]); ?></td>
                    <td><?php echo htmlspecialchars($task["TenPhong"] ?: "Khu vực chung"); ?></td>
                    <td><?php echo $task["NgayHoanThanh"] ? date("d/m/Y H:i", strtotime($task["NgayHoanThanh"])) : "-"; ?></td>
                    <td><?php echo nl2br(htmlspecialchars($task["KetQua"] ?: "-")); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($task["GhiChu"] ?: "-")); ?></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$stmt->close();
hienThiDongKhungNhanVien();