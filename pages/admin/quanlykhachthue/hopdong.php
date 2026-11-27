<?php
require_once __DIR__ . '/../../../includes/admin.php';

$self = '/HappyHome/pages/admin/quanlykhachthue/hopdong.php';
$errors = array();
$action = hhGet('action');
$form = array('MaKhachThue' => '', 'MaPhong' => hhGet('phong'), 'NgayBatDau' => date('Y-m-d'), 'NgayKetThuc' => '', 'TienCoc' => '0', 'GiaThue' => '');

// ---------- Xử lý POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = hhPost('action');
    if (!hhCheckCsrf()) {
        $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
    } elseif ($do === 'create') {
        $action = 'create';
        $form = array(
            'MaKhachThue' => hhPost('MaKhachThue'), 'MaPhong' => hhPost('MaPhong'),
            'NgayBatDau' => hhPost('NgayBatDau'), 'NgayKetThuc' => hhPost('NgayKetThuc'),
            'TienCoc' => hhPost('TienCoc'), 'GiaThue' => hhPost('GiaThue'),
        );
        $kt = hhInt($form['MaKhachThue']);
        $ph = hhInt($form['MaPhong']);
        $coc = $form['TienCoc'] === '' ? 0 : (float) $form['TienCoc'];
        $gia = (float) $form['GiaThue'];

        if (!$kt) { $errors[] = 'Vui lòng chọn khách thuê.'; }
        if (!$ph) { $errors[] = 'Vui lòng chọn phòng.'; }
        if (!hhValidDate($form['NgayBatDau'])) { $errors[] = 'Ngày bắt đầu không hợp lệ.'; }
        if ($form['NgayKetThuc'] !== '' && (!hhValidDate($form['NgayKetThuc']) || $form['NgayKetThuc'] <= $form['NgayBatDau'])) {
            $errors[] = 'Ngày kết thúc phải sau ngày bắt đầu.';
        }
        if ($gia <= 0) { $errors[] = 'Giá thuê phải lớn hơn 0.'; }
        if ($coc < 0) { $errors[] = 'Tiền cọc không được âm.'; }

        if (!$errors) {
            $stmt = $conn->prepare('SELECT TrangThai, TenPhong FROM phong WHERE MaPhong = ?');
            $stmt->bind_param('i', $ph);
            $stmt->execute();
            $room = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $stmt = $conn->prepare('SELECT MaKhachThue FROM khachthue WHERE MaKhachThue = ?');
            $stmt->bind_param('i', $kt);
            $stmt->execute();
            $tenant = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM hopdong WHERE MaPhong = ? AND TrangThai IN ('HieuLuc','ChoDuyet')");
            $stmt->bind_param('i', $ph);
            $stmt->execute();
            $busy = (int) $stmt->get_result()->fetch_assoc()['n'];
            $stmt->close();

            if (!$tenant) { $errors[] = 'Không tìm thấy khách thuê.'; }
            elseif (!$room) { $errors[] = 'Không tìm thấy phòng.'; }
            elseif ($room['TrangThai'] !== 'Trong' || $busy > 0) { $errors[] = 'Phòng ' . $room['TenPhong'] . ' hiện không còn trống để lập hợp đồng.'; }
        }

        if (!$errors) {
            $ketThuc = $form['NgayKetThuc'] === '' ? null : $form['NgayKetThuc'];
            $stmt = $conn->prepare("INSERT INTO hopdong (MaKhachThue, MaPhong, NgayBatDau, NgayKetThuc, TienCoc, GiaThue, TrangThai) VALUES (?, ?, ?, ?, ?, ?, 'HieuLuc')");
            $stmt->bind_param('iissdd', $kt, $ph, $form['NgayBatDau'], $ketThuc, $coc, $gia);
            $stmt->execute();
            $stmt->close();
            $conn->query("UPDATE phong SET TrangThai = 'DaCoNguoiO' WHERE MaPhong = " . $ph);
            hhFlash('success', 'Đã lập hợp đồng cho phòng ' . $room['TenPhong'] . '.');
            hhRedirect($self);
        }
    } elseif (in_array($do, array('end', 'cancel'), true)) {
        $id = hhInt(hhPost('id'));
        $stmt = $conn->prepare('SELECT MaPhong, TrangThai FROM hopdong WHERE MaHopDong = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $hd = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$hd || !in_array($hd['TrangThai'], array('HieuLuc', 'ChoDuyet'), true)) {
            hhFlash('error', 'Hợp đồng không tồn tại hoặc đã kết thúc.');
        } else {
            $new = $do === 'end' ? 'HetHan' : 'DaHuy';
            $stmt = $conn->prepare('UPDATE hopdong SET TrangThai = ?, NgayKetThuc = COALESCE(NgayKetThuc, CURDATE()) WHERE MaHopDong = ?');
            $stmt->bind_param('si', $new, $id);
            $stmt->execute();
            $stmt->close();
            $ph = (int) $hd['MaPhong'];
            $r = $conn->query("SELECT COUNT(*) AS n FROM hopdong WHERE MaPhong = $ph AND TrangThai IN ('HieuLuc','ChoDuyet')");
            if ((int) $r->fetch_assoc()['n'] === 0) {
                $conn->query("UPDATE phong SET TrangThai = 'Trong' WHERE MaPhong = $ph AND TrangThai = 'DaCoNguoiO'");
            }
            hhFlash('success', $do === 'end' ? 'Đã kết thúc hợp đồng. Phòng được chuyển về trạng thái trống.' : 'Đã hủy hợp đồng.');
        }
        hhRedirect($self);
    }
}

// ---------- Dữ liệu danh sách ----------
$q = hhGet('q');
$st = hhGet('status', 'all');
if ($st !== 'all' && !isset(HH_HD_LABEL[$st])) { $st = 'all'; }
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$like = '%' . $q . '%';
$where = "WHERE (? = '' OR kt.HoTen LIKE ? OR p.TenPhong LIKE ?) AND (? = 'all' OR hd.TrangThai = ?)";

$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM hopdong hd JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong $where");
$stmt->bind_param('sssss', $q, $like, $like, $st, $st);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$stmt = $conn->prepare("SELECT hd.*, kt.HoTen, p.TenPhong FROM hopdong hd JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong $where ORDER BY hd.MaHopDong DESC LIMIT ? OFFSET ?");
$stmt->bind_param('sssssii', $q, $like, $like, $st, $st, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stats = $conn->query("SELECT COUNT(*) AS Tong, SUM(TrangThai='HieuLuc') AS HieuLuc, SUM(TrangThai='HetHan') AS HetHan, SUM(TrangThai='DaHuy') AS DaHuy FROM hopdong")->fetch_assoc();

hhAdminHeader('Hợp đồng', 'Lập và theo dõi hợp đồng thuê phòng', 'Hợp đồng');

if ($action === 'create') {
    $tenants = $conn->query('SELECT MaKhachThue, HoTen, CCCD FROM khachthue ORDER BY HoTen')->fetch_all(MYSQLI_ASSOC);
    $rooms = $conn->query("SELECT MaPhong, TenPhong, GiaThue FROM phong WHERE TrangThai = 'Trong' ORDER BY TenPhong")->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="hh-heading"><div><h1>Lập hợp đồng mới</h1><p>Chọn khách thuê và phòng còn trống.</p></div>
        <a class="hh-btn secondary" href="<?php echo $self; ?>">← Quay lại</a></div>
    <?php hhErrors($errors); ?>
    <div class="hh-card">
        <form method="post" class="hh-form" action="<?php echo $self; ?>">
            <?php echo hhCsrfField(); ?><input type="hidden" name="action" value="create">
            <div class="hh-field"><label>Khách thuê *</label>
                <select name="MaKhachThue" required><option value="">-- Chọn khách thuê --</option>
                    <?php foreach ($tenants as $t): ?><option value="<?php echo (int) $t['MaKhachThue']; ?>" <?php echo (string) $t['MaKhachThue'] === $form['MaKhachThue'] ? 'selected' : ''; ?>><?php echo hhE($t['HoTen'] . ' - CCCD ' . $t['CCCD']); ?></option><?php endforeach; ?>
                </select></div>
            <div class="hh-field"><label>Phòng (chỉ hiện phòng trống) *</label>
                <select name="MaPhong" id="room" required><option value="">-- Chọn phòng --</option>
                    <?php foreach ($rooms as $r): ?><option data-price="<?php echo (float) $r['GiaThue']; ?>" value="<?php echo (int) $r['MaPhong']; ?>" <?php echo (string) $r['MaPhong'] === $form['MaPhong'] ? 'selected' : ''; ?>><?php echo hhE($r['TenPhong'] . ' - ' . hhMoney($r['GiaThue'])); ?></option><?php endforeach; ?>
                </select></div>
            <div class="hh-field"><label>Ngày bắt đầu *</label><input type="date" name="NgayBatDau" value="<?php echo hhE($form['NgayBatDau']); ?>" required></div>
            <div class="hh-field"><label>Ngày kết thúc</label><input type="date" name="NgayKetThuc" value="<?php echo hhE($form['NgayKetThuc']); ?>"><span class="hh-help">Để trống nếu chưa xác định thời hạn.</span></div>
            <div class="hh-field"><label>Giá thuê / tháng (đ) *</label><input type="number" min="1" step="1000" name="GiaThue" id="price" value="<?php echo hhE($form['GiaThue']); ?>" required></div>
            <div class="hh-field"><label>Tiền cọc (đ)</label><input type="number" min="0" step="1000" name="TienCoc" value="<?php echo hhE($form['TienCoc']); ?>"></div>
            <div class="hh-form-actions"><button class="hh-btn" type="submit">Lưu hợp đồng</button><a class="hh-btn secondary" href="<?php echo $self; ?>">Hủy</a></div>
        </form>
    </div>
    <script>
    const room = document.getElementById('room'), price = document.getElementById('price');
    function fillPrice() { const o = room.options[room.selectedIndex]; if (o && o.dataset.price && !price.value) price.value = o.dataset.price; }
    room.addEventListener('change', () => { price.value = ''; fillPrice(); }); fillPrice();
    </script>
    <?php
    hhAdminFooter();
    exit();
}
?>
<div class="hh-heading"><div><h1>Danh sách hợp đồng</h1><p>Mỗi hợp đồng gắn một khách thuê với một phòng.</p></div>
    <a class="hh-btn" href="<?php echo $self; ?>?action=create">＋ Lập hợp đồng</a></div>
<?php hhErrors($errors); ?>
<div class="hh-stats">
    <div class="hh-stat"><div class="hh-stat-label">Tổng hợp đồng</div><div class="hh-stat-value"><?php echo (int) $stats['Tong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đang hiệu lực</div><div class="hh-stat-value"><?php echo (int) $stats['HieuLuc']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Hết hạn</div><div class="hh-stat-value"><?php echo (int) $stats['HetHan']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đã hủy</div><div class="hh-stat-value"><?php echo (int) $stats['DaHuy']; ?></div></div>
</div>
<div class="hh-toolbar"><h2>Tất cả hợp đồng</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm khách thuê, phòng">
        <select name="status"><option value="all">Tất cả trạng thái</option>
            <?php foreach (HH_HD_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
        <button type="submit">Tìm kiếm</button>
        <?php if ($q !== '' || $st !== 'all'): ?><a class="hh-reset" href="<?php echo $self; ?>">Đặt lại</a><?php endif; ?>
    </form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Chưa có hợp đồng phù hợp.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã HĐ</th><th>Khách thuê</th><th>Phòng</th><th>Thời hạn</th><th class="num">Giá thuê</th><th class="num">Tiền cọc</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td>HD<?php echo (int) $r['MaHopDong']; ?></td>
    <td><span class="hh-strong"><?php echo hhE($r['HoTen']); ?></span></td>
    <td><?php echo hhE($r['TenPhong']); ?></td>
    <td><?php echo hhDate($r['NgayBatDau']); ?> → <?php echo $r['NgayKetThuc'] ? hhDate($r['NgayKetThuc']) : 'Không thời hạn'; ?></td>
    <td class="num"><?php echo hhMoney($r['GiaThue']); ?></td><td class="num"><?php echo hhMoney($r['TienCoc']); ?></td>
    <td><?php echo hhBadge(HH_HD_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HD_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
    <td><div class="hh-actions">
        <?php if (in_array($r['TrangThai'], array('HieuLuc', 'ChoDuyet'), true)): ?>
            <form method="post" onsubmit="return confirm('Kết thúc hợp đồng này? Phòng sẽ được chuyển về trống.');"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?php echo (int) $r['MaHopDong']; ?>"><button>Kết thúc</button></form>
            <form method="post" onsubmit="return confirm('Hủy hợp đồng này?');"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?php echo (int) $r['MaHopDong']; ?>"><button class="hh-danger-link">Hủy</button></form>
        <?php else: ?>—<?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php echo hhPagination($page, $totalPages, array('q' => $q, 'status' => $st)); ?>
<?php hhAdminFooter();
