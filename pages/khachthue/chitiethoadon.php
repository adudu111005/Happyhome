<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/chitiethoadon.php';
$id = hhInt(hhGet('id'));

// Chỉ xem được hóa đơn thuộc hợp đồng của chính mình
$loadInvoice = function (int $invId) use ($conn, $maKhachThue) {
    $stmt = $conn->prepare('SELECT h.*, p.TenPhong FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong
        JOIN phong p ON p.MaPhong = hd.MaPhong WHERE h.MaHoaDon = ? AND hd.MaKhachThue = ?');
    $stmt->bind_param('ii', $invId, $maKhachThue);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
};
$tinhCho = function (int $invId) use ($conn) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(SoTien),0) AS s FROM thanhtoan WHERE MaHoaDon = ? AND TrangThai = 'ChoXacNhan'");
    $stmt->bind_param('i', $invId);
    $stmt->execute();
    $s = (float) $stmt->get_result()->fetch_assoc()['s'];
    $stmt->close();
    return $s;
};

$hdon = $loadInvoice($id);

// ---------- Gửi thông tin thanh toán ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hdon) {
    $errors = array();
    $soTien = (float) hhPost('so_tien');
    $pt = hhPost('phuong_thuc');
    $ghiChu = mb_substr(hhPost('ghi_chu'), 0, 255);
    $daThu = hhDaThu($conn, $id);
    $dangCho = $tinhCho($id);
    $conLai = (float) $hdon['TongTien'] - $daThu - $dangCho;

    if (!hhCheckCsrf()) { $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.'; }
    if (!isset(HH_PT_LABEL[$pt])) { $errors[] = 'Vui lòng chọn hình thức thanh toán.'; }
    if ((float) $hdon['TongTien'] - $daThu <= 0) { $errors[] = 'Hóa đơn này đã được thanh toán đủ.'; }
    elseif ($conLai <= 0) { $errors[] = 'Các khoản bạn đã gửi đang chờ quản lý xác nhận, chưa thể gửi thêm.'; }
    elseif ($soTien <= 0) { $errors[] = 'Số tiền phải lớn hơn 0.'; }
    elseif ($soTien > $conLai + 0.001) { $errors[] = 'Số tiền vượt quá số còn phải trả (' . hhMoney($conLai) . ').'; }
    if ($pt === 'ChuyenKhoan' && mb_strlen($ghiChu) < 4) { $errors[] = 'Với chuyển khoản, vui lòng nhập mã giao dịch / nội dung chuyển khoản.'; }

    if ($errors) {
        hhFlash('error', implode(' ', $errors));
    } else {
        $stmt = $conn->prepare("INSERT INTO thanhtoan (MaHoaDon, SoTien, NgayThanhToan, PhuongThuc, GhiChu, TrangThai, NguoiGui) VALUES (?, ?, NOW(), ?, ?, 'ChoXacNhan', 'KhachThue')");
        $stmt->bind_param('idss', $id, $soTien, $pt, $ghiChu);
        $stmt->execute();
        $stmt->close();
        hhFlash('success', 'Đã gửi thông tin thanh toán ' . hhMoney($soTien) . '. Quản lý sẽ kiểm tra và xác nhận.');
    }
    hhRedirect($self . '?id=' . $id);
}

hhKhachHeader('Chi tiết hóa đơn', 'Khoản phải trả và lịch sử thanh toán', '/HappyHome/pages/khachthue/hoadon.php');
if (!$hdon) {
    echo '<div class="hh-alert error">Không tìm thấy hóa đơn.</div><a class="hh-btn secondary" href="hoadon.php">← Quay lại</a>';
    hhKhachFooter();
    exit();
}
$daThu = hhDaThu($conn, $id);
$dangCho = $tinhCho($id);
$conNo = max(0, (float) $hdon['TongTien'] - $daThu);
$conLai = max(0, $conNo - $dangCho);
$stmt = $conn->prepare('SELECT * FROM thanhtoan WHERE MaHoaDon = ? ORDER BY NgayThanhToan DESC, MaThanhToan DESC');
$stmt->bind_param('i', $id);
$stmt->execute();
$pays = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$quaHan = $conNo > 0 && $hdon['HanThanhToan'] && $hdon['HanThanhToan'] < date('Y-m-d');
?>
<div class="hh-heading"><div><h1>Hóa đơn HDON<?php echo (int) $hdon['MaHoaDon']; ?> - tháng <?php echo date('m/Y', strtotime($hdon['KyThang'])); ?></h1>
    <p>Phòng <?php echo hhE($hdon['TenPhong']); ?> · <?php echo hhBadge(HH_HDON_LABEL[$hdon['TrangThai']] ?? $hdon['TrangThai'], HH_HDON_CLASS[$hdon['TrangThai']] ?? 'gray'); ?>
    <?php if ($quaHan): ?><?php echo hhBadge('Quá hạn', 'red'); ?><?php endif; ?></p></div>
    <a class="hh-btn secondary" href="hoadon.php">← Danh sách hóa đơn</a></div>
<div class="hh-cols"><div>
    <div class="hh-card"><h3>Chi tiết khoản phải trả</h3>
        <div class="hh-table-wrap" style="border-top:1px solid #e3e8ee;border-radius:6px"><table class="hh-table" style="min-width:0">
            <tr><td>Tiền phòng</td><td class="num"><?php echo hhMoney($hdon['TienPhong']); ?></td></tr>
            <tr><td>Tiền điện</td><td class="num"><?php echo hhMoney($hdon['TienDien']); ?></td></tr>
            <tr><td>Tiền nước</td><td class="num"><?php echo hhMoney($hdon['TienNuoc']); ?></td></tr>
            <tr><td>Dịch vụ khác</td><td class="num"><?php echo hhMoney($hdon['TienDichVu']); ?></td></tr>
            <tr><td class="hh-strong">Tổng cộng</td><td class="num hh-strong"><?php echo hhMoney($hdon['TongTien']); ?></td></tr>
            <tr><td>Đã thanh toán</td><td class="num"><?php echo hhMoney($daThu); ?></td></tr>
            <tr><td class="hh-strong">Còn phải trả</td><td class="num hh-strong" style="color:#b42318"><?php echo hhMoney($conNo); ?></td></tr>
        </table></div>
        <p class="hh-help" style="margin-top:10px">Hạn thanh toán: <strong><?php echo hhDate($hdon['HanThanhToan']); ?></strong> · Ngày lập: <?php echo hhDate($hdon['NgayTao']); ?></p></div>
    <div class="hh-card"><h3>Lịch sử thanh toán</h3>
        <?php if (!$pays): ?><div class="hh-empty" style="padding:14px">Chưa có giao dịch nào.</div><?php else: ?>
        <div class="hh-table-wrap" style="border-top:1px solid #e3e8ee;border-radius:6px"><table class="hh-table"><thead><tr><th>Ngày</th><th class="num">Số tiền</th><th>Hình thức</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead><tbody>
        <?php foreach ($pays as $p): ?><tr><td><?php echo hhDate($p['NgayThanhToan'], 'd/m/Y H:i'); ?></td><td class="num"><?php echo hhMoney($p['SoTien']); ?></td>
            <td><?php echo hhE(HH_PT_LABEL[$p['PhuongThuc']] ?? $p['PhuongThuc']); ?></td>
            <td><?php echo hhBadge(HH_TT_LABEL[$p['TrangThai']] ?? $p['TrangThai'], HH_TT_CLASS[$p['TrangThai']] ?? 'gray'); ?></td>
            <td><?php echo hhE($p['TrangThai'] === 'TuChoi' ? 'Lý do từ chối: ' . $p['LyDoTuChoi'] : $p['GhiChu']); ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?></div>
</div><div>
    <div class="hh-card"><h3>Gửi thông tin thanh toán</h3>
    <?php if ($conNo <= 0): ?><p style="color:#21834a">✓ Hóa đơn đã được thanh toán đủ.</p>
    <?php elseif ($conLai <= 0): ?><p style="color:#a35f00;line-height:1.6">Bạn đã gửi <?php echo hhMoney($dangCho); ?> đang chờ quản lý xác nhận. Vui lòng đợi kết quả.</p>
    <?php else: ?>
        <?php if ($dangCho > 0): ?><p class="hh-help" style="margin-bottom:10px">Đang chờ xác nhận: <?php echo hhMoney($dangCho); ?></p><?php endif; ?>
        <form method="post" class="hh-form" style="grid-template-columns:1fr"><?php echo hhCsrfField(); ?>
            <div class="hh-field"><label>Số tiền (đ) *</label><input type="number" name="so_tien" min="1" max="<?php echo (int) ceil($conLai); ?>" value="<?php echo (int) round($conLai); ?>" required>
                <span class="hh-help">Có thể thanh toán một phần. Tối đa <?php echo hhMoney($conLai); ?>.</span></div>
            <div class="hh-field"><label>Hình thức *</label><select name="phuong_thuc" id="pt"><?php foreach (HH_PT_LABEL as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select></div>
            <div class="hh-field"><label id="ghichu-label">Ghi chú</label><input type="text" name="ghi_chu" maxlength="255" placeholder="Mã giao dịch / nội dung chuyển khoản"></div>
            <div class="hh-form-actions"><button class="hh-btn" type="submit">Gửi cho quản lý</button></div>
        </form>
        <p class="hh-note">Khoản thanh toán chỉ được tính vào hóa đơn sau khi quản lý xác nhận đã nhận tiền.</p>
    <?php endif; ?></div>
</div></div>
<?php hhKhachFooter();
