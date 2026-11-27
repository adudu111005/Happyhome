<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/phong.php';
$id = hhInt(hhGet('id'));
$loaiLabel = array('PhongTro' => 'Phòng trọ', 'SleepBox' => 'Sleep box');
$ttLabel = array('Trong' => 'Còn trống', 'DaCoNguoiO' => 'Đã có người ở', 'DangDonDep' => 'Đang dọn dẹp', 'DangSuaChua' => 'Đang sửa chữa', 'NgungChoThue' => 'Ngừng cho thuê');
$ttClass = array('Trong' => 'green', 'DaCoNguoiO' => 'blue', 'DangDonDep' => 'orange', 'DangSuaChua' => 'red', 'NgungChoThue' => 'gray');

$stmt = $conn->prepare('SELECT * FROM phong WHERE MaPhong = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Phòng đã ngừng cho thuê chỉ hiển thị với người từng thuê phòng đó
$duocXem = false;
if ($room) {
    $duocXem = $room['TrangThai'] !== 'NgungChoThue';
    if (!$duocXem) {
        foreach (hhPhongCuaKhach($conn, $maKhachThue) as $p) {
            if ((int) $p['MaPhong'] === $id) { $duocXem = true; }
        }
    }
}

hhKhachHeader('Chi tiết phòng', 'Thông tin chi tiết và đánh giá của phòng', $self);
if (!$room || !$duocXem) {
    echo '<div class="hh-alert error">Không tìm thấy phòng hoặc phòng không còn được cho thuê.</div><a class="hh-btn secondary" href="' . $self . '">← Quay lại tìm phòng</a>';
    hhKhachFooter();
    exit();
}

$stmt = $conn->prepare('SELECT COALESCE(AVG(SoSao),0) AS tb, COUNT(*) AS n FROM danhgia WHERE MaPhong = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$dg = $stmt->get_result()->fetch_assoc();
$stmt->close();
$stmt = $conn->prepare('SELECT d.SoSao, d.NoiDung, d.NgayDanhGia, kt.HoTen FROM danhgia d JOIN khachthue kt ON kt.MaKhachThue = d.MaKhachThue WHERE d.MaPhong = ? ORDER BY d.NgayDanhGia DESC LIMIT 5');
$stmt->bind_param('i', $id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
// Thông tin liên hệ: quản lý đầu tiên có email / số điện thoại
$lienHe = $conn->query("SELECT Email, SoDienThoai FROM taikhoan WHERE VaiTro = 'QuanLy' AND TrangThai = 'HoatDong' AND (Email IS NOT NULL OR SoDienThoai IS NOT NULL) ORDER BY MaTaiKhoan LIMIT 1")->fetch_assoc();
?>
<div class="hh-heading"><div><h1><?php echo hhE($room['TenPhong']); ?></h1>
    <p><?php echo hhBadge($ttLabel[$room['TrangThai']] ?? $room['TrangThai'], $ttClass[$room['TrangThai']] ?? 'gray'); ?> <?php echo hhE($loaiLabel[$room['LoaiPhong']] ?? ''); ?></p></div>
    <a class="hh-btn secondary" href="javascript:history.back()">← Quay lại</a></div>
<div class="hh-cols"><div>
    <div class="hh-card">
        <div class="hh-room-img" style="border-radius:8px;margin-bottom:18px;height:160px"><?php echo $room['LoaiPhong'] === 'SleepBox' ? '🛏️' : '🏠'; ?></div>
        <div class="hh-detail">
            <div><span>Giá thuê</span><strong style="color:#2563eb;font-size:18px"><?php echo hhMoney($room['GiaThue']); ?> / tháng</strong></div>
            <div><span>Diện tích</span><strong><?php echo $room['DienTich'] !== null ? hhE(rtrim(rtrim($room['DienTich'], '0'), '.')) . ' m²' : 'Chưa cập nhật'; ?></strong></div>
            <div><span>Loại phòng</span><strong><?php echo hhE($loaiLabel[$room['LoaiPhong']] ?? $room['LoaiPhong']); ?></strong></div>
            <div><span>Tình trạng</span><strong><?php echo hhE($ttLabel[$room['TrangThai']] ?? $room['TrangThai']); ?></strong></div>
        </div>
        <div class="hh-note"><strong>Mô tả:</strong><div class="hh-text"><?php echo hhE($room['MoTa'] ?: 'Chưa có mô tả cho phòng này.'); ?></div></div>
    </div>
    <div class="hh-card"><h3>Đánh giá từ khách thuê <?php if ((int) $dg['n']): ?>· <?php echo hhSao((float) $dg['tb']); ?> <?php echo number_format((float) $dg['tb'], 1); ?>/5 (<?php echo (int) $dg['n']; ?> lượt)<?php endif; ?></h3>
        <?php if (!$reviews): ?><div class="hh-empty" style="padding:14px">Phòng này chưa có đánh giá.</div><?php endif; ?>
        <?php foreach ($reviews as $rv): $parts = preg_split('/\s+/', trim($rv['HoTen'])); ?>
            <div style="padding:10px 0;border-top:1px solid #edf0f3"><?php echo hhSao((float) $rv['SoSao']); ?> <strong style="font-size:13px"><?php echo hhE(end($parts)); ?></strong> <span class="hh-sub" style="display:inline"><?php echo hhDate($rv['NgayDanhGia']); ?></span>
                <div class="hh-text" style="margin-top:4px"><?php echo hhE($rv['NoiDung'] ?: ''); ?></div></div>
        <?php endforeach; ?>
    </div>
</div><div>
    <div class="hh-card"><h3>Muốn thuê phòng này?</h3>
        <?php if ($room['TrangThai'] === 'Trong'): ?>
            <p style="line-height:1.6;color:#475467">Phòng đang trống. Vui lòng liên hệ Quản lý để xem phòng và lập hợp đồng.</p>
            <?php if ($lienHe): ?><div class="hh-note"><?php if ($lienHe['SoDienThoai']): ?>📞 <?php echo hhE($lienHe['SoDienThoai']); ?><br><?php endif; ?><?php if ($lienHe['Email']): ?>✉️ <?php echo hhE($lienHe['Email']); ?><?php endif; ?></div><?php endif; ?>
        <?php else: ?>
            <p style="line-height:1.6;color:#475467">Phòng hiện chưa thể cho thuê. Bạn có thể xem các phòng trống khác.</p>
            <p style="margin-top:12px"><a class="hh-btn" href="<?php echo $self; ?>">Tìm phòng khác</a></p>
        <?php endif; ?>
    </div>
</div></div>
<?php hhKhachFooter();
