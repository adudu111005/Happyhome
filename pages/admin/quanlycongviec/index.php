<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlycongviec/index.php';
$detail = '/HappyHome/pages/admin/quanlycongviec/chitiet.php';
$tab = hhGet('tab', 'all');
if (!in_array($tab, array('all', 'verify'), true)) { $tab = 'all'; }
$q = hhGet('q');
$st = hhGet('status', 'all');
if ($st !== 'all' && !isset(HH_CV_LABEL[$st])) { $st = 'all'; }
$nvLoc = hhInt(hhGet('nv'));
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$like = '%' . $q . '%';
$verifyOnly = $tab === 'verify' ? 1 : 0;

$where = "WHERE (? = '' OR cv.TenCongViec LIKE ? OR p.TenPhong LIKE ?)
          AND (? = 'all' OR cv.TrangThai = ?)
          AND (? = 0 OR cv.MaNhanVien = ?)
          AND (? = 0 OR (cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 0))";
$from = "FROM congviec cv JOIN nhanvien nv ON nv.MaNhanVien = cv.MaNhanVien LEFT JOIN phong p ON p.MaPhong = cv.MaPhong";

$stmt = $conn->prepare("SELECT COUNT(*) AS n $from $where");
$stmt->bind_param('sssssiii', $q, $like, $like, $st, $st, $nvLoc, $nvLoc, $verifyOnly);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$stmt = $conn->prepare("SELECT cv.*, nv.HoTen AS TenNV, nv.LoaiNhanVien, p.TenPhong $from $where
    ORDER BY (cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 0) DESC, cv.NgayGiao DESC, cv.MaCongViec DESC LIMIT ? OFFSET ?");
$stmt->bind_param('sssssiiiii', $q, $like, $like, $st, $st, $nvLoc, $nvLoc, $verifyOnly, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$s = $conn->query("SELECT COUNT(*) AS Tong, SUM(TrangThai='ChoXuLy') AS Cho, SUM(TrangThai='DangXuLy') AS Dang,
    SUM(TrangThai='HoanThanh' AND DaXacNhan=0) AS ChoXN, SUM(TrangThai='HoanThanh' AND DaXacNhan=1) AS Xong,
    SUM(TrangThai IN ('ChoXuLy','DangXuLy') AND HanHoanThanh IS NOT NULL AND HanHoanThanh < NOW()) AS QuaHan FROM congviec")->fetch_assoc();
$staff = hhNhanVienHoatDong($conn);

hhAdminHeader('Công việc', 'Giao việc, theo dõi và xác nhận kết quả của nhân viên', 'Công việc');
?>
<div class="hh-heading"><div><h1>Quản lý công việc</h1><p>Tạo công việc, phân công cho nhân viên kỹ thuật / vệ sinh và kiểm tra kết quả.</p></div>
    <div style="display:flex;gap:10px"><a class="hh-btn secondary" href="lichsu.php">Lịch sử công việc</a><a class="hh-btn" href="chitiet.php?action=create">＋ Tạo công việc</a></div></div>
<div class="hh-stats">
    <div class="hh-stat"><div class="hh-stat-label">Tổng công việc</div><div class="hh-stat-value"><?php echo (int) $s['Tong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Chờ xử lý</div><div class="hh-stat-value"><?php echo (int) $s['Cho']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đang thực hiện</div><div class="hh-stat-value"><?php echo (int) $s['Dang']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Chờ xác nhận kết quả</div><div class="hh-stat-value"><?php echo (int) $s['ChoXN']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Quá hạn</div><div class="hh-stat-value red"><?php echo (int) $s['QuaHan']; ?></div></div>
</div>
<div class="hh-tabs">
    <a class="<?php echo $tab === 'all' ? 'active' : ''; ?>" href="<?php echo $self; ?>">Tất cả công việc</a>
    <a class="<?php echo $tab === 'verify' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=verify">Chờ xác nhận kết quả<?php if ((int) $s['ChoXN']): ?><span class="count"><?php echo (int) $s['ChoXN']; ?></span><?php endif; ?></a>
</div>
<div class="hh-toolbar"><h2><?php echo $tab === 'verify' ? 'Công việc nhân viên đã báo hoàn thành' : 'Tất cả công việc'; ?></h2>
    <form class="hh-filters" method="get"><input type="hidden" name="tab" value="<?php echo hhE($tab); ?>">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm tên công việc, phòng">
        <select name="nv"><option value="0">Tất cả nhân viên</option>
            <?php foreach ($staff as $n): ?><option value="<?php echo (int) $n['MaNhanVien']; ?>" <?php echo $nvLoc === (int) $n['MaNhanVien'] ? 'selected' : ''; ?>><?php echo hhE($n['HoTen'] . ' (' . HH_BOPHAN[$n['LoaiNhanVien']] . ')'); ?></option><?php endforeach; ?></select>
        <?php if ($tab === 'all'): ?><select name="status"><option value="all">Tất cả trạng thái</option>
            <?php foreach (HH_CV_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select><?php endif; ?>
        <button type="submit">Lọc</button>
        <?php if ($q !== '' || $st !== 'all' || $nvLoc): ?><a class="hh-reset" href="<?php echo $self . ($tab === 'verify' ? '?tab=verify' : ''); ?>">Đặt lại</a><?php endif; ?>
    </form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Không có công việc phù hợp.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã</th><th>Công việc</th><th>Phòng</th><th>Nhân viên</th><th>Hạn</th><th>Ưu tiên</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r):
    $quaHan = in_array($r['TrangThai'], array('ChoXuLy', 'DangXuLy'), true) && $r['HanHoanThanh'] && $r['HanHoanThanh'] < date('Y-m-d H:i:s');
    $choXN = $r['TrangThai'] === 'HoanThanh' && (int) $r['DaXacNhan'] === 0; ?>
<tr><td>CV<?php echo (int) $r['MaCongViec']; ?></td>
    <td><span class="hh-strong"><?php echo hhE($r['TenCongViec']); ?></span><span class="hh-sub">Giao ngày <?php echo hhDate($r['NgayGiao']); ?></span></td>
    <td><?php echo hhE($r['TenPhong'] ?: 'Khu vực chung'); ?></td>
    <td><?php echo hhE($r['TenNV']); ?><span class="hh-sub"><?php echo HH_BOPHAN[$r['LoaiNhanVien']] ?? ''; ?></span></td>
    <td><?php echo hhDate($r['HanHoanThanh'], 'd/m/Y H:i'); ?><?php if ($quaHan): ?> <?php echo hhBadge('Quá hạn', 'red'); ?><?php endif; ?></td>
    <td><?php echo hhE($r['MucDoUuTien'] ?: 'Bình thường'); ?></td>
    <td><?php echo hhBadge(HH_CV_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_CV_CLASS[$r['TrangThai']] ?? 'gray'); ?>
        <?php if ($choXN): ?><span class="hh-sub" style="color:#a35f00">Chờ bạn xác nhận</span><?php elseif ($r['TrangThai'] === 'HoanThanh'): ?><span class="hh-sub" style="color:#21834a">Đã xác nhận</span><?php endif; ?></td>
    <td><div class="hh-actions"><a href="chitiet.php?id=<?php echo (int) $r['MaCongViec']; ?>"><?php echo $choXN ? 'Kiểm tra' : 'Xem'; ?></a></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php echo hhPagination($page, $totalPages, array('tab' => $tab, 'q' => $q, 'status' => $st, 'nv' => $nvLoc));
hhAdminFooter();
