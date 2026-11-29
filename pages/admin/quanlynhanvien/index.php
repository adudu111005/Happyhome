<?php
require_once __DIR__ . '/../../../includes/admin.php';

$search = hhGet('q');
$like = '%' . $search . '%';
$sql = "SELECT nv.MaNhanVien, nv.HoTen, nv.ChucVu AS BoPhan, nv.NgayVaoLam,
            nv.SoDienThoai, nv.Email, COALESCE(tk.TrangThai, nv.TrangThai) AS TrangThai
        FROM nhanvien nv
        LEFT JOIN taikhoan tk ON tk.MaNhanVien = nv.MaNhanVien
        WHERE (? = '' OR nv.HoTen LIKE ? OR nv.SoDienThoai LIKE ?)
        ORDER BY nv.HoTen";

$stmt = $conn->prepare($sql);
$stmt->bind_param('sss', $search, $like, $like);
$stmt->execute();
$employees = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

hhAdminHeader('Nhân viên', 'Danh sách nhân viên', 'Nhân viên');
?>
<div class="hh-heading">
    <div>
        <h1>Quản lý nhân viên</h1>
        <p>Danh sách nhân viên và thông tin liên hệ.</p>
    </div>
    <a class="hh-btn" href="thongtin.php">＋ Thêm nhân viên</a>
</div>

<div class="hh-toolbar">
    <h2>Nhân viên</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($search); ?>" placeholder="Tìm tên hoặc số điện thoại">
        <button type="submit">Tìm kiếm</button>
        <?php if ($search !== ''): ?>
            <a class="hh-reset" href="index.php">Xóa tìm kiếm</a>
        <?php endif; ?>
    </form>
</div>

<div class="hh-table-wrap">
    <?php if (!$employees): ?>
        <div class="hh-empty">Chưa có nhân viên phù hợp.</div>
    <?php else: ?>
        <table class="hh-table">
            <thead>
                <tr>
                    <th>Nhân viên</th>
                    <th>Bộ phận</th>
                    <th>Số điện thoại</th>
                    <th>Email</th>
                    <th>Ngày vào làm</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $employee): ?>
                    <?php
                    $isActive = in_array($employee['TrangThai'], array('HoatDong', 'DangLam'), true);
                    $department = $employee['BoPhan'] === 'KyThuat' ? 'Kỹ thuật' : 'Vệ sinh';
                    ?>
                    <tr>
                        <td>
                            <span class="hh-strong"><?php echo hhE($employee['HoTen']); ?></span>
                            <span class="hh-sub">Mã nhân viên: <?php echo (int) $employee['MaNhanVien']; ?></span>
                        </td>
                        <td><?php echo hhE($department); ?></td>
                        <td><?php echo hhE($employee['SoDienThoai'] ?: '—'); ?></td>
                        <td><?php echo hhE($employee['Email'] ?: '—'); ?></td>
                        <td><?php echo hhDate($employee['NgayVaoLam']); ?></td>
                        <td><?php echo hhBadge($isActive ? 'Đang làm việc' : 'Đã nghỉ hoặc khóa', $isActive ? 'green' : 'gray'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php hhAdminFooter(); ?>