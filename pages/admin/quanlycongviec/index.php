<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlycongviec/index.php';
$tab = hhGet('tab', 'all');
if (!in_array($tab, array('all', 'verify'), true)) {
    $tab = 'all';
}

$q = hhGet('q');
$like = '%' . $q . '%';
$verifyOnly = $tab === 'verify' ? 1 : 0;

$stmt = $conn->prepare(
    "SELECT cv.*, nv.HoTen AS TenNV, nv.ChucVu AS LoaiNhanVien, p.TenPhong
     FROM congviec cv
     JOIN nhanvien nv ON nv.MaNhanVien = cv.MaNhanVien
     LEFT JOIN phong p ON p.MaPhong = cv.MaPhong
     WHERE (? = '' OR cv.TenCongViec LIKE ? OR p.TenPhong LIKE ?)
       AND (? = 0 OR (cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 0))
     ORDER BY (cv.TrangThai = 'HoanThanh' AND cv.DaXacNhan = 0) DESC,
        cv.NgayGiao DESC, cv.MaCongViec DESC"
);
$stmt->bind_param('sssi', $q, $like, $like, $verifyOnly);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

hhAdminHeader('Công việc', 'Giao việc, theo dõi và xác nhận kết quả của nhân viên', 'Công việc');
?>
<div class="hh-heading">
    <div>
        <h1>Quản lý công việc</h1>
        <p>Tạo công việc, phân công cho nhân viên kỹ thuật / vệ sinh và kiểm tra kết quả.</p>
    </div>
    <div style="display:flex;gap:10px">
        <a class="hh-btn secondary" href="lichsu.php">Lịch sử công việc</a>
        <a class="hh-btn" href="chitiet.php?action=create">＋ Tạo công việc</a>
    </div>
</div>

<div class="hh-tabs">
    <a class="<?php echo $tab === 'all' ? 'active' : ''; ?>" href="<?php echo $self; ?>">
        Tất cả công việc
    </a>
    <a class="<?php echo $tab === 'verify' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=verify">
        Chờ xác nhận kết quả
    </a>
</div>

<div class="hh-toolbar">
    <h2><?php echo $tab === 'verify' ? 'Công việc nhân viên đã báo hoàn thành' : 'Tất cả công việc'; ?></h2>
    <form class="hh-filters" method="get">
        <input type="hidden" name="tab" value="<?php echo hhE($tab); ?>">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm tên công việc, phòng">
        <button type="submit">Tìm kiếm</button>
        <?php if ($q !== ''): ?>
            <a class="hh-reset" href="<?php echo $self . ($tab === 'verify' ? '?tab=verify' : ''); ?>">
                Xóa tìm kiếm
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="hh-table-wrap">
    <?php if (!$rows): ?>
        <div class="hh-empty">Không có công việc phù hợp.</div>
    <?php else: ?>
        <table class="hh-table">
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Công việc</th>
                    <th>Phòng</th>
                    <th>Nhân viên</th>
                    <th>Hạn</th>
                    <th>Ưu tiên</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row):
                    $isOverdue = in_array($row['TrangThai'], array('ChoXuLy', 'DangXuLy'), true)
                        && $row['HanHoanThanh']
                        && $row['HanHoanThanh'] < date('Y-m-d H:i:s');
                    $isWaitingForVerification = $row['TrangThai'] === 'HoanThanh'
                        && (int) $row['DaXacNhan'] === 0;
                ?>
                    <tr>
                        <td>CV<?php echo (int) $row['MaCongViec']; ?></td>
                        <td>
                            <span class="hh-strong"><?php echo hhE($row['TenCongViec']); ?></span>
                            <span class="hh-sub">Giao ngày <?php echo hhDate($row['NgayGiao']); ?></span>
                        </td>
                        <td><?php echo hhE($row['TenPhong'] ?: 'Khu vực chung'); ?></td>
                        <td>
                            <?php echo hhE($row['TenNV']); ?>
                            <span class="hh-sub"><?php echo HH_BOPHAN[$row['LoaiNhanVien']] ?? ''; ?></span>
                        </td>
                        <td>
                            <?php echo hhDate($row['HanHoanThanh'], 'd/m/Y H:i'); ?>
                            <?php if ($isOverdue): ?>
                                <?php echo hhBadge('Quá hạn', 'red'); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo hhE($row['MucDoUuTien'] ?: 'Bình thường'); ?></td>
                        <td>
                            <?php
                            echo hhBadge(
                                HH_CV_LABEL[$row['TrangThai']] ?? $row['TrangThai'],
                                HH_CV_CLASS[$row['TrangThai']] ?? 'gray'
                            );
                            ?>
                            <?php if ($isWaitingForVerification): ?>
                                <span class="hh-sub" style="color:#a35f00">Chờ bạn xác nhận</span>
                            <?php elseif ($row['TrangThai'] === 'HoanThanh'): ?>
                                <span class="hh-sub" style="color:#21834a">Đã xác nhận</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="hh-actions">
                                <a href="chitiet.php?id=<?php echo (int) $row['MaCongViec']; ?>">
                                    <?php echo $isWaitingForVerification ? 'Kiểm tra' : 'Xem'; ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php hhAdminFooter(); ?>
