<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/kiennghi.php';
$id = hhInt(hhGet('id'));
$tab = hhGet('tab', $id ? 'theodoi' : 'gui');
if (!in_array($tab, array('gui', 'theodoi'), true)) { $tab = 'gui'; }
$phongCuaToi = hhPhongCuaKhach($conn, $maKhachThue);
$errors = array();
$form = array('Loai' => hhGet('loai', 'KienNghi'), 'TieuDe' => '', 'NoiDung' => '', 'MaPhong' => '');
if (!isset(HH_KN_LOAI[$form['Loai']])) { $form['Loai'] = 'KienNghi'; }

// Lưu ảnh đính kèm: trả về tên file, null nếu không có ảnh, hoặc chuỗi bắt đầu bằng "!" nếu lỗi
function luuAnhKienNghi(): ?string
{
    if (!isset($_FILES['hinh']) || !is_array($_FILES['hinh']) || $_FILES['hinh']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES['hinh'];
    if ($f['error'] !== UPLOAD_ERR_OK) { return '!Không thể tải ảnh lên, vui lòng thử lại.'; }
    if ($f['size'] > 2 * 1024 * 1024) { return '!Ảnh đính kèm tối đa 2MB.'; }
    $info = @getimagesize($f['tmp_name']);
    $ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp');
    if (!$info || !isset($ext[$info[2]])) { return '!Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'; }
    $dir = dirname(__DIR__, 2) . '/uploads/kiennghi';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) { return '!Không thể lưu ảnh trên máy chủ.'; }
    $name = bin2hex(random_bytes(12)) . '.' . $ext[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { return '!Không thể lưu ảnh trên máy chủ.'; }
    return $name;
}

// ---------- Gửi phản hồi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array('Loai' => hhPost('Loai'), 'TieuDe' => hhPost('TieuDe'), 'NoiDung' => hhPost('NoiDung'), 'MaPhong' => hhPost('MaPhong'));
    $maPhong = hhInt($form['MaPhong']) ?: null;
    if (!hhCheckCsrf()) { $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.'; }
    if (!isset(HH_KN_LOAI[$form['Loai']])) { $errors[] = 'Loại phản hồi không hợp lệ.'; }
    if ($form['TieuDe'] === '') { $errors[] = 'Vui lòng nhập tiêu đề.'; }
    elseif (mb_strlen($form['TieuDe']) > 150) { $errors[] = 'Tiêu đề tối đa 150 ký tự.'; }
    if ($form['NoiDung'] === '') { $errors[] = 'Vui lòng nhập nội dung.'; }
    elseif (mb_strlen($form['NoiDung']) > 3000) { $errors[] = 'Nội dung tối đa 3000 ký tự.'; }
    if ($maPhong) {
        $hopLe = false;
        foreach ($phongCuaToi as $p) { if ((int) $p['MaPhong'] === $maPhong) { $hopLe = true; } }
        if (!$hopLe) { $errors[] = 'Bạn chỉ có thể chọn phòng mình đang hoặc đã thuê.'; }
    }
    if ($form['Loai'] === 'SuCo' && !$maPhong && $phongCuaToi) { $errors[] = 'Vui lòng chọn phòng gặp sự cố.'; }

    $anh = null;
    if (!$errors) {
        $anh = luuAnhKienNghi();
        if ($anh !== null && $anh[0] === '!') { $errors[] = substr($anh, 1); $anh = null; }
    }
    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO kiennghi (MaKhachThue, TieuDe, NoiDung, Loai, MaPhong, HinhAnh, TrangThai) VALUES (?, ?, ?, ?, ?, ?, 'ChoXuLy')");
        $stmt->bind_param('isssis', $maKhachThue, $form['TieuDe'], $form['NoiDung'], $form['Loai'], $maPhong, $anh);
        $stmt->execute();
        $newId = (int) $conn->insert_id;
        $stmt->close();
        hhFlash('success', 'Đã gửi phản hồi KN' . $newId . ' đến quản lý. Bạn có thể theo dõi tiến độ xử lý tại đây.');
        hhRedirect($self . '?id=' . $newId);
    }
    $tab = 'gui';
}

hhKhachHeader('Kiến nghị / Báo sự cố', 'Gửi phản hồi và theo dõi tiến độ xử lý', $self);
?>
<div class="hh-tabs">
    <a class="<?php echo $tab === 'gui' ? 'active' : ''; ?>" href="<?php echo $self; ?>">＋ Gửi phản hồi</a>
    <a class="<?php echo $tab === 'theodoi' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=theodoi">Theo dõi xử lý</a>
</div>
<?php
/* =================== FORM GỬI =================== */
if ($tab === 'gui'):
    hhErrors($errors); ?>
    <div class="hh-card">
        <form method="post" enctype="multipart/form-data" class="hh-form" action="<?php echo $self; ?>">
            <?php echo hhCsrfField(); ?>
            <div class="hh-field"><label>Loại phản hồi *</label><select name="Loai"><?php foreach (HH_KN_LOAI as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $form['Loai'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
            <div class="hh-field"><label>Phòng liên quan</label><select name="MaPhong"><option value="">Không chọn / khu vực chung</option>
                <?php foreach ($phongCuaToi as $p): ?><option value="<?php echo (int) $p['MaPhong']; ?>" <?php echo (string) $p['MaPhong'] === $form['MaPhong'] ? 'selected' : ''; ?>><?php echo hhE($p['TenPhong']); ?></option><?php endforeach; ?></select></div>
            <div class="hh-field full"><label>Tiêu đề *</label><input type="text" name="TieuDe" maxlength="150" value="<?php echo hhE($form['TieuDe']); ?>" placeholder="VD: Máy lạnh phòng không mát" required></div>
            <div class="hh-field full"><label>Nội dung *</label><textarea name="NoiDung" maxlength="3000" required placeholder="Mô tả chi tiết vấn đề của bạn"><?php echo hhE($form['NoiDung']); ?></textarea></div>
            <div class="hh-field full"><label>Hình ảnh đính kèm (nếu có)</label><input type="file" name="hinh" accept="image/jpeg,image/png,image/webp"><span class="hh-help">JPG, PNG hoặc WEBP, tối đa 2MB.</span></div>
            <div class="hh-form-actions"><button class="hh-btn" type="submit">Gửi cho quản lý</button></div>
        </form>
    </div>
<?php
    hhKhachFooter();
    exit();
endif;

/* =================== CHI TIẾT / THEO DÕI =================== */
if ($id) {
    $stmt = $conn->prepare('SELECT k.*, p.TenPhong, nv.LoaiNhanVien, cv.TrangThai AS TrangThaiCV
        FROM kiennghi k LEFT JOIN phong p ON p.MaPhong = k.MaPhong LEFT JOIN nhanvien nv ON nv.MaNhanVien = k.MaNhanVien
        LEFT JOIN congviec cv ON cv.MaCongViec = k.MaCongViec WHERE k.MaKienNghi = ? AND k.MaKhachThue = ?');
    $stmt->bind_param('ii', $id, $maKhachThue);
    $stmt->execute();
    $kn = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$kn) {
        echo '<div class="hh-alert error">Không tìm thấy phản hồi.</div><a class="hh-btn secondary" href="' . $self . '?tab=theodoi">← Quay lại</a>';
        hhKhachFooter();
        exit();
    }
    $closed = in_array($kn['TrangThai'], array('DaXuLy', 'TuChoi'), true);
    ?>
    <div class="hh-heading"><div><h1>KN<?php echo (int) $kn['MaKienNghi']; ?> - <?php echo hhE($kn['TieuDe']); ?></h1>
        <p><?php echo hhBadge(HH_KN_LABEL[$kn['TrangThai']] ?? $kn['TrangThai'], HH_KN_CLASS[$kn['TrangThai']] ?? 'gray'); ?> <?php echo hhE(HH_KN_LOAI[$kn['Loai']] ?? ''); ?></p></div>
        <a class="hh-btn secondary" href="<?php echo $self; ?>?tab=theodoi">← Danh sách</a></div>
    <div class="hh-cols"><div>
        <div class="hh-card"><h3>Nội dung bạn đã gửi</h3>
            <div class="hh-detail" style="margin-bottom:12px"><div><span>Ngày gửi</span><strong><?php echo hhDate($kn['NgayGui'], 'd/m/Y H:i'); ?></strong></div><div><span>Phòng liên quan</span><strong><?php echo hhE($kn['TenPhong'] ?: 'Không chọn'); ?></strong></div></div>
            <div class="hh-text"><?php echo hhE($kn['NoiDung']); ?></div>
            <?php if ($kn['HinhAnh']): ?><p style="margin-top:12px"><img src="/HappyHome/uploads/kiennghi/<?php echo hhE($kn['HinhAnh']); ?>" alt="Hình đính kèm" style="max-width:100%;max-height:300px;border-radius:6px;border:1px solid #e3e8ee"></p><?php endif; ?></div>
        <?php if ($kn['PhanHoi']): ?><div class="hh-card"><h3><?php echo $kn['TrangThai'] === 'TuChoi' ? 'Lý do từ chối' : 'Phản hồi từ quản lý'; ?></h3>
            <div class="hh-text"><?php echo hhE($kn['PhanHoi']); ?></div><p class="hh-help" style="margin-top:8px"><?php echo hhDate($kn['NgayPhanHoi'], 'd/m/Y H:i'); ?></p></div><?php endif; ?>
    </div><div>
        <div class="hh-card"><h3>Tiến độ xử lý</h3><ul class="hh-timeline">
            <li>Đã gửi<small><?php echo hhDate($kn['NgayGui'], 'd/m/Y H:i'); ?></small></li>
            <li class="<?php echo $kn['NgayTiepNhan'] ? '' : 'pending'; ?>">Quản lý đã tiếp nhận<small><?php echo $kn['NgayTiepNhan'] ? hhDate($kn['NgayTiepNhan'], 'd/m/Y H:i') : 'Đang chờ tiếp nhận'; ?></small></li>
            <li class="<?php echo $kn['MaCongViec'] ? '' : 'pending'; ?>">Phân công nhân viên<small><?php echo $kn['MaCongViec'] ? 'Nhân viên ' . (($kn['LoaiNhanVien'] ?? '') === 'VeSinh' ? 'vệ sinh' : 'kỹ thuật') . ' đang xử lý' : 'Chưa phân công'; ?></small></li>
            <li class="<?php echo $closed ? '' : 'pending'; ?>"><?php echo $kn['TrangThai'] === 'TuChoi' ? 'Bị từ chối' : 'Đã xử lý xong'; ?><small><?php echo $closed ? hhDate($kn['NgayPhanHoi'], 'd/m/Y H:i') : '—'; ?></small></li>
        </ul></div>
        <?php if ($kn['TrangThai'] === 'DaXuLy'): ?><div class="hh-card"><h3>Hài lòng với cách xử lý?</h3><p><a class="hh-btn" href="danhgia.php">Đánh giá dịch vụ</a></p></div><?php endif; ?>
    </div></div>
    <?php
    hhKhachFooter();
    exit();
}

/* =================== DANH SÁCH THEO DÕI =================== */
$st = hhGet('status', 'all');
if ($st !== 'all' && !isset(HH_KN_LABEL[$st])) { $st = 'all'; }
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM kiennghi WHERE MaKhachThue = ? AND (? = 'all' OR TrangThai = ?)");
$stmt->bind_param('iss', $maKhachThue, $st, $st);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;
$stmt = $conn->prepare("SELECT k.*, p.TenPhong FROM kiennghi k LEFT JOIN phong p ON p.MaPhong = k.MaPhong
    WHERE k.MaKhachThue = ? AND (? = 'all' OR k.TrangThai = ?) ORDER BY k.NgayGui DESC LIMIT ? OFFSET ?");
$stmt->bind_param('issii', $maKhachThue, $st, $st, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<div class="hh-toolbar"><h2>Phản hồi của tôi (<?php echo $total; ?>)</h2>
    <form class="hh-filters" method="get"><input type="hidden" name="tab" value="theodoi">
        <select name="status"><option value="all">Tất cả trạng thái</option><?php foreach (HH_KN_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
        <button type="submit">Lọc</button></form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Bạn chưa gửi phản hồi nào. <a href="<?php echo $self; ?>">Gửi phản hồi đầu tiên →</a></div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã</th><th>Tiêu đề</th><th>Loại</th><th>Phòng</th><th>Ngày gửi</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
    <tr><td>KN<?php echo (int) $r['MaKienNghi']; ?></td><td><span class="hh-strong"><?php echo hhE($r['TieuDe']); ?></span></td><td><?php echo hhE(HH_KN_LOAI[$r['Loai']] ?? $r['Loai']); ?></td>
        <td><?php echo hhE($r['TenPhong'] ?: '—'); ?></td><td><?php echo hhDate($r['NgayGui'], 'd/m/Y H:i'); ?></td>
        <td><?php echo hhBadge(HH_KN_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_KN_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
        <td><div class="hh-actions"><a href="<?php echo $self; ?>?id=<?php echo (int) $r['MaKienNghi']; ?>">Theo dõi</a></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php echo hhPagination($page, $totalPages, array('tab' => 'theodoi', 'status' => $st));
hhKhachFooter();
