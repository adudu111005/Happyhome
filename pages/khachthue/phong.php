<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/phong.php';
$loaiLabel = array('PhongTro' => 'Phòng trọ', 'SleepBox' => 'Sleep box');
$sortLabel = array('moi' => 'Mới nhất', 'gia_asc' => 'Giá thấp → cao', 'gia_desc' => 'Giá cao → thấp', 'dt_desc' => 'Diện tích lớn nhất');

// ---------- Bộ lọc ----------
$q = hhGet('q');
$loai = hhGet('loai', 'all');
if ($loai !== 'all' && !isset($loaiLabel[$loai])) { $loai = 'all'; }
$giaMin = hhGet('gia_min') === '' ? '' : (string) max(0, (int) hhGet('gia_min'));
$giaMax = hhGet('gia_max') === '' ? '' : (string) max(0, (int) hhGet('gia_max'));
$dtMin = hhGet('dt_min') === '' ? '' : (string) max(0, (float) hhGet('dt_min'));
$dtMax = hhGet('dt_max') === '' ? '' : (string) max(0, (float) hhGet('dt_max'));
$sort = hhGet('sort', 'moi');
if (!isset($sortLabel[$sort])) { $sort = 'moi'; }
$errors = array();
if ($giaMin !== '' && $giaMax !== '' && (int) $giaMin > (int) $giaMax) { $errors[] = 'Giá tối thiểu không được lớn hơn giá tối đa.'; }
if ($dtMin !== '' && $dtMax !== '' && (float) $dtMin > (float) $dtMax) { $errors[] = 'Diện tích tối thiểu không được lớn hơn diện tích tối đa.'; }

$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 9;
$rooms = array();
$total = 0;
$totalPages = 1;

if (!$errors) {
    $conds = array("p.TrangThai = 'Trong'");
    $types = '';
    $params = array();
    if ($q !== '') { $conds[] = '(p.TenPhong LIKE ? OR COALESCE(p.MoTa, \'\') LIKE ?)'; $types .= 'ss'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%'; }
    if ($loai !== 'all') { $conds[] = 'p.LoaiPhong = ?'; $types .= 's'; $params[] = $loai; }
    if ($giaMin !== '') { $conds[] = 'p.GiaThue >= ?'; $types .= 'd'; $params[] = (float) $giaMin; }
    if ($giaMax !== '') { $conds[] = 'p.GiaThue <= ?'; $types .= 'd'; $params[] = (float) $giaMax; }
    if ($dtMin !== '') { $conds[] = 'p.DienTich >= ?'; $types .= 'd'; $params[] = (float) $dtMin; }
    if ($dtMax !== '') { $conds[] = 'p.DienTich <= ?'; $types .= 'd'; $params[] = (float) $dtMax; }
    $where = 'WHERE ' . implode(' AND ', $conds);
    $order = array('moi' => 'p.MaPhong DESC', 'gia_asc' => 'p.GiaThue ASC', 'gia_desc' => 'p.GiaThue DESC', 'dt_desc' => 'p.DienTich DESC')[$sort];

    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM phong p $where");
    if ($types !== '') { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $total = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    $totalPages = max(1, (int) ceil($total / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;

    $stmt = $conn->prepare("SELECT p.*, (SELECT AVG(d.SoSao) FROM danhgia d WHERE d.MaPhong = p.MaPhong) AS TB,
            (SELECT COUNT(*) FROM danhgia d WHERE d.MaPhong = p.MaPhong) AS SoLuot
        FROM phong p $where ORDER BY $order LIMIT ? OFFSET ?");
    $stmt->bind_param($types . 'ii', ...array_merge($params, array($pageSize, $offset)));
    $stmt->execute();
    $rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$hasFilter = $q !== '' || $loai !== 'all' || $giaMin !== '' || $giaMax !== '' || $dtMin !== '' || $dtMax !== '';
$query = array('q' => $q, 'loai' => $loai, 'gia_min' => $giaMin, 'gia_max' => $giaMax, 'dt_min' => $dtMin, 'dt_max' => $dtMax, 'sort' => $sort);

hhKhachHeader('Tìm kiếm phòng', 'Tìm phòng trọ, sleep box còn trống theo nhu cầu của bạn', $self);
?>
<div class="hh-card">
    <form method="get" class="hh-form" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
        <div class="hh-field"><label>Từ khóa</label><input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tên phòng, mô tả"></div>
        <div class="hh-field"><label>Loại phòng</label><select name="loai"><option value="all">Tất cả</option>
            <?php foreach ($loaiLabel as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $loai === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
        <div class="hh-field"><label>Giá từ (đ/tháng)</label><input type="number" min="0" step="50000" name="gia_min" value="<?php echo hhE($giaMin); ?>" placeholder="VD: 1000000"></div>
        <div class="hh-field"><label>Giá đến (đ/tháng)</label><input type="number" min="0" step="50000" name="gia_max" value="<?php echo hhE($giaMax); ?>" placeholder="VD: 3000000"></div>
        <div class="hh-field"><label>Diện tích từ (m²)</label><input type="number" min="0" step="0.5" name="dt_min" value="<?php echo hhE($dtMin); ?>"></div>
        <div class="hh-field"><label>Diện tích đến (m²)</label><input type="number" min="0" step="0.5" name="dt_max" value="<?php echo hhE($dtMax); ?>"></div>
        <div class="hh-field"><label>Sắp xếp</label><select name="sort"><?php foreach ($sortLabel as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $sort === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
        <div class="hh-field" style="justify-content:flex-end;flex-direction:row;gap:8px;align-items:flex-end">
            <button class="hh-btn" type="submit">🔍 Tìm phòng</button><?php if ($hasFilter): ?><a class="hh-btn secondary" href="<?php echo $self; ?>">Đặt lại</a><?php endif; ?></div>
    </form>
</div>
<?php hhErrors($errors); ?>
<?php if (!$errors): ?>
<p class="hh-help" style="margin:0 0 12px"><?php echo $total; ?> phòng còn trống phù hợp</p>
<?php if (!$rooms): ?>
    <div class="hh-card"><div class="hh-empty"><?php echo $hasFilter ? 'Không có phòng nào phù hợp với tiêu chí. Hãy thử nới rộng khoảng giá hoặc diện tích.' : 'Hiện chưa có phòng trống.'; ?></div></div>
<?php else: ?>
<div class="hh-rooms">
<?php foreach ($rooms as $r): ?>
    <article class="hh-room">
        <div class="hh-room-img"><?php echo $r['LoaiPhong'] === 'SleepBox' ? '🛏️' : '🏠'; ?></div>
        <div class="hh-room-body">
            <h3><?php echo hhE($r['TenPhong']); ?></h3>
            <div class="hh-meta"><?php echo hhE($loaiLabel[$r['LoaiPhong']] ?? $r['LoaiPhong']); ?> · <?php echo $r['DienTich'] !== null ? hhE(rtrim(rtrim($r['DienTich'], '0'), '.')) . ' m²' : 'Chưa rõ diện tích'; ?></div>
            <div class="hh-price"><?php echo hhMoney($r['GiaThue']); ?><span class="hh-meta"> /tháng</span></div>
            <div class="hh-meta"><?php echo (int) $r['SoLuot'] ? hhSao((float) $r['TB']) . ' ' . number_format((float) $r['TB'], 1) . ' (' . (int) $r['SoLuot'] . ')' : 'Chưa có đánh giá'; ?></div>
            <div class="hh-meta" style="flex:1"><?php echo hhE(mb_strimwidth((string) $r['MoTa'], 0, 90, '…', 'UTF-8')); ?></div>
            <a class="hh-btn" href="chitietphong.php?id=<?php echo (int) $r['MaPhong']; ?>">Xem chi tiết</a>
        </div>
    </article>
<?php endforeach; ?>
</div>
<div style="margin-top:16px"><?php echo hhPagination($page, $totalPages, $query); ?></div>
<?php endif; endif;
hhKhachFooter();
