<?php
require_once __DIR__ . '/../../../includes/admin.php';

$self = '/HappyHome/pages/admin/quanlytaichinh/thuchi.php';

$errors = array();
$form = array(
    'DanhMuc' => '',
    'SoTien' => '',
    'NgayGiaoDich' => date('Y-m-d'),
    'GhiChu' => ''
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['DanhMuc'] = hhPost('DanhMuc');
    $form['SoTien'] = hhPost('SoTien');
    $form['NgayGiaoDich'] = hhPost('NgayGiaoDich');
    $form['GhiChu'] = hhPost('GhiChu');

    if (!hhCheckCsrf()) {
        $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
    }
    if ($form['DanhMuc'] === '' || mb_strlen($form['DanhMuc'], 'UTF-8') > 100) {
        $errors[] = 'Vui lòng nhập nội dung khoản chi, tối đa 100 ký tự.';
    }
    if (!preg_match('/^\d{1,13}(\.\d{1,2})?$/', $form['SoTien']) || (float) $form['SoTien'] <= 0) {
        $errors[] = 'Số tiền phải lớn hơn 0 và tối đa 2 chữ số thập phân.';
    }
    if (!hhValidDate($form['NgayGiaoDich'])) {
        $errors[] = 'Ngày giao dịch không hợp lệ.';
    }
    if (mb_strlen($form['GhiChu'], 'UTF-8') > 2000) {
        $errors[] = 'Ghi chú tối đa 2000 ký tự.';
    }

    if (!$errors) {
        $sql = "INSERT INTO thuchi (Loai, NoiDung, SoTien, NgayGiaoDich, GhiChu)
                VALUES ('Chi', ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $form['DanhMuc'], $form['SoTien'], $form['NgayGiaoDich'], $form['GhiChu']);
        $stmt->execute();
        $stmt->close();
        hhFlash('success', 'Đã lưu khoản chi.');
        hhRedirect($self);
    }
}

$stmt = $conn->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN Loai = 'Thu' THEN SoTien ELSE 0 END), 0) AS TongThu,
        COALESCE(SUM(CASE WHEN Loai = 'Chi' THEN SoTien ELSE 0 END), 0) AS TongChi
     FROM thuchi"
);
$stmt->execute();
$totals = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare(
    "SELECT
        tc.MaThuChi, tc.MaThanhToan, tc.Loai, tc.NoiDung AS DanhMuc,
        tc.SoTien, tc.NgayGiaoDich, tc.GhiChu,
        inv.MaHoaDon, kt.HoTen, p.TenPhong
     FROM thuchi tc
     LEFT JOIN thanhtoan tt ON tt.MaThanhToan = tc.MaThanhToan
     LEFT JOIN hoadon inv ON inv.MaHoaDon = tt.MaHoaDon
     LEFT JOIN hopdong hd ON hd.MaHopDong = inv.MaHopDong
     LEFT JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue
     LEFT JOIN phong p ON p.MaPhong = hd.MaPhong
     ORDER BY tc.NgayGiaoDich DESC, tc.MaThuChi DESC"
);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$balance = (float) $totals['TongThu'] - (float) $totals['TongChi'];
hhAdminHeader('Thu chi', 'Theo dõi các khoản thu và chi', 'Thu chi');
hhErrors($errors);
?>
<div class="hh-heading">
    <div>
        <h1>Quản lý thu chi</h1>
        <p>Khoản thu từ hóa đơn được ghi tự động khi xác nhận thanh toán.</p>
    </div>
</div>

<div class="hh-detail" style="margin-bottom:18px">
    <div class="hh-card">
        <span>Tổng thu</span>
        <strong style="color:#21834a"><?php echo hhMoney($totals['TongThu']); ?></strong>
    </div>
    <div class="hh-card">
        <span>Tổng chi</span>
        <strong style="color:#b42318"><?php echo hhMoney($totals['TongChi']); ?></strong>
    </div>
    <div class="hh-card">
        <span>Còn lại</span>
        <strong><?php echo hhMoney($balance); ?></strong>
    </div>
</div>

<div class="hh-card">
    <h3>Ghi khoản chi</h3>
    <form method="post" class="hh-form">
        <?php echo hhCsrfField(); ?>
        <div class="hh-field">
            <label for="DanhMuc">Nội dung khoản chi *</label>
            <input id="DanhMuc" name="DanhMuc" type="text" maxlength="100" required
                   value="<?php echo hhE($form['DanhMuc']); ?>" placeholder="Ví dụ: Sửa chữa điện nước">
        </div>
        <div class="hh-field">
            <label for="SoTien">Số tiền (đ) *</label>
            <input id="SoTien" name="SoTien" type="number" min="0.01" step="0.01" required
                   value="<?php echo hhE($form['SoTien']); ?>">
        </div>
        <div class="hh-field">
            <label for="NgayGiaoDich">Ngày chi *</label>
            <input id="NgayGiaoDich" name="NgayGiaoDich" type="date" required
                   value="<?php echo hhE($form['NgayGiaoDich']); ?>">
        </div>
        <div class="hh-field full">
            <label for="GhiChu">Ghi chú</label>
            <textarea id="GhiChu" name="GhiChu" maxlength="2000"><?php echo hhE($form['GhiChu']); ?></textarea>
        </div>
        <div class="hh-form-actions">
            <button class="hh-btn" type="submit">Lưu khoản chi</button>
        </div>
    </form>
</div>

<div class="hh-toolbar">
    <h2>Tất cả giao dịch</h2>
</div>
<div class="hh-table-wrap">
    <?php if (!$transactions): ?>
        <div class="hh-empty">Chưa có giao dịch thu chi.</div>
    <?php else: ?>
        <table class="hh-table">
            <thead>
                <tr>
                    <th>Ngày</th>
                    <th>Loại</th>
                    <th>Nội dung</th>
                    <th class="num">Số tiền</th>
                    <th>Liên kết / ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?php echo hhDate($transaction['NgayGiaoDich']); ?></td>
                        <td><?php echo hhBadge($transaction['Loai'] === 'Thu' ? 'Thu' : 'Chi', $transaction['Loai'] === 'Thu' ? 'green' : 'red'); ?></td>
                        <td><?php echo hhE($transaction['DanhMuc']); ?></td>
                        <td class="num"><?php echo hhMoney($transaction['SoTien']); ?></td>
                        <td>
                            <?php if ($transaction['MaHoaDon']): ?>
                                <a href="/HappyHome/pages/admin/quanlytaichinh/hoadon.php?id=<?php echo (int) $transaction['MaHoaDon']; ?>">
                                    HDON<?php echo (int) $transaction['MaHoaDon']; ?>
                                </a>
                                <span class="hh-sub"><?php echo hhE($transaction['HoTen']); ?> · <?php echo hhE($transaction['TenPhong']); ?></span>
                            <?php else: ?>
                                <?php echo hhE($transaction['GhiChu'] ?: 'Nhập thủ công'); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php hhAdminFooter(); ?>