<?php
require_once __DIR__ . '/../../../includes/admin.php';
require_once __DIR__ . '/../../../includes/congviec.php';

$self = '/HappyHome/pages/admin/quanlycongviec/chitiet.php';
$list = '/HappyHome/pages/admin/quanlycongviec/index.php';
$id = hhInt(hhGet('id'));
$isCreate = hhGet('action') === 'create' || (!$id && $_SERVER['REQUEST_METHOD'] === 'POST' && hhPost('action') === 'create');
$errors = array();

$loadTask = function (int $taskId) use ($conn) {
    $stmt = $conn->prepare('SELECT cv.*, nv.HoTen AS TenNV, nv.LoaiNhanVien, p.TenPhong FROM congviec cv
        JOIN nhanvien nv ON nv.MaNhanVien = cv.MaNhanVien LEFT JOIN phong p ON p.MaPhong = cv.MaPhong WHERE cv.MaCongViec = ?');
    $stmt->bind_param('i', $taskId);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
};

$rooms = $conn->query('SELECT MaPhong, TenPhong FROM phong ORDER BY TenPhong')->fetch_all(MYSQLI_ASSOC);
$staff = hhNhanVienHoatDong($conn);
$form = array('TenCongViec' => '', 'MoTa' => '', 'BoPhan' => '', 'MaNhanVien' => '', 'MaPhong' => hhGet('phong'), 'Han' => '', 'UuTien' => 'Bình thường');

$task = $id ? $loadTask($id) : null;
if ($task && !$isCreate) {
    $form = array('TenCongViec' => $task['TenCongViec'], 'MoTa' => (string) $task['MoTa'], 'BoPhan' => $task['LoaiNhanVien'],
        'MaNhanVien' => (string) $task['MaNhanVien'], 'MaPhong' => (string) $task['MaPhong'],
        'Han' => $task['HanHoanThanh'] ? date('Y-m-d\TH:i', strtotime($task['HanHoanThanh'])) : '', 'UuTien' => $task['MucDoUuTien'] ?: 'Bình thường');
}

// ---------- POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = hhPost('action');
    if (!hhCheckCsrf()) {
        $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
    } elseif (in_array($do, array('create', 'update'), true)) {
        $form = array('TenCongViec' => hhPost('TenCongViec'), 'MoTa' => hhPost('MoTa'), 'BoPhan' => hhPost('BoPhan'),
            'MaNhanVien' => hhPost('MaNhanVien'), 'MaPhong' => hhPost('MaPhong'), 'Han' => hhPost('Han'), 'UuTien' => hhPost('UuTien'));
        $maNV = hhInt($form['MaNhanVien']);
        $maPhong = hhInt($form['MaPhong']) ?: null;
        $han = hhParseDatetimeLocal($form['Han']);

        if ($form['TenCongViec'] === '' || mb_strlen($form['TenCongViec']) > 150) { $errors[] = 'Tên công việc là bắt buộc và tối đa 150 ký tự.'; }
        if ($han === false) { $errors[] = 'Hạn hoàn thành không hợp lệ.'; }
        elseif ($han !== null && $do === 'create' && $han < date('Y-m-d H:i:s')) { $errors[] = 'Hạn hoàn thành phải sau thời điểm hiện tại.'; }
        if (!in_array($form['UuTien'], HH_UT_LIST, true)) { $errors[] = 'Mức độ ưu tiên không hợp lệ.'; }
        if ($maPhong) {
            $stmt = $conn->prepare('SELECT 1 FROM phong WHERE MaPhong = ?');
            $stmt->bind_param('i', $maPhong);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) { $errors[] = 'Phòng được chọn không tồn tại.'; }
            $stmt->close();
        }
        $loi = hhKiemTraPhanCong($conn, $maNV, $form['BoPhan']);
        if ($loi) { $errors[] = $loi; }

        if ($do === 'update') {
            if (!$task) { $errors[] = 'Không tìm thấy công việc.'; }
            elseif (in_array($task['TrangThai'], array('HoanThanh', 'DaHuy'), true)) { $errors[] = 'Công việc đã hoàn thành hoặc đã hủy nên không thể điều chỉnh.'; }
        }

        if (!$errors) {
            if ($do === 'create') {
                $newId = hhTaoCongViec($conn, $maNV, $maPhong, $form['TenCongViec'], $form['MoTa'], $han, $form['UuTien']);
                hhFlash('success', 'Đã tạo công việc CV' . $newId . ' và phân công cho nhân viên.');
                hhRedirect($self . '?id=' . $newId);
            }
            $stmt = $conn->prepare('UPDATE congviec SET MaNhanVien = ?, MaPhong = ?, TenCongViec = ?, MoTa = ?, HanHoanThanh = ?, MucDoUuTien = ? WHERE MaCongViec = ?');
            $stmt->bind_param('iissssi', $maNV, $maPhong, $form['TenCongViec'], $form['MoTa'], $han, $form['UuTien'], $id);
            $stmt->execute();
            $stmt->close();
            hhFlash('success', 'Đã cập nhật công việc.');
            hhRedirect($self . '?id=' . $id);
        }
        $isCreate = $do === 'create';
    } elseif (in_array($do, array('confirm', 'redo', 'cancel'), true)) {
        $nhanXet = mb_substr(hhPost('nhan_xet'), 0, 1000);
        if (!$task) {
            $errors[] = 'Không tìm thấy công việc.';
        } elseif ($do === 'confirm' || $do === 'redo') {
            if ($task['TrangThai'] !== 'HoanThanh' || (int) $task['DaXacNhan'] === 1) {
                $errors[] = 'Công việc này không ở trạng thái chờ xác nhận kết quả.';
            } elseif ($do === 'redo' && $nhanXet === '') {
                $errors[] = 'Vui lòng ghi rõ lý do / yêu cầu khi trả lại công việc.';
            } elseif ($do === 'confirm') {
                $stmt = $conn->prepare('UPDATE congviec SET DaXacNhan = 1, NgayXacNhan = NOW(), NhanXetQuanLy = ? WHERE MaCongViec = ?');
                $stmt->bind_param('si', $nhanXet, $id);
                $stmt->execute();
                $stmt->close();
                // Công việc phát sinh từ phản hồi của khách thuê -> đánh dấu phản hồi đã xử lý
                if (!empty($task['MaKienNghi'])) {
                    $kn = (int) $task['MaKienNghi'];
                    $stmt = $conn->prepare("UPDATE kiennghi SET TrangThai = 'DaXuLy', NgayPhanHoi = COALESCE(NgayPhanHoi, NOW()),
                        PhanHoi = COALESCE(NULLIF(PhanHoi, ''), 'Sự việc đã được nhân viên xử lý xong.') WHERE MaKienNghi = ? AND TrangThai = 'DangXuLy'");
                    $stmt->bind_param('i', $kn);
                    $stmt->execute();
                    $stmt->close();
                }
                hhFlash('success', 'Đã xác nhận kết quả công việc CV' . $id . '.');
                hhRedirect($self . '?id=' . $id);
            } else {
                $stmt = $conn->prepare("UPDATE congviec SET TrangThai = 'DangXuLy', NgayHoanThanh = NULL, NhanXetQuanLy = ? WHERE MaCongViec = ?");
                $stmt->bind_param('si', $nhanXet, $id);
                $stmt->execute();
                $stmt->close();
                hhFlash('success', 'Đã trả công việc lại cho nhân viên để làm lại.');
                hhRedirect($self . '?id=' . $id);
            }
        } else { // cancel
            if (in_array($task['TrangThai'], array('HoanThanh', 'DaHuy'), true)) {
                $errors[] = 'Chỉ hủy được công việc chưa hoàn thành.';
            } else {
                $stmt = $conn->prepare("UPDATE congviec SET TrangThai = 'DaHuy', NhanXetQuanLy = ? WHERE MaCongViec = ?");
                $stmt->bind_param('si', $nhanXet, $id);
                $stmt->execute();
                $stmt->close();
                // Gỡ liên kết để phản hồi gốc có thể được phân công lại
                if (!empty($task['MaKienNghi'])) {
                    $kn = (int) $task['MaKienNghi'];
                    $conn->query("UPDATE kiennghi SET MaCongViec = NULL, MaNhanVien = NULL, TrangThai = 'ChoXuLy' WHERE MaKienNghi = $kn AND TrangThai = 'DangXuLy'");
                }
                hhFlash('success', 'Đã hủy công việc CV' . $id . '.');
                hhRedirect($self . '?id=' . $id);
            }
        }
        $task = $loadTask($id);
    }
}

/* =================== GIAO DIỆN =================== */
hhAdminHeader('Công việc', $isCreate ? 'Tạo công việc và phân công' : 'Chi tiết công việc', 'Công việc');

if (!$isCreate && !$task) {
    echo '<div class="hh-alert error">Không tìm thấy công việc.</div><a class="hh-btn secondary" href="' . $list . '">← Danh sách công việc</a>';
    hhAdminFooter();
    exit();
}

$editable = $isCreate || ($task && in_array($task['TrangThai'], array('ChoXuLy', 'DangXuLy'), true));
$staffJson = json_encode(array_map(function ($n) {
    return array('id' => (int) $n['MaNhanVien'], 'name' => $n['HoTen'], 'type' => $n['LoaiNhanVien']);
}, $staff), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<div class="hh-heading"><div><h1><?php echo $isCreate ? 'Tạo công việc mới' : 'CV' . (int) $task['MaCongViec'] . ' - ' . hhE($task['TenCongViec']); ?></h1>
    <?php if (!$isCreate): ?><p><?php echo hhBadge(HH_CV_LABEL[$task['TrangThai']], HH_CV_CLASS[$task['TrangThai']]); ?>
        <?php if ($task['TrangThai'] === 'HoanThanh'): ?><?php echo (int) $task['DaXacNhan'] ? hhBadge('Đã xác nhận', 'green') : hhBadge('Chờ xác nhận', 'orange'); ?><?php endif; ?></p><?php endif; ?></div>
    <a class="hh-btn secondary" href="<?php echo $list; ?>">← Danh sách công việc</a></div>
<?php hhErrors($errors); ?>

<?php if (!$isCreate): ?>
<div class="hh-cols"><div>
    <div class="hh-card"><h3>Thông tin công việc</h3>
        <div class="hh-detail">
            <div><span>Nhân viên phụ trách</span><strong><?php echo hhE($task['TenNV']); ?> (<?php echo HH_BOPHAN[$task['LoaiNhanVien']] ?? ''; ?>)</strong></div>
            <div><span>Phòng / khu vực</span><strong><?php echo hhE($task['TenPhong'] ?: 'Khu vực chung'); ?></strong></div>
            <div><span>Ngày giao</span><strong><?php echo hhDate($task['NgayGiao'], 'd/m/Y H:i'); ?></strong></div>
            <div><span>Hạn hoàn thành</span><strong><?php echo hhDate($task['HanHoanThanh'], 'd/m/Y H:i'); ?></strong></div>
            <div><span>Mức độ ưu tiên</span><strong><?php echo hhE($task['MucDoUuTien'] ?: 'Bình thường'); ?></strong></div>
            <div><span>Ngày hoàn thành</span><strong><?php echo hhDate($task['NgayHoanThanh'], 'd/m/Y H:i'); ?></strong></div>
        </div>
        <div class="hh-note"><strong>Mô tả:</strong><div class="hh-text"><?php echo hhE($task['MoTa'] ?: 'Không có mô tả.'); ?></div></div>
    </div>
    <div class="hh-card"><h3>Tiến độ &amp; kết quả do nhân viên báo cáo</h3>
        <div class="hh-detail"><div style="grid-column:1/-1"><span>Ghi chú quá trình</span><strong class="hh-text"><?php echo hhE($task['GhiChu'] ?: 'Chưa có ghi chú.'); ?></strong></div>
            <div style="grid-column:1/-1"><span>Kết quả thực hiện</span><strong class="hh-text"><?php echo hhE($task['KetQua'] ?: 'Chưa có kết quả.'); ?></strong></div>
            <?php if ($task['NhanXetQuanLy']): ?><div style="grid-column:1/-1"><span>Nhận xét của quản lý<?php echo $task['NgayXacNhan'] ? ' (' . hhDate($task['NgayXacNhan'], 'd/m/Y H:i') . ')' : ''; ?></span><strong class="hh-text"><?php echo hhE($task['NhanXetQuanLy']); ?></strong></div><?php endif; ?>
        </div></div>
    <?php if ($editable): ?>
    <div class="hh-card"><h3>Điều chỉnh / đổi người phụ trách</h3>
        <?php $formAction = 'update'; include __DIR__ . '/_form.php'; ?></div>
    <?php endif; ?>
</div><div>
    <?php if ($task['TrangThai'] === 'HoanThanh' && !(int) $task['DaXacNhan']): ?>
    <div class="hh-card"><h3>Kiểm tra kết quả</h3>
        <p class="hh-help" style="margin-bottom:10px">Đối chiếu kết quả nhân viên báo cáo, sau đó xác nhận hoặc trả lại.</p>
        <form method="post"><?php echo hhCsrfField(); ?>
            <div class="hh-field"><label>Nhận xét</label><textarea name="nhan_xet" maxlength="1000" placeholder="Bắt buộc nếu trả lại công việc"></textarea></div>
            <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap">
                <button class="hh-btn success" name="action" value="confirm" type="submit">Xác nhận hoàn thành</button>
                <button class="hh-btn danger" name="action" value="redo" type="submit">Trả lại làm lại</button></div>
        </form></div>
    <?php endif; ?>
    <?php if ($editable): ?>
    <div class="hh-card"><h3>Hủy công việc</h3>
        <form method="post" onsubmit="return confirm('Hủy công việc này?');"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="cancel">
            <div class="hh-field"><label>Lý do hủy</label><input type="text" name="nhan_xet" maxlength="1000"></div>
            <div style="margin-top:12px"><button class="hh-btn danger" type="submit">Hủy công việc</button></div></form></div>
    <?php endif; ?>
    <?php if (!empty($task['MaKienNghi'])): ?>
    <div class="hh-card"><h3>Nguồn công việc</h3><p>Phát sinh từ phản hồi của khách thuê.</p>
        <p style="margin-top:8px"><a href="/HappyHome/pages/admin/quanlykhachthue/kiennghi.php?id=<?php echo (int) $task['MaKienNghi']; ?>">Xem phản hồi KN<?php echo (int) $task['MaKienNghi']; ?> →</a></p></div>
    <?php endif; ?>
</div></div>
<?php else: ?>
<div class="hh-card"><?php $formAction = 'create'; include __DIR__ . '/_form.php'; ?></div>
<?php endif; ?>
<script>
(function () {
    const staff = <?php echo $staffJson; ?>;
    const bp = document.getElementById('BoPhan'), nv = document.getElementById('MaNhanVien');
    if (!bp || !nv) return;
    function render() {
        const keep = nv.dataset.selected || nv.value;
        nv.innerHTML = '<option value="">-- Chọn nhân viên --</option>';
        staff.filter(s => s.type === bp.value).forEach(s => {
            const o = document.createElement('option'); o.value = s.id; o.textContent = s.name;
            if (String(s.id) === String(keep)) o.selected = true; nv.appendChild(o);
        });
        nv.dataset.selected = '';
    }
    nv.dataset.selected = nv.value || nv.getAttribute('data-initial') || '';
    bp.addEventListener('change', () => { nv.dataset.selected = ''; render(); });
    render();
})();
</script>
<?php hhAdminFooter();
