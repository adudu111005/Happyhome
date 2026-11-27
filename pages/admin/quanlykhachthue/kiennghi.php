<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlykhachthue/kiennghi.php';
$id = hhInt(hhGet('id'));
$errors = array();

$loadKn = function (int $knId) use ($conn) {
    $stmt = $conn->prepare('SELECT k.*, kt.HoTen, kt.CCCD, p.TenPhong, nv.HoTen AS TenNV, nv.LoaiNhanVien,
            cv.TrangThai AS TrangThaiCV, cv.DaXacNhan AS CVXacNhan
        FROM kiennghi k JOIN khachthue kt ON kt.MaKhachThue = k.MaKhachThue
        LEFT JOIN phong p ON p.MaPhong = k.MaPhong LEFT JOIN nhanvien nv ON nv.MaNhanVien = k.MaNhanVien
        LEFT JOIN congviec cv ON cv.MaCongViec = k.MaCongViec WHERE k.MaKienNghi = ?');
    $stmt->bind_param('i', $knId);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
};

// ---------- POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = hhPost('action');
    $knId = hhInt(hhPost('id'));
    $kn = $loadKn($knId);
    $back = $self . '?id=' . $knId;
    if (!hhCheckCsrf()) {
        hhFlash('error', 'Phiên làm việc không hợp lệ. Vui lòng thử lại.');
    } elseif (!$kn) {
        hhFlash('error', 'Không tìm thấy phản hồi.');
        $back = $self;
    } elseif (in_array($kn['TrangThai'], array('DaXuLy', 'TuChoi'), true) && $do !== 'reply') {
        hhFlash('error', 'Phản hồi này đã được xử lý xong.');
    } elseif ($do === 'accept') {
        $stmt = $conn->prepare("UPDATE kiennghi SET TrangThai = 'DangXuLy', NgayTiepNhan = COALESCE(NgayTiepNhan, NOW()) WHERE MaKienNghi = ? AND TrangThai = 'ChoXuLy'");
        $stmt->bind_param('i', $knId);
        $stmt->execute();
        $stmt->close();
        hhFlash('success', 'Đã tiếp nhận phản hồi. Khách thuê sẽ thấy trạng thái "Đang xử lý".');
    } elseif ($do === 'assign') {
        $maNV = hhInt(hhPost('MaNhanVien'));
        $boPhan = hhPost('BoPhan');
        $han = hhParseDatetimeLocal(hhPost('Han'));
        $uuTien = hhPost('UuTien');
        $loi = hhKiemTraPhanCong($conn, $maNV, $boPhan);
        $coCV = !empty($kn['MaCongViec']) && in_array($kn['TrangThaiCV'], array('ChoXuLy', 'DangXuLy'), true);
        if ($loi) { hhFlash('error', $loi); }
        elseif ($han === false || ($han !== null && $han < date('Y-m-d H:i:s'))) { hhFlash('error', 'Hạn hoàn thành không hợp lệ hoặc đã qua.'); }
        elseif (!in_array($uuTien, HH_UT_LIST, true)) { hhFlash('error', 'Mức độ ưu tiên không hợp lệ.'); }
        elseif ($coCV) { hhFlash('error', 'Phản hồi này đã được phân công và công việc đang thực hiện. Hãy đổi người phụ trách trong trang Công việc.'); }
        elseif (in_array($kn['TrangThai'], array('DaXuLy', 'TuChoi'), true)) { hhFlash('error', 'Phản hồi đã đóng, không thể phân công.'); }
        else {
            $ten = mb_substr(($kn['Loai'] === 'SuCo' ? 'Xử lý sự cố: ' : 'Xử lý phản hồi: ') . $kn['TieuDe'], 0, 150);
            $moTa = "Phản hồi KN" . $knId . " của khách thuê " . $kn['HoTen'] . ($kn['TenPhong'] ? ' (phòng ' . $kn['TenPhong'] . ')' : '') . ":\n" . $kn['NoiDung'];
            $maPhong = $kn['MaPhong'] ? (int) $kn['MaPhong'] : null;
            $cvId = hhTaoCongViec($conn, $maNV, $maPhong, $ten, $moTa, $han, $uuTien, $knId);
            $stmt = $conn->prepare("UPDATE kiennghi SET MaNhanVien = ?, MaCongViec = ?, TrangThai = 'DangXuLy', NgayTiepNhan = COALESCE(NgayTiepNhan, NOW()) WHERE MaKienNghi = ?");
            $stmt->bind_param('iii', $maNV, $cvId, $knId);
            $stmt->execute();
            $stmt->close();
            hhFlash('success', 'Đã phân công xử lý và tạo công việc CV' . $cvId . ' cho nhân viên.');
        }
    } elseif (in_array($do, array('reply', 'resolve', 'reject'), true)) {
        $text = mb_substr(hhPost('phan_hoi'), 0, 2000);
        if ($text === '' && $do !== 'resolve') {
            hhFlash('error', $do === 'reject' ? 'Vui lòng ghi rõ lý do từ chối.' : 'Vui lòng nhập nội dung phản hồi.');
        } else {
            $new = $do === 'resolve' ? 'DaXuLy' : ($do === 'reject' ? 'TuChoi' : ($kn['TrangThai'] === 'ChoXuLy' ? 'DangXuLy' : $kn['TrangThai']));
            if ($do === 'resolve' && $text === '') { $text = (string) $kn['PhanHoi']; }
            $stmt = $conn->prepare('UPDATE kiennghi SET PhanHoi = ?, NgayPhanHoi = NOW(), TrangThai = ?, NgayTiepNhan = COALESCE(NgayTiepNhan, NOW()) WHERE MaKienNghi = ?');
            $stmt->bind_param('ssi', $text, $new, $knId);
            $stmt->execute();
            $stmt->close();
            hhFlash('success', $do === 'reject' ? 'Đã từ chối phản hồi.' : ($do === 'resolve' ? 'Đã đánh dấu phản hồi là đã xử lý.' : 'Đã gửi phản hồi cho khách thuê.'));
        }
    }
    hhRedirect($back);
}

/* =================== CHI TIẾT =================== */
if ($id) {
    $kn = $loadKn($id);
    hhAdminHeader('Kiến nghị', 'Tiếp nhận và xử lý phản hồi của khách thuê', 'Kiến nghị');
    if (!$kn) {
        echo '<div class="hh-alert error">Không tìm thấy phản hồi.</div><a class="hh-btn secondary" href="' . $self . '">← Danh sách</a>';
        hhAdminFooter();
        exit();
    }
    $staff = hhNhanVienHoatDong($conn);
    $staffJson = json_encode(array_map(function ($n) { return array('id' => (int) $n['MaNhanVien'], 'name' => $n['HoTen'], 'type' => $n['LoaiNhanVien']); }, $staff), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    $closed = in_array($kn['TrangThai'], array('DaXuLy', 'TuChoi'), true);
    $coCV = !empty($kn['MaCongViec']) && in_array($kn['TrangThaiCV'], array('ChoXuLy', 'DangXuLy', 'HoanThanh'), true);
    ?>
    <div class="hh-heading"><div><h1>KN<?php echo (int) $kn['MaKienNghi']; ?> - <?php echo hhE($kn['TieuDe']); ?></h1>
        <p><?php echo hhBadge(HH_KN_LABEL[$kn['TrangThai']] ?? $kn['TrangThai'], HH_KN_CLASS[$kn['TrangThai']] ?? 'gray'); ?> <?php echo hhE(HH_KN_LOAI[$kn['Loai']] ?? $kn['Loai']); ?></p></div>
        <a class="hh-btn secondary" href="<?php echo $self; ?>">← Danh sách kiến nghị</a></div>
    <div class="hh-cols"><div>
        <div class="hh-card"><h3>Nội dung khách thuê gửi</h3>
            <div class="hh-detail" style="margin-bottom:14px">
                <div><span>Khách thuê</span><strong><?php echo hhE($kn['HoTen']); ?></strong></div>
                <div><span>Phòng liên quan</span><strong><?php echo hhE($kn['TenPhong'] ?: 'Không chọn'); ?></strong></div>
                <div><span>Ngày gửi</span><strong><?php echo hhDate($kn['NgayGui'], 'd/m/Y H:i'); ?></strong></div>
            </div>
            <div class="hh-text"><?php echo hhE($kn['NoiDung']); ?></div>
            <?php if ($kn['HinhAnh']): ?><p style="margin-top:14px"><a href="/HappyHome/uploads/kiennghi/<?php echo hhE($kn['HinhAnh']); ?>" target="_blank"><img src="/HappyHome/uploads/kiennghi/<?php echo hhE($kn['HinhAnh']); ?>" alt="Hình đính kèm" style="max-width:100%;max-height:320px;border-radius:6px;border:1px solid #e3e8ee"></a></p><?php endif; ?>
        </div>
        <div class="hh-card"><h3>Tiến trình xử lý</h3><ul class="hh-timeline">
            <li>Khách thuê gửi phản hồi<small><?php echo hhDate($kn['NgayGui'], 'd/m/Y H:i'); ?></small></li>
            <li class="<?php echo $kn['NgayTiepNhan'] ? '' : 'pending'; ?>">Quản lý tiếp nhận<small><?php echo $kn['NgayTiepNhan'] ? hhDate($kn['NgayTiepNhan'], 'd/m/Y H:i') : 'Chưa tiếp nhận'; ?></small></li>
            <li class="<?php echo $kn['MaCongViec'] ? '' : 'pending'; ?>">Phân công nhân viên<small><?php echo $kn['TenNV'] ? hhE($kn['TenNV']) . ' - ' . 'CV' . (int) $kn['MaCongViec'] . ' (' . hhE(HH_CV_LABEL[$kn['TrangThaiCV']] ?? '') . ')' : 'Chưa phân công'; ?></small></li>
            <li class="<?php echo $closed ? '' : 'pending'; ?>"><?php echo $kn['TrangThai'] === 'TuChoi' ? 'Đã từ chối' : 'Hoàn tất xử lý'; ?><small><?php echo $closed && $kn['NgayPhanHoi'] ? hhDate($kn['NgayPhanHoi'], 'd/m/Y H:i') : '—'; ?></small></li>
        </ul>
        <?php if ($kn['PhanHoi']): ?><div class="hh-note"><strong>Phản hồi đã gửi khách thuê:</strong><div class="hh-text"><?php echo hhE($kn['PhanHoi']); ?></div></div><?php endif; ?></div>
    </div><div>
        <?php if ($kn['TrangThai'] === 'ChoXuLy'): ?>
        <div class="hh-card"><h3>Tiếp nhận</h3><p class="hh-help" style="margin-bottom:10px">Xác nhận đã nhận phản hồi để khách thuê biết đang được xử lý.</p>
            <form method="post"><?php echo hhCsrfField(); ?><input type="hidden" name="id" value="<?php echo $id; ?>"><button class="hh-btn" name="action" value="accept">Tiếp nhận phản hồi</button></form></div>
        <?php endif; ?>
        <?php if (!$closed && !$coCV): ?>
        <div class="hh-card"><h3>Phân công xử lý</h3>
            <form method="post" class="hh-form" style="grid-template-columns:1fr"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="assign"><input type="hidden" name="id" value="<?php echo $id; ?>">
                <div class="hh-field"><label>Bộ phận *</label><select name="BoPhan" id="BoPhan" required><option value="">-- Chọn --</option>
                    <?php foreach (HH_BOPHAN as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo ($kn['Loai'] === 'SuCo' && $k === 'KyThuat') ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></div>
                <div class="hh-field"><label>Nhân viên *</label><select name="MaNhanVien" id="MaNhanVien" required><option value="">-- Chọn nhân viên --</option></select></div>
                <div class="hh-field"><label>Hạn xử lý</label><input type="datetime-local" name="Han"></div>
                <div class="hh-field"><label>Ưu tiên</label><select name="UuTien"><?php foreach (HH_UT_LIST as $u): ?><option <?php echo $u === ($kn['Loai'] === 'SuCo' ? 'Cao' : 'Bình thường') ? 'selected' : ''; ?>><?php echo $u; ?></option><?php endforeach; ?></select></div>
                <div class="hh-form-actions"><button class="hh-btn" type="submit">Phân công &amp; tạo công việc</button></div></form></div>
        <?php elseif ($coCV): ?>
        <div class="hh-card"><h3>Đã phân công</h3><p><?php echo hhE($kn['TenNV']); ?> đang phụ trách.</p><p style="margin-top:8px"><a href="/HappyHome/pages/admin/quanlycongviec/chitiet.php?id=<?php echo (int) $kn['MaCongViec']; ?>">Xem công việc CV<?php echo (int) $kn['MaCongViec']; ?> →</a></p></div>
        <?php endif; ?>
        <div class="hh-card"><h3>Phản hồi khách thuê</h3>
            <form method="post"><?php echo hhCsrfField(); ?><input type="hidden" name="id" value="<?php echo $id; ?>">
                <div class="hh-field"><label>Nội dung phản hồi</label><textarea name="phan_hoi" maxlength="2000"><?php echo hhE($kn['PhanHoi']); ?></textarea></div>
                <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
                    <button class="hh-btn" name="action" value="reply">Gửi phản hồi</button>
                    <?php if (!$closed): ?><button class="hh-btn success" name="action" value="resolve">Đã xử lý</button>
                    <button class="hh-btn danger" name="action" value="reject" onclick="return confirm('Từ chối phản hồi này? Nội dung ở trên sẽ là lý do gửi khách thuê.');">Từ chối</button><?php endif; ?></div></form></div>
    </div></div>
    <script>
    (function () {
        const staff = <?php echo $staffJson; ?>, bp = document.getElementById('BoPhan'), nv = document.getElementById('MaNhanVien');
        if (!bp || !nv) return;
        function render() { nv.innerHTML = '<option value="">-- Chọn nhân viên --</option>';
            staff.filter(s => s.type === bp.value).forEach(s => { const o = document.createElement('option'); o.value = s.id; o.textContent = s.name; nv.appendChild(o); }); }
        bp.addEventListener('change', render); render();
    })();
    </script>
    <?php
    hhAdminFooter();
    exit();
}

/* =================== DANH SÁCH =================== */
$q = hhGet('q');
$st = hhGet('status', 'all');
if ($st !== 'all' && !isset(HH_KN_LABEL[$st])) { $st = 'all'; }
$loai = hhGet('loai', 'all');
if ($loai !== 'all' && !isset(HH_KN_LOAI[$loai])) { $loai = 'all'; }
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$like = '%' . $q . '%';
$where = "WHERE (? = '' OR k.TieuDe LIKE ? OR kt.HoTen LIKE ? OR p.TenPhong LIKE ?) AND (? = 'all' OR k.TrangThai = ?) AND (? = 'all' OR k.Loai = ?)";
$fromSql = 'FROM kiennghi k JOIN khachthue kt ON kt.MaKhachThue = k.MaKhachThue LEFT JOIN phong p ON p.MaPhong = k.MaPhong LEFT JOIN nhanvien nv ON nv.MaNhanVien = k.MaNhanVien';

$stmt = $conn->prepare("SELECT COUNT(*) AS n $fromSql $where");
$stmt->bind_param('ssssssss', $q, $like, $like, $like, $st, $st, $loai, $loai);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;
$stmt = $conn->prepare("SELECT k.*, kt.HoTen, p.TenPhong, nv.HoTen AS TenNV $fromSql $where ORDER BY (k.TrangThai = 'ChoXuLy') DESC, k.NgayGui DESC LIMIT ? OFFSET ?");
$stmt->bind_param('ssssssssii', $q, $like, $like, $like, $st, $st, $loai, $loai, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$s = $conn->query("SELECT COUNT(*) AS Tong, SUM(TrangThai='ChoXuLy') AS Cho, SUM(TrangThai='DangXuLy') AS Dang, SUM(TrangThai='DaXuLy') AS Xong FROM kiennghi")->fetch_assoc();
$dg = $conn->query('SELECT COUNT(*) AS n, COALESCE(AVG(SoSao),0) AS tb FROM danhgia')->fetch_assoc();

hhAdminHeader('Kiến nghị', 'Tiếp nhận và xử lý phản hồi của khách thuê', 'Kiến nghị');
?>
<div class="hh-heading"><div><h1>Kiến nghị &amp; báo sự cố</h1><p>Tiếp nhận phản hồi, phân công nhân viên xử lý và phản hồi lại khách thuê.</p></div></div>
<div class="hh-stats">
    <div class="hh-stat"><div class="hh-stat-label">Tổng phản hồi</div><div class="hh-stat-value"><?php echo (int) $s['Tong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Chờ tiếp nhận</div><div class="hh-stat-value red"><?php echo (int) $s['Cho']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đang xử lý</div><div class="hh-stat-value"><?php echo (int) $s['Dang']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đã xử lý</div><div class="hh-stat-value"><?php echo (int) $s['Xong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Đánh giá TB (<?php echo (int) $dg['n']; ?> lượt)</div><div class="hh-stat-value"><?php echo $dg['n'] ? number_format((float) $dg['tb'], 1) . ' ★' : '—'; ?></div></div>
</div>
<div class="hh-toolbar"><h2>Danh sách phản hồi</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm tiêu đề, khách thuê, phòng">
        <select name="loai"><option value="all">Tất cả loại</option><?php foreach (HH_KN_LOAI as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $loai === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
        <select name="status"><option value="all">Tất cả trạng thái</option><?php foreach (HH_KN_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
        <button type="submit">Lọc</button>
        <?php if ($q !== '' || $st !== 'all' || $loai !== 'all'): ?><a class="hh-reset" href="<?php echo $self; ?>">Đặt lại</a><?php endif; ?>
    </form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Chưa có phản hồi nào.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã</th><th>Tiêu đề</th><th>Loại</th><th>Khách thuê / Phòng</th><th>Ngày gửi</th><th>Người xử lý</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td>KN<?php echo (int) $r['MaKienNghi']; ?></td><td><span class="hh-strong"><?php echo hhE($r['TieuDe']); ?></span></td>
    <td><?php echo hhE(HH_KN_LOAI[$r['Loai']] ?? $r['Loai']); ?></td>
    <td><?php echo hhE($r['HoTen']); ?><span class="hh-sub"><?php echo $r['TenPhong'] ? 'Phòng ' . hhE($r['TenPhong']) : '—'; ?></span></td>
    <td><?php echo hhDate($r['NgayGui'], 'd/m/Y H:i'); ?></td><td><?php echo hhE($r['TenNV'] ?: '—'); ?></td>
    <td><?php echo hhBadge(HH_KN_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_KN_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
    <td><div class="hh-actions"><a href="<?php echo $self; ?>?id=<?php echo (int) $r['MaKienNghi']; ?>"><?php echo $r['TrangThai'] === 'ChoXuLy' ? 'Tiếp nhận' : 'Xem'; ?></a></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php echo hhPagination($page, $totalPages, array('q' => $q, 'status' => $st, 'loai' => $loai));
hhAdminFooter();
