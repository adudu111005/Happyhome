<?php
require_once __DIR__ . '/../../includes/khachthue.php';
$self = '/HappyHome/pages/khachthue/hopdong.php';
$stmt = $conn->prepare('SELECT hd.*, p.TenPhong FROM hopdong hd JOIN phong p ON p.MaPhong = hd.MaPhong WHERE hd.MaKhachThue = ? ORDER BY hd.MaHopDong DESC');
$stmt->bind_param('i', $maKhachThue);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
hhKhachHeader('Hợp đồng của tôi', 'Thông tin và thời hạn hợp đồng thuê', $self);
?>
<div class="hh-table-wrap" style="border-top:1px solid #e3e8ee;border-radius:8px">
<?php if (!$rows): ?><div class="hh-empty">Bạn chưa có hợp đồng nào.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã HĐ</th><th>Phòng</th><th>Thời hạn</th><th class="num">Giá thuê</th><th class="num">Tiền cọc</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td>HD<?php echo (int) $r['MaHopDong']; ?></td><td><?php echo hhE($r['TenPhong']); ?></td>
    <td><?php echo hhDate($r['NgayBatDau']); ?> → <?php echo $r['NgayKetThuc'] ? hhDate($r['NgayKetThuc']) : 'Không thời hạn'; ?></td>
    <td class="num"><?php echo hhMoney($r['GiaThue']); ?></td><td class="num"><?php echo hhMoney($r['TienCoc']); ?></td>
    <td><?php echo hhBadge(HH_HD_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HD_CLASS[$r['TrangThai']] ?? 'gray'); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php hhKhachFooter();
