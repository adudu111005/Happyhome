<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/hoadon.php';
$tab = hhGet('tab', 'conno');
if (!in_array($tab, array('conno', 'lichsu'), true)) { $tab = 'conno'; }
// Hóa đơn của khách thuê hiện tại (kèm số đã thanh toán đã xác nhận và số đang chờ xác nhận)
$base = "SELECT h.*,
        STR_TO_DATE(CONCAT(h.Nam, '-', LPAD(h.Thang, 2, '0'), '-01'), '%Y-%m-%d') AS KyThang,
        h.NgayLap AS NgayTao, p.TenPhong,
        COALESCE((SELECT SUM(t.SoTien) FROM thanhtoan t WHERE t.MaHoaDon = h.MaHoaDon AND t.TrangThai = 'DaXacNhan'), 0) AS DaThu,
        COALESCE((SELECT SUM(t.SoTien) FROM thanhtoan t WHERE t.MaHoaDon = h.MaHoaDon AND t.TrangThai = 'ChoXacNhan'), 0) AS DangCho
    FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong JOIN phong p ON p.MaPhong = hd.MaPhong
    WHERE hd.MaKhachThue = ?";

// Tải hóa đơn và lịch sử thanh toán của khách thuê hiện tại.
$stmt = $conn->prepare($base . " ORDER BY h.Nam DESC, h.Thang DESC, h.MaHoaDon DESC");
$stmt->bind_param('i', $maKhachThue);
$stmt->execute();
$all = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$homNay = date('Y-m-d');

hhKhachHeader('Hóa đơn và thanh toán', 'Xem hóa đơn, công nợ và lịch sử thanh toán', $self);
?>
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
    ?>
    <div class="hh-toolbar"><h2>Tất cả hóa đơn</h2></div>
    <div class="hh-table-wrap">
    <?php if (!$all): ?><div class="hh-empty">Chưa có hóa đơn nào.</div><?php else: ?>
    <table class="hh-table"><thead><tr><th>Mã</th><th>Kỳ</th><th>Phòng</th><th class="num">Tổng tiền</th><th class="num">Đã trả</th><th>Ngày lập</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php foreach ($all as $r): ?>
        <tr><td>HDON<?php echo (int) $r['MaHoaDon']; ?></td><td><?php echo date('m/Y', strtotime($r['KyThang'])); ?></td><td><?php echo hhE($r['TenPhong']); ?></td>
            <td class="num"><?php echo hhMoney($r['TongTien']); ?></td><td class="num"><?php echo hhMoney($r['DaThu']); ?></td><td><?php echo hhDate($r['NgayTao']); ?></td>
            <td><?php echo hhBadge(HH_HDON_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HDON_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
            <td><div class="hh-actions"><a href="chitiethoadon.php?id=<?php echo (int) $r['MaHoaDon']; ?>">Chi tiết</a></div></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php endif; ?>
<?php hhKhachFooter(); ?>
