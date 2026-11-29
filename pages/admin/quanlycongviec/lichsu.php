<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlycongviec/lichsu.php';
$q = hhGet('q');
$like = '%' . $q . '%';

// Lịch sử = công việc đã được quản lý xác nhận hoặc đã hủy
$stmt = $conn->prepare(
    "SELECT cv.*, nv.HoTen AS TenNV, p.TenPhong
     FROM congviec cv
     JOIN nhanvien nv ON nv.MaNhanVien = cv.MaNhanVien
     LEFT JOIN phong p ON p.MaPhong = cv.MaPhong
     WHERE ((cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 1) OR cv.TrangThai = 'DaHuy')
       AND (? = '' OR cv.TenCongViec LIKE ? OR cv.KetQua LIKE ? OR p.TenPhong LIKE ?)
     ORDER BY COALESCE(cv.NgayXacNhan, cv.NgayHoanThanh, cv.NgayGiao) DESC"
);
$stmt->bind_param('ssss', $q, $like, $like, $like);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

hhAdminHeader('Công việc', 'Lịch sử công việc đã xác nhận hoặc đã hủy', 'Công việc');
?>
<div class="hh-heading"><div><h1>Lịch sử công việc</h1><p>Các công việc đã được xác nhận hoàn thành hoặc đã hủy.</p></div>
    <a class="hh-btn secondary" href="index.php">← Danh sách công việc</a></div>
<div class="hh-toolbar"><h2>Tất cả công việc</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm công việc, phòng, kết quả">
        <button type="submit">Tìm kiếm</button>
        <?php if ($q !== ''): ?><a class="hh-reset" href="<?php echo $self; ?>">Xóa tìm kiếm</a><?php endif; ?>
    </form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Chưa có công việc nào trong lịch sử.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã</th><th>Công việc</th><th>Nhân viên</th><th>Hoàn thành</th><th>Kết quả</th><th>Nhận xét của quản lý</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><a href="chitiet.php?id=<?php echo (int) $r['MaCongViec']; ?>">CV<?php echo (int) $r['MaCongViec']; ?></a></td>
    <td><span class="hh-strong"><?php echo hhE($r['TenCongViec']); ?></span><span class="hh-sub"><?php echo hhE($r['TenPhong'] ?: 'Khu vực chung'); ?></span></td>
    <td><?php echo hhE($r['TenNV']); ?></td>
    <td><?php echo hhDate($r['NgayHoanThanh'], 'd/m/Y H:i'); ?></td>
    <td><?php echo nl2br(hhE($r['KetQua'] ?: '—')); ?></td>
    <td><?php echo nl2br(hhE($r['NhanXetQuanLy'] ?: '—')); ?></td>
    <td><?php echo $r['TrangThai'] === 'DaHuy' ? hhBadge('Đã hủy', 'gray') : hhBadge('Đã xác nhận', 'green'); ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php hhAdminFooter(); ?>
