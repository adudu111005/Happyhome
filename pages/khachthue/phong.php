<?php
require_once __DIR__ . '/../../includes/khachthue.php';

$self = '/HappyHome/pages/khachthue/phong.php';
$loaiLabel = array('PhongTro' => 'Phòng trọ', 'SleepBox' => 'Sleep box');
$search = hhGet('q');
$like = '%' . $search . '%';

$stmt = $conn->prepare(
    "SELECT MaPhong, TenPhong, LoaiPhong, DienTich, GiaThue, MoTa
     FROM phong
     WHERE TrangThai = 'Trong' AND (? = '' OR TenPhong LIKE ?)
     ORDER BY TenPhong"
);
$stmt->bind_param('ss', $search, $like);
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

hhKhachHeader('Tìm kiếm phòng', 'Tìm phòng trọ, sleep box còn trống', $self);
?>
<div class="hh-card">
    <form method="get" class="hh-form">
        <div class="hh-field">
            <label for="q">Tên phòng</label>
            <input id="q" type="search" name="q" value="<?php echo hhE($search); ?>" placeholder="Nhập tên phòng">
        </div>
        <div class="hh-form-actions">
            <button class="hh-btn" type="submit">Tìm phòng</button>
            <?php if ($search !== ''): ?>
                <a class="hh-btn secondary" href="<?php echo $self; ?>">Xóa tìm kiếm</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<p class="hh-help" style="margin:0 0 12px"><?php echo count($rooms); ?> phòng còn trống</p>

<?php if (!$rooms): ?>
    <div class="hh-card">
        <div class="hh-empty">
            <?php echo $search !== '' ? 'Không tìm thấy phòng phù hợp.' : 'Hiện chưa có phòng trống.'; ?>
        </div>
    </div>
<?php else: ?>
    <div class="hh-rooms">
        <?php foreach ($rooms as $room): ?>
            <article class="hh-room">
                <div class="hh-room-img">
                    <?php echo $room['LoaiPhong'] === 'SleepBox' ? '🛏️' : '🏠'; ?>
                </div>
                <div class="hh-room-body">
                    <h3><?php echo hhE($room['TenPhong']); ?></h3>
                    <div class="hh-meta">
                        <?php echo hhE($loaiLabel[$room['LoaiPhong']] ?? $room['LoaiPhong']); ?>
                        ·
                        <?php echo $room['DienTich'] !== null ? hhE(rtrim(rtrim($room['DienTich'], '0'), '.')) . ' m²' : 'Chưa rõ diện tích'; ?>
                    </div>
                    <div class="hh-price"><?php echo hhMoney($room['GiaThue']); ?><span class="hh-meta"> /tháng</span></div>
                    <div class="hh-meta" style="flex:1">
                        <?php echo hhE(mb_strimwidth((string) $room['MoTa'], 0, 90, '…', 'UTF-8')); ?>
                    </div>
                    <a class="hh-btn" href="chitietphong.php?id=<?php echo (int) $room['MaPhong']; ?>">Xem chi tiết</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php hhKhachFooter(); ?>
