<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlycongviec/lichsu.php';
$q = hhGet('q');
$from = hhGet('tu_ngay');
$to = hhGet('den_ngay');
$nvLoc = hhInt(hhGet('nv'));
if ($from !== '' && !hhValidDate($from)) { $from = ''; }
if ($to !== '' && !hhValidDate($to)) { $to = ''; }
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$like = '%' . $q . '%';

// Lịch sử = công việc đã được quản lý xác nhận hoặc đã hủy
$where = "WHERE ((cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 1) OR cv.TrangThai = 'DaHuy')
    AND (? = '' OR cv.TenCongViec LIKE ? OR cv.KetQua LIKE ? OR p.TenPhong LIKE ?)
    AND (? = 0 OR cv.MaNhanVien = ?)
    AND (? = '' OR DATE(COALESCE(cv.NgayXacNhan, cv.NgayHoanThanh, cv.NgayGiao)) >= ?)
    AND (? = '' OR DATE(COALESCE(cv.NgayXacNhan, cv.NgayHoanThanh, cv.NgayGiao)) <= ?)";
$from_sql = "FROM congviec cv JOIN nhanvien nv ON nv.MaNhanVien = cv.MaNhanVien LEFT JOIN phong p ON p.MaPhong = cv.MaPhong";

$stmt = $conn->prepare("SELECT COUNT(*) AS n $from_sql $where");
$stmt->bind_param('ssssiissss', $q, $like, $like, $like, $nvLoc, $nvLoc, $from, $from, $to, $to);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$stmt = $conn->prepare("SELECT cv.*, nv.HoTen AS TenNV, p.TenPhong $from_sql $where ORDER BY COALESCE(cv.NgayXacNhan, cv.NgayHoanThanh, cv.NgayGiao) DESC LIMIT ? OFFSET ?");
$stmt->bind_param('ssssiissssii', $q, $like, $like, $like, $nvLoc, $nvLoc, $from, $from, $to, $to, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$staff = hhNhanVienHoatDong($conn);

hhAdminHeader('Công việc', 'Lịch sử công việc đã xác nhận hoặc đã hủy', 'Công việc');
?>
<div class="hh-heading"><div><h1>Lịch sử công việc</h1><p>Các công việc đã được xác nhận hoàn thành hoặc đã hủy.</p></div>
    <a class="hh-btn secondary" href="index.php">← Danh sách công việc</a></div>
<div class="hh-toolbar"><h2><?php echo $total; ?> công việc</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm công việc, phòng, kết quả">
        <select name="nv"><option value="0">Tất cả nhân viên</option>
            <?php foreach ($staff as $n): ?><option value="<?php echo (int) $n['MaNhanVien']; ?>" <?php echo $nvLoc === (int) $n['MaNhanVien'] ? 'selected' : ''; ?>><?php echo hhE($n['HoTen']); ?></option><?php endforeach; ?></select>
        <input type="date" name="tu_ngay" value="<?php echo hhE($from); ?>" aria-label="Từ ngày"><input type="date" name="den_ngay" value="<?php echo hhE($to); ?>" aria-label="Đến ngày">
        <button type="submit">Lọc</button>
        <?php if ($q !== '' || $from !== '' || $to !== '' || $nvLoc): ?><a class="hh-reset" href="<?php echo $self; ?>">Đặt lại</a><?php endif; ?>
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
<?php echo hhPagination($page, $totalPages, array('q' => $q, 'nv' => $nvLoc, 'tu_ngay' => $from, 'den_ngay' => $to));
hhAdminFooter();
