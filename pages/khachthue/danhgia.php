<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/danhgia.php';
$phongCuaToi = hhPhongCuaKhach($conn, $maKhachThue);
$errors = array();
$form = array('Loai' => 'Phong', 'MaPhong' => '', 'SoSao' => '', 'NoiDung' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array('Loai' => hhPost('Loai'), 'MaPhong' => hhPost('MaPhong'), 'SoSao' => hhPost('SoSao'), 'NoiDung' => mb_substr(hhPost('NoiDung'), 0, 1000));
    $sao = hhInt($form['SoSao']);
    $maPhong = hhInt($form['MaPhong']);
    if (!hhCheckCsrf()) { $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.'; }
    if (!in_array($form['Loai'], array('Phong', 'DichVu'), true)) { $errors[] = 'Đối tượng đánh giá không hợp lệ.'; }
    if ($sao < 1 || $sao > 5) { $errors[] = 'Vui lòng chọn số sao từ 1 đến 5.'; }
    if ($form['Loai'] === 'Phong') {
        // Chỉ được đánh giá phòng mình đang hoặc đã thuê
        $hopLe = false;
        foreach ($phongCuaToi as $p) { if ((int) $p['MaPhong'] === $maPhong) { $hopLe = true; } }
        if (!$hopLe) { $errors[] = 'Bạn chỉ có thể đánh giá phòng mình đang hoặc đã thuê.'; }
    } else {
        $maPhong = 0;
    }
    if (!$errors) {
        $loai = $form['Loai'];
        $mp = $maPhong ?: null;
        $nd = $form['NoiDung'];
        if ($loai === 'Phong') { // mỗi phòng một đánh giá: gửi lại sẽ cập nhật
            $stmt = $conn->prepare("SELECT MaDanhGia FROM danhgia WHERE MaKhachThue = ? AND MaPhong = ? AND LoaiDanhGia = 'Phong'");
            $stmt->bind_param('ii', $maKhachThue, $maPhong);
            $stmt->execute();
            $old = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else { $old = null; }
        if ($old) {
            $oid = (int) $old['MaDanhGia'];
            $stmt = $conn->prepare('UPDATE danhgia SET SoSao = ?, NoiDung = ?, NgayDanhGia = NOW() WHERE MaDanhGia = ?');
            $stmt->bind_param('isi', $sao, $nd, $oid);
            $msg = 'Đã cập nhật đánh giá của bạn cho phòng này.';
        } else {
            $stmt = $conn->prepare('INSERT INTO danhgia (MaKhachThue, SoSao, NoiDung, MaPhong, LoaiDanhGia) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('iisis', $maKhachThue, $sao, $nd, $mp, $loai);
            $msg = 'Cảm ơn bạn đã gửi đánh giá!';
        }
        $stmt->execute();
        $stmt->close();
        hhFlash('success', $msg);
        hhRedirect($self);
    }
}

$stmt = $conn->prepare('SELECT d.*, p.TenPhong FROM danhgia d LEFT JOIN phong p ON p.MaPhong = d.MaPhong WHERE d.MaKhachThue = ? ORDER BY d.NgayDanhGia DESC');
$stmt->bind_param('i', $maKhachThue);
$stmt->execute();
$mine = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

hhKhachHeader('Đánh giá phòng, dịch vụ', 'Chia sẻ trải nghiệm để HappyHome phục vụ tốt hơn', $self);
hhErrors($errors);
?>
<div class="hh-cols"><div>
    <div class="hh-card"><h3>Gửi đánh giá</h3>
        <form method="post" class="hh-form" id="f">
            <?php echo hhCsrfField(); ?>
            <div class="hh-field"><label>Đánh giá về *</label><select name="Loai" id="loai"><option value="Phong" <?php echo $form['Loai'] === 'Phong' ? 'selected' : ''; ?>>Phòng đang / đã thuê</option><option value="DichVu" <?php echo $form['Loai'] === 'DichVu' ? 'selected' : ''; ?>>Dịch vụ chung (quản lý, vệ sinh, kỹ thuật)</option></select></div>
            <div class="hh-field" id="phong-box"><label>Phòng *</label><select name="MaPhong"><option value="">-- Chọn phòng --</option>
                <?php foreach ($phongCuaToi as $p): ?><option value="<?php echo (int) $p['MaPhong']; ?>" <?php echo (string) $p['MaPhong'] === $form['MaPhong'] ? 'selected' : ''; ?>><?php echo hhE($p['TenPhong']); ?></option><?php endforeach; ?></select>
                <?php if (!$phongCuaToi): ?><span class="hh-help">Bạn chưa có hợp đồng thuê phòng nên chỉ có thể đánh giá dịch vụ.</span><?php endif; ?></div>
            <div class="hh-field full"><label>Số sao *</label>
                <div style="display:flex;gap:14px;flex-wrap:wrap"><?php for ($i = 5; $i >= 1; $i--): ?><label style="font-weight:400"><input type="radio" name="SoSao" value="<?php echo $i; ?>" <?php echo (int) $form['SoSao'] === $i ? 'checked' : ''; ?> style="width:auto;min-height:0"> <?php echo str_repeat('★', $i); ?> (<?php echo $i; ?>)</label><?php endfor; ?></div></div>
            <div class="hh-field full"><label>Nhận xét</label><textarea name="NoiDung" maxlength="1000" placeholder="Bạn thấy phòng / dịch vụ thế nào?"><?php echo hhE($form['NoiDung']); ?></textarea></div>
            <div class="hh-form-actions"><button class="hh-btn" type="submit">Gửi đánh giá</button></div>
        </form></div>
</div><div>
    <div class="hh-card"><h3>Đánh giá của tôi</h3>
        <?php if (!$mine): ?><div class="hh-empty" style="padding:14px">Bạn chưa đánh giá lần nào.</div><?php endif; ?>
        <?php foreach ($mine as $d): ?><div style="padding:10px 0;border-top:1px solid #edf0f3"><?php echo hhSao((float) $d['SoSao']); ?> <strong style="font-size:13px"><?php echo $d['MaPhong'] ? 'Phòng ' . hhE($d['TenPhong']) : 'Dịch vụ'; ?></strong>
            <span class="hh-sub" style="display:inline"><?php echo hhDate($d['NgayDanhGia']); ?></span><div class="hh-text"><?php echo hhE($d['NoiDung']); ?></div></div><?php endforeach; ?></div>
</div></div>
<script>
const loai = document.getElementById('loai'), box = document.getElementById('phong-box');
function t() { box.style.display = loai.value === 'Phong' ? '' : 'none'; } loai.addEventListener('change', t); t();
</script>
<?php hhKhachFooter();
