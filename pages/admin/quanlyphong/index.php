<?php
require_once __DIR__ . '/_common.php';

// ---------- Xử lý POST: ngừng cho thuê / mở lại cho thuê ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $postString('action');
    $id = filter_var($postString('id'), FILTER_VALIDATE_INT);
    $id = ($id === false || $id < 1) ? 0 : (int) $id;

    if (!$checkCsrf()) {
        $setMessage('error', 'Phiên làm việc không hợp lệ. Vui lòng thử lại.');
    } elseif ($id === 0 || !in_array($action, array('stop', 'reopen'), true)) {
        $setMessage('error', 'Yêu cầu không hợp lệ.');
    } else {
        try {
            $stmt = $conn->prepare('SELECT TenPhong, TrangThai FROM phong WHERE MaPhong = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $room = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$room) {
                $setMessage('error', 'Không tìm thấy phòng.');
            } elseif ($action === 'stop') {
                if ($room['TrangThai'] === 'NgungChoThue') {
                    $setMessage('warning', 'Phòng ' . $room['TenPhong'] . ' đã ngừng cho thuê từ trước.');
                } elseif ($room['TrangThai'] === 'DaCoNguoiO' || $countActiveContracts($id) > 0) {
                    $setMessage('error', 'Không thể ngừng cho thuê phòng ' . $room['TenPhong'] . ' vì đang có người ở hoặc còn hợp đồng chưa kết thúc.');
                } else {
                    $stmt = $conn->prepare("UPDATE phong SET TrangThai = 'NgungChoThue' WHERE MaPhong = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $setMessage('success', 'Đã ngừng cho thuê phòng ' . $room['TenPhong'] . '. Lịch sử hợp đồng, hóa đơn vẫn được giữ nguyên.');
                }
            } else { // reopen
                if ($room['TrangThai'] !== 'NgungChoThue') {
                    $setMessage('warning', 'Phòng ' . $room['TenPhong'] . ' đang không ở trạng thái ngừng cho thuê.');
                } else {
                    $stmt = $conn->prepare("UPDATE phong SET TrangThai = 'Trong' WHERE MaPhong = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    $setMessage('success', 'Đã mở lại cho thuê phòng ' . $room['TenPhong'] . '.');
                }
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Lỗi cập nhật trạng thái phòng: ' . $e->getMessage());
            $setMessage('error', 'Có lỗi xảy ra, vui lòng thử lại sau.');
        }
    }

    header('Location: /HappyHome/pages/admin/quanlyphong/index.php');
    exit();
}

// ---------- Tìm kiếm và tải danh sách ----------
$search = trim(isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '');
$rooms = array();
$loadError = false;

try {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare(
        "SELECT MaPhong, TenPhong, LoaiPhong, DienTich, GiaThue, MoTa, TrangThai
         FROM phong
         WHERE TenPhong LIKE ?
         ORDER BY (TrangThai = 'NgungChoThue'), TenPhong"
    );
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) {
        $rooms[] = $r;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log('Không thể tải danh sách phòng: ' . $e->getMessage());
    $loadError = true;
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý phòng - HappyHome</title>
    <link rel="stylesheet" href="/HappyHome/assets/css/app.css">
    <style><?php echo $roomCss; ?></style>
</head>
<body>
<div class="container">
    <aside class="sidebar">
        <div class="logo">Happy<span>Home.</span></div>
        <p class="menu-title">MENU CHÍNH</p>
        <nav>
            <?php foreach ($menu as $item): ?>
                <a href="<?php echo $escape($item['url']); ?>"
                   class="<?php echo $item['name'] === 'Quản lý phòng' ? 'active' : ''; ?>">
                    <span><?php echo $escape($item['icon']); ?></span>
                    <?php echo $escape($item['name']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <a href="/HappyHome/auth/logout.php" class="logout">🚪 Đăng xuất</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h2>Quản lý phòng</h2>
                <p>Quản lý phòng trọ, sleep box và tình trạng phòng</p>
            </div>
            <div class="user-info">
                <div class="avatar">👤</div>
                <div>
                    <strong><?php echo $escape($tenDangNhap); ?></strong>
                    <p><?php echo $escape($vaiTro === 'Admin' ? 'Admin' : 'Quản lý'); ?></p>
                </div>
            </div>
        </header>

        <section class="room-page">
            <div class="room-heading">
                <div>
                    <h1>Danh sách phòng</h1>
                    <p>Thêm mới, chỉnh sửa thông tin, cập nhật tình trạng hoặc ngừng cho thuê.</p>
                </div>
                <a class="room-button" href="thongtin.php?action=create">＋ Thêm phòng / sleep box</a>
            </div>

            <?php if (is_array($message) && isset($message['text'])): ?>
                <?php $alertType = in_array($message['type'], array('success', 'error', 'warning'), true) ? $message['type'] : 'warning'; ?>
                <div class="room-alert <?php echo $alertType; ?>"><?php echo $escape($message['text']); ?></div>
            <?php endif; ?>

            <div class="room-toolbar">
                <h2>Tất cả phòng</h2>
                <form class="room-filters" method="get" action="index.php">
                    <input type="search" name="q" value="<?php echo $escape($search); ?>" placeholder="Tìm tên phòng" aria-label="Tìm phòng">
                    <button type="submit">Tìm kiếm</button>
                    <?php if ($search !== ''): ?><a class="room-reset" href="index.php">Xóa tìm kiếm</a><?php endif; ?>
                </form>
            </div>

            <div class="room-table-wrap">
                <?php if ($loadError): ?>
                    <div class="room-error">Không thể tải danh sách phòng. Vui lòng thử lại sau.</div>
                <?php elseif (count($rooms) === 0): ?>
                    <div class="room-empty"><?php echo $search !== '' ? 'Không tìm thấy phòng phù hợp.' : 'Chưa có phòng nào. Hãy bấm “Thêm phòng / sleep box” để bắt đầu.'; ?></div>
                <?php else: ?>
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th>Phòng</th>
                                <th>Loại</th>
                                <th>Diện tích</th>
                                <th>Giá thuê / tháng</th>
                                <th>Mô tả</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <?php
                                $roomId = (int) $room['MaPhong'];
                                $isStopped = $room['TrangThai'] === 'NgungChoThue';
                                ?>
                                <tr class="<?php echo $isStopped ? 'is-stopped' : ''; ?>">
                                    <td>
                                        <span class="room-name"><?php echo $escape($room['TenPhong']); ?></span>
                                        <span class="room-id">Mã phòng: <?php echo $roomId; ?></span>
                                    </td>
                                    <td><?php echo $escape(isset($loaiPhongLabels[$room['LoaiPhong']]) ? $loaiPhongLabels[$room['LoaiPhong']] : $room['LoaiPhong']); ?></td>
                                    <td><?php echo $room['DienTich'] !== null ? $escape(rtrim(rtrim($room['DienTich'], '0'), '.')) . ' m²' : '—'; ?></td>
                                    <td><?php echo number_format((float) $room['GiaThue'], 0, ',', '.'); ?> đ</td>
                                    <td><div class="room-desc" title="<?php echo $escape($room['MoTa']); ?>"><?php echo $room['MoTa'] !== null && $room['MoTa'] !== '' ? $escape($room['MoTa']) : '—'; ?></div></td>
                                    <td>
                                        <span class="room-status <?php echo $escape(isset($trangThaiClass[$room['TrangThai']]) ? $trangThaiClass[$room['TrangThai']] : ''); ?>">
                                            <?php echo $escape(isset($trangThaiLabels[$room['TrangThai']]) ? $trangThaiLabels[$room['TrangThai']] : $room['TrangThai']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="room-actions">
                                            <a href="thongtin.php?action=edit&amp;id=<?php echo $roomId; ?>">Sửa</a>
                                            <?php if ($isStopped): ?>
                                                <form method="post" action="index.php" data-confirm="Mở lại cho thuê phòng này?">
                                                    <input type="hidden" name="action" value="reopen">
                                                    <input type="hidden" name="id" value="<?php echo $roomId; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $escape($csrfToken); ?>">
                                                    <button type="submit">Mở lại</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="post" action="index.php" data-confirm="Ngừng cho thuê phòng này? Lịch sử hợp đồng và hóa đơn vẫn được giữ lại.">
                                                    <input type="hidden" name="action" value="stop">
                                                    <input type="hidden" name="id" value="<?php echo $roomId; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $escape($csrfToken); ?>">
                                                    <button class="room-danger" type="submit">Ngừng cho thuê</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

        </section>

        <footer>© 2026 HappyHome - Hệ thống quản lý nhà trọ</footer>
    </main>
</div>
    <script src="/HappyHome/assets/js/script.js" defer></script>
</body>
</html>
