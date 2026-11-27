<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/hoadon.php';
$tab = hhGet('tab', 'conno');
if (!in_array($tab, array('conno', 'lichsu'), true)) { $tab = 'conno'; }

// Hóa đơn của khách thuê hiện tại (kèm số đã thanh toán đã xác nhận và số đang chờ xác nhận)
$base = "SELECT h.*, p.TenPhong,
        COALESCE((SELECT SUM(t.SoTien) FROM thanhtoan t WHERE t.MaHoaDon = h.MaHoaDon AND t.TrangThai = 'DaXacNhan'), 0) AS DaThu,
        COALESCE((SELECT SUM(t.SoTien) FROM thanhtoan t WHERE t.MaHoaDon = h.MaHoaDon AND t.TrangThai = 'ChoXacNhan'), 0) AS DangCho
    FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong JOIN phong p ON p.MaPhong = hd.MaPhong
    WHERE hd.MaKhachThue = ?";

// ----- Tổng hợp công nợ -----
$stmt = $conn->prepare($base . ' ORDER BY h.KyThang DESC');
$stmt->bind_param('i', $maKhachThue);
$stmt->execute();
$all = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$congNo = 0.0; $soChua = 0; $soQuaHan = 0; $tongDaTra = 0.0;
$homNay = date('Y-m-d');
foreach ($all as $r) {
    $con = max(0, (float) $r['TongTien'] - (float) $r['DaThu']);
    $tongDaTra += (float) $r['DaThu'];
    if ($con > 0) {
        $congNo += $con; $soChua++;
        if ($r['HanThanhToan'] && $r['HanThanhToan'] < $homNay) { $soQuaHan++; }
    }
}

hhKhachHeader('Hóa đơn và thanh toán', 'Xem hóa đơn, công nợ và lịch sử thanh toán', $self);
?>
<div class="hh-stats">
    <div class="hh-stat"><div class="hh-stat-label">Công nợ hiện tại</div><div class="hh-stat-value <?php echo $congNo > 0 ? 'red' : ''; ?>"><?php echo hhMoney($congNo); ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Hóa đơn chưa thanh toán đủ</div><div class="hh-stat-value"><?php echo $soChua; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Hóa đơn quá hạn</div><div class="hh-stat-value <?php echo $soQuaHan ? 'red' : ''; ?>"><?php echo $soQuaHan; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Tổng đã thanh toán</div><div class="hh-stat-value"><?php echo hhMoney($tongDaTra); ?></div></div>
</div>
<div class="hh-tabs">
    <a class="<?php echo $tab === 'conno' ? 'active' : ''; ?>" href="<?php echo $self; ?>">Hóa đơn &amp; công nợ</a>
    <a class="<?php echo $tab === 'lichsu' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=lichsu">Lịch sử hóa đơn</a>
</div>
<?php
if ($tab === 'conno'):
    $chua = array_values(array_filter($all, function ($r) { return (float) $r['TongTien'] - (float) $r['DaThu'] > 0; }));
    ?>
    <div class="hh-toolbar"><h2>Hóa đơn cần thanh toán</h2></div>
    <div class="hh-table-wrap">
    <?php if (!$chua): ?><div class="hh-empty">🎉 Bạn không còn khoản nợ nào.</div><?php else: ?>
    <table class="hh-table"><thead><tr><th>Mã</th><th>Kỳ</th><th>Phòng</th><th class="num">Tổng tiền</th><th class="num">Đã trả</th><th class="num">Còn nợ</th><th>Hạn</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php foreach ($chua as $r): $con = (float) $r['TongTien'] - (float) $r['DaThu']; $quaHan = $r['HanThanhToan'] && $r['HanThanhToan'] < $homNay; ?>
        <tr><td>HDON<?php echo (int) $r['MaHoaDon']; ?></td><td><?php echo date('m/Y', strtotime($r['KyThang'])); ?></td><td><?php echo hhE($r['TenPhong']); ?></td>
            <td class="num"><?php echo hhMoney($r['TongTien']); ?></td><td class="num"><?php echo hhMoney($r['DaThu']); ?></td><td class="num"><strong><?php echo hhMoney($con); ?></strong></td>
            <td><?php echo hhDate($r['HanThanhToan']); ?><?php if ($quaHan): ?> <?php echo hhBadge('Quá hạn', 'red'); ?><?php endif; ?></td>
            <td><?php echo hhBadge(HH_HDON_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HDON_CLASS[$r['TrangThai']] ?? 'gray'); ?><?php if ((float) $r['DangCho'] > 0): ?><span class="hh-sub" style="color:#a35f00">Có khoản chờ xác nhận</span><?php endif; ?></td>
            <td><div class="hh-actions"><a href="chitiethoadon.php?id=<?php echo (int) $r['MaHoaDon']; ?>">Chi tiết / Thanh toán</a></div></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php else:
    $nam = hhInt(hhGet('nam'));
    $st = hhGet('status', 'all');
    if ($st !== 'all' && !isset(HH_HDON_LABEL[$st])) { $st = 'all'; }
    $years = array();
    foreach ($all as $r) { $years[(int) date('Y', strtotime($r['KyThang']))] = true; }
    krsort($years);
    $ls = array_values(array_filter($all, function ($r) use ($nam, $st) {
        return ($nam === 0 || (int) date('Y', strtotime($r['KyThang'])) === $nam) && ($st === 'all' || $r['TrangThai'] === $st);
    }));
    $page = max(1, hhInt(hhGet('page', '1')));
    $pageSize = 10;
    $totalPages = max(1, (int) ceil(count($ls) / $pageSize));
    $page = min($page, $totalPages);
    $ls = array_slice($ls, ($page - 1) * $pageSize, $pageSize);
    ?>
    <div class="hh-toolbar"><h2>Tất cả hóa đơn</h2>
        <form class="hh-filters" method="get"><input type="hidden" name="tab" value="lichsu">
            <select name="nam"><option value="0">Tất cả năm</option><?php foreach (array_keys($years) as $y): ?><option value="<?php echo $y; ?>" <?php echo $nam === $y ? 'selected' : ''; ?>><?php echo $y; ?></option><?php endforeach; ?></select>
            <select name="status"><option value="all">Tất cả trạng thái</option><?php foreach (HH_HDON_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
            <button type="submit">Lọc</button></form></div>
    <div class="hh-table-wrap">
    <?php if (!$ls): ?><div class="hh-empty">Chưa có hóa đơn nào.</div><?php else: ?>
    <table class="hh-table"><thead><tr><th>Mã</th><th>Kỳ</th><th>Phòng</th><th class="num">Tổng tiền</th><th class="num">Đã trả</th><th>Ngày lập</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php foreach ($ls as $r): ?>
        <tr><td>HDON<?php echo (int) $r['MaHoaDon']; ?></td><td><?php echo date('m/Y', strtotime($r['KyThang'])); ?></td><td><?php echo hhE($r['TenPhong']); ?></td>
            <td class="num"><?php echo hhMoney($r['TongTien']); ?></td><td class="num"><?php echo hhMoney($r['DaThu']); ?></td><td><?php echo hhDate($r['NgayTao']); ?></td>
            <td><?php echo hhBadge(HH_HDON_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HDON_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
            <td><div class="hh-actions"><a href="chitiethoadon.php?id=<?php echo (int) $r['MaHoaDon']; ?>">Chi tiết</a></div></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?></div>
    <?php echo hhPagination($page, $totalPages, array('tab' => 'lichsu', 'nam' => $nam, 'status' => $st));
endif;
hhKhachFooter();
