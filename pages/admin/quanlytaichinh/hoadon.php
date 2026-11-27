<?php
require_once __DIR__ . '/../../../includes/admin.php';

$self = '/HappyHome/pages/admin/quanlytaichinh/hoadon.php';
$errors = array();
$tab = hhGet('tab', 'ds');
if (!in_array($tab, array('ds', 'lap', 'xacnhan'), true)) { $tab = 'ds'; }
$detailId = hhInt(hhGet('id'));

// Ghi nhận khoản thu vào bảng thuchi (mỗi khoản thanh toán tương ứng một dòng thu)
function ghiThuChi(mysqli $conn, int $maThanhToan, int $maHoaDon, float $soTien, string $ngay): void
{
    $moTa = 'Thu tiền hóa đơn HDON' . $maHoaDon;
    $dm = 'Tiền thuê phòng';
    $stmt = $conn->prepare("INSERT INTO thuchi (MaThanhToan, Loai, DanhMuc, SoTien, NgayGiaoDich, MoTa) VALUES (?, 'Thu', ?, ?, ?, ?)");
    $stmt->bind_param('isdss', $maThanhToan, $dm, $soTien, $ngay, $moTa);
    $stmt->execute();
    $stmt->close();
}

function loadHoaDon(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT h.*, hd.MaPhong, hd.MaKhachThue, hd.GiaThue, kt.HoTen, p.TenPhong
        FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong
        JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong
        WHERE h.MaHoaDon = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $r ?: null;
}

// ---------- POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = hhPost('action');
    $back = $self;
    if (!hhCheckCsrf()) {
        hhFlash('error', 'Phiên làm việc không hợp lệ. Vui lòng thử lại.');
    } elseif ($do === 'generate') {
        // ---- Lập hóa đơn hằng tháng ----
        $thang = hhPost('thang');
        $back = $self . '?tab=lap&thang=' . urlencode($thang);
        $han = hhPost('han');
        if (!preg_match('/^\d{4}-\d{2}$/', $thang) || !hhValidDate($thang . '-01')) {
            hhFlash('error', 'Kỳ hóa đơn không hợp lệ.');
        } elseif (!hhValidDate($han)) {
            hhFlash('error', 'Hạn thanh toán không hợp lệ.');
        } else {
            $ky = $thang . '-01';
            $chon = isset($_POST['chon']) && is_array($_POST['chon']) ? $_POST['chon'] : array();
            $dien = isset($_POST['dien']) && is_array($_POST['dien']) ? $_POST['dien'] : array();
            $nuoc = isset($_POST['nuoc']) && is_array($_POST['nuoc']) ? $_POST['nuoc'] : array();
            $dv = isset($_POST['dichvu']) && is_array($_POST['dichvu']) ? $_POST['dichvu'] : array();
            $ok = 0; $skip = 0;
            foreach ($chon as $hdId) {
                $hdId = hhInt($hdId);
                if (!$hdId) { continue; }
                $d = max(0, (float) ($dien[$hdId] ?? 0));
                $n = max(0, (float) ($nuoc[$hdId] ?? 0));
                $s = max(0, (float) ($dv[$hdId] ?? 0));
                // Hợp đồng phải đang hiệu lực trong kỳ và chưa có hóa đơn kỳ này
                $stmt = $conn->prepare("SELECT hd.GiaThue FROM hopdong hd WHERE hd.MaHopDong = ? AND hd.TrangThai = 'HieuLuc'
                    AND hd.NgayBatDau <= LAST_DAY(?) AND (hd.NgayKetThuc IS NULL OR hd.NgayKetThuc >= ?)
                    AND NOT EXISTS (SELECT 1 FROM hoadon h WHERE h.MaHopDong = hd.MaHopDong AND h.KyThang = ?)");
                $stmt->bind_param('isss', $hdId, $ky, $ky, $ky);
                $stmt->execute();
                $hd = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$hd) { $skip++; continue; }
                $tienPhong = (float) $hd['GiaThue'];
                $tong = $tienPhong + $d + $n + $s;
                $stmt = $conn->prepare("INSERT INTO hoadon (MaHopDong, KyThang, TienPhong, TienDien, TienNuoc, TienDichVu, TongTien, HanThanhToan, TrangThai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ChuaThanhToan')");
                $stmt->bind_param('isddddds', $hdId, $ky, $tienPhong, $d, $n, $s, $tong, $han);
                $stmt->execute();
                $stmt->close();
                $ok++;
            }
            if ($ok > 0) {
                hhFlash('success', "Đã lập $ok hóa đơn tháng " . date('m/Y', strtotime($ky)) . ($skip ? " ($skip hợp đồng bỏ qua vì đã có hóa đơn hoặc không hợp lệ)." : '.'));
                $back = $self;
            } else {
                hhFlash('warning', 'Chưa có hóa đơn nào được lập. Hãy tick chọn ít nhất một hợp đồng.');
            }
        }
    } elseif ($do === 'pay') {
        // ---- Ghi nhận thanh toán tiền mặt / chuyển khoản ----
        $id = hhInt(hhPost('id'));
        $back = $self . '?id=' . $id;
        $hdon = loadHoaDon($conn, $id);
        $soTien = (float) hhPost('so_tien');
        $pt = hhPost('phuong_thuc');
        $ngay = hhPost('ngay');
        $ghiChu = mb_substr(hhPost('ghi_chu'), 0, 255);
        if (!$hdon) {
            hhFlash('error', 'Không tìm thấy hóa đơn.');
            $back = $self;
        } else {
            $conNo = (float) $hdon['TongTien'] - hhDaThu($conn, $id);
            if (!isset(HH_PT_LABEL[$pt])) { $errors[] = 'Hình thức thanh toán không hợp lệ.'; }
            if (!hhValidDate($ngay)) { $errors[] = 'Ngày thanh toán không hợp lệ.'; }
            if ($conNo <= 0) { $errors[] = 'Hóa đơn đã được thanh toán đủ.'; }
            elseif ($soTien <= 0) { $errors[] = 'Số tiền phải lớn hơn 0.'; }
            elseif ($soTien > $conNo + 0.001) { $errors[] = 'Số tiền vượt quá số còn phải thu (' . hhMoney($conNo) . ').'; }
            if ($errors) {
                hhFlash('error', implode(' ', $errors));
            } else {
                $ngayGio = $ngay . ' ' . date('H:i:s');
                $stmt = $conn->prepare("INSERT INTO thanhtoan (MaHoaDon, SoTien, NgayThanhToan, PhuongThuc, GhiChu, TrangThai, MaNguoiXacNhan, NgayXacNhan, NguoiGui) VALUES (?, ?, ?, ?, ?, 'DaXacNhan', ?, NOW(), 'QuanLy')");
                $stmt->bind_param('idsssi', $id, $soTien, $ngayGio, $pt, $ghiChu, $maTaiKhoan);
                $stmt->execute();
                $ttId = $conn->insert_id;
                $stmt->close();
                ghiThuChi($conn, $ttId, $id, $soTien, $ngayGio);
                $tt = hhCapNhatTrangThaiHoaDon($conn, $id);
                hhFlash('success', 'Đã ghi nhận thanh toán ' . hhMoney($soTien) . '. Trạng thái hóa đơn: ' . HH_HDON_LABEL[$tt] . '.');
            }
        }
    } elseif (in_array($do, array('confirm', 'reject'), true)) {
        // ---- Xác nhận / từ chối yêu cầu thanh toán của khách thuê ----
        $ttId = hhInt(hhPost('id'));
        $back = $self . '?tab=xacnhan';
        $stmt = $conn->prepare('SELECT * FROM thanhtoan WHERE MaThanhToan = ?');
        $stmt->bind_param('i', $ttId);
        $stmt->execute();
        $tt = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$tt || $tt['TrangThai'] !== 'ChoXacNhan') {
            hhFlash('error', 'Giao dịch không tồn tại hoặc đã được xử lý.');
        } elseif ($do === 'reject') {
            $lyDo = mb_substr(hhPost('ly_do'), 0, 255);
            if ($lyDo === '') {
                hhFlash('error', 'Vui lòng ghi rõ lý do từ chối.');
            } else {
                $stmt = $conn->prepare("UPDATE thanhtoan SET TrangThai = 'TuChoi', LyDoTuChoi = ?, MaNguoiXacNhan = ?, NgayXacNhan = NOW() WHERE MaThanhToan = ? AND TrangThai = 'ChoXacNhan'");
                $stmt->bind_param('sii', $lyDo, $maTaiKhoan, $ttId);
                $stmt->execute();
                $stmt->close();
                hhFlash('success', 'Đã từ chối giao dịch. Khách thuê sẽ thấy lý do trong lịch sử thanh toán.');
            }
        } else {
            $hdon = loadHoaDon($conn, (int) $tt['MaHoaDon']);
            $conNo = $hdon ? (float) $hdon['TongTien'] - hhDaThu($conn, (int) $tt['MaHoaDon']) : 0;
            if (!$hdon || $conNo <= 0) {
                hhFlash('error', 'Hóa đơn không còn số dư cần thanh toán nên không thể xác nhận thêm.');
            } elseif ((float) $tt['SoTien'] > $conNo + 0.001) {
                hhFlash('error', 'Số tiền giao dịch (' . hhMoney($tt['SoTien']) . ') vượt quá số còn phải thu (' . hhMoney($conNo) . '). Hãy từ chối và yêu cầu khách gửi lại.');
            } else {
                $stmt = $conn->prepare("UPDATE thanhtoan SET TrangThai = 'DaXacNhan', MaNguoiXacNhan = ?, NgayXacNhan = NOW() WHERE MaThanhToan = ? AND TrangThai = 'ChoXacNhan'");
                $stmt->bind_param('ii', $maTaiKhoan, $ttId);
                $stmt->execute();
                $changed = $stmt->affected_rows;
                $stmt->close();
                if ($changed > 0) {
                    ghiThuChi($conn, $ttId, (int) $tt['MaHoaDon'], (float) $tt['SoTien'], (string) $tt['NgayThanhToan']);
                    $new = hhCapNhatTrangThaiHoaDon($conn, (int) $tt['MaHoaDon']);
                    hhFlash('success', 'Đã xác nhận giao dịch. Hóa đơn chuyển sang: ' . HH_HDON_LABEL[$new] . '.');
                }
            }
        }
    }
    hhRedirect($back);
}

$pendingCount = (int) $conn->query("SELECT COUNT(*) AS n FROM thanhtoan WHERE TrangThai = 'ChoXacNhan'")->fetch_assoc()['n'];

/* =================== CHI TIẾT HÓA ĐƠN =================== */
if ($detailId) {
    $hdon = loadHoaDon($conn, $detailId);
    hhAdminHeader('Hóa đơn', 'Chi tiết hóa đơn và thanh toán', 'Hóa đơn');
    if (!$hdon) {
        echo '<div class="hh-alert error">Không tìm thấy hóa đơn.</div><a class="hh-btn secondary" href="' . $self . '">← Quay lại</a>';
        hhAdminFooter();
        exit();
    }
    $daThu = hhDaThu($conn, $detailId);
    $conNo = max(0, (float) $hdon['TongTien'] - $daThu);
    $stmt = $conn->prepare('SELECT * FROM thanhtoan WHERE MaHoaDon = ? ORDER BY NgayThanhToan DESC, MaThanhToan DESC');
    $stmt->bind_param('i', $detailId);
    $stmt->execute();
    $pays = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    ?>
    <div class="hh-heading"><div><h1>Hóa đơn HDON<?php echo (int) $hdon['MaHoaDon']; ?> - tháng <?php echo date('m/Y', strtotime($hdon['KyThang'])); ?></h1>
        <p><?php echo hhE($hdon['HoTen']); ?> · Phòng <?php echo hhE($hdon['TenPhong']); ?></p></div>
        <a class="hh-btn secondary" href="<?php echo $self; ?>">← Danh sách hóa đơn</a></div>
    <div class="hh-cols">
        <div>
            <div class="hh-card"><h3>Khoản phải thu</h3>
                <div class="hh-table-wrap" style="border-top:1px solid #e3e8ee;border-radius:6px"><table class="hh-table" style="min-width:0">
                    <tr><td>Tiền phòng</td><td class="num"><?php echo hhMoney($hdon['TienPhong']); ?></td></tr>
                    <tr><td>Tiền điện</td><td class="num"><?php echo hhMoney($hdon['TienDien']); ?></td></tr>
                    <tr><td>Tiền nước</td><td class="num"><?php echo hhMoney($hdon['TienNuoc']); ?></td></tr>
                    <tr><td>Dịch vụ khác</td><td class="num"><?php echo hhMoney($hdon['TienDichVu']); ?></td></tr>
                    <tr><td class="hh-strong">Tổng cộng</td><td class="num hh-strong"><?php echo hhMoney($hdon['TongTien']); ?></td></tr>
                    <tr><td>Đã thanh toán (đã xác nhận)</td><td class="num"><?php echo hhMoney($daThu); ?></td></tr>
                    <tr><td class="hh-strong">Còn phải thu</td><td class="num hh-strong" style="color:#b42318"><?php echo hhMoney($conNo); ?></td></tr>
                </table></div></div>
            <div class="hh-card"><h3>Lịch sử thanh toán</h3>
                <?php if (!$pays): ?><div class="hh-empty">Chưa có giao dịch nào.</div><?php else: ?>
                <div class="hh-table-wrap" style="border-top:1px solid #e3e8ee;border-radius:6px"><table class="hh-table"><thead><tr><th>Ngày</th><th class="num">Số tiền</th><th>Hình thức</th><th>Gửi bởi</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead><tbody>
                <?php foreach ($pays as $p): ?><tr>
                    <td><?php echo hhDate($p['NgayThanhToan'], 'd/m/Y H:i'); ?></td><td class="num"><?php echo hhMoney($p['SoTien']); ?></td>
                    <td><?php echo hhE(HH_PT_LABEL[$p['PhuongThuc']] ?? $p['PhuongThuc']); ?></td>
                    <td><?php echo $p['NguoiGui'] === 'KhachThue' ? 'Khách thuê' : 'Quản lý'; ?></td>
                    <td><?php echo hhBadge(HH_TT_LABEL[$p['TrangThai']] ?? $p['TrangThai'], HH_TT_CLASS[$p['TrangThai']] ?? 'gray'); ?></td>
                    <td><?php echo hhE($p['TrangThai'] === 'TuChoi' ? 'Lý do từ chối: ' . $p['LyDoTuChoi'] : $p['GhiChu']); ?></td></tr><?php endforeach; ?>
                </tbody></table></div><?php endif; ?></div>
        </div>
        <div>
            <div class="hh-card"><h3>Trạng thái</h3>
                <p><?php echo hhBadge(HH_HDON_LABEL[$hdon['TrangThai']] ?? $hdon['TrangThai'], HH_HDON_CLASS[$hdon['TrangThai']] ?? 'gray'); ?></p>
                <p class="hh-help" style="margin-top:10px">Hạn thanh toán: <?php echo hhDate($hdon['HanThanhToan']); ?></p></div>
            <?php if ($conNo > 0): ?>
            <div class="hh-card"><h3>Ghi nhận thanh toán</h3>
                <form method="post" class="hh-form" style="grid-template-columns:1fr">
                    <?php echo hhCsrfField(); ?><input type="hidden" name="action" value="pay"><input type="hidden" name="id" value="<?php echo $detailId; ?>">
                    <div class="hh-field"><label>Số tiền (đ) *</label><input type="number" name="so_tien" min="1" max="<?php echo (int) ceil($conNo); ?>" step="1" value="<?php echo (int) round($conNo); ?>" required><span class="hh-help">Tối đa <?php echo hhMoney($conNo); ?></span></div>
                    <div class="hh-field"><label>Hình thức *</label><select name="phuong_thuc"><?php foreach (HH_PT_LABEL as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select></div>
                    <div class="hh-field"><label>Ngày thanh toán *</label><input type="date" name="ngay" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required></div>
                    <div class="hh-field"><label>Ghi chú</label><input type="text" name="ghi_chu" maxlength="255" placeholder="Mã giao dịch, người nhận tiền..."></div>
                    <div class="hh-form-actions"><button class="hh-btn success" type="submit">Ghi nhận</button></div>
                </form></div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    hhAdminFooter();
    exit();
}

hhAdminHeader('Hóa đơn', 'Lập hóa đơn, ghi nhận và xác nhận thanh toán', 'Hóa đơn');
?>
<div class="hh-tabs">
    <a class="<?php echo $tab === 'ds' ? 'active' : ''; ?>" href="<?php echo $self; ?>">Danh sách hóa đơn</a>
    <a class="<?php echo $tab === 'lap' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=lap">＋ Lập hóa đơn tháng</a>
    <a class="<?php echo $tab === 'xacnhan' ? 'active' : ''; ?>" href="<?php echo $self; ?>?tab=xacnhan">Xác nhận thanh toán<?php if ($pendingCount): ?><span class="count"><?php echo $pendingCount; ?></span><?php endif; ?></a>
</div>
<?php

/* =================== LẬP HÓA ĐƠN THÁNG =================== */
if ($tab === 'lap') {
    $thang = hhGet('thang', date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $thang) || !hhValidDate($thang . '-01')) { $thang = date('Y-m'); }
    $ky = $thang . '-01';
    $han = date('Y-m-d', strtotime($ky . ' +1 month +9 days')); // mùng 10 tháng sau
    $stmt = $conn->prepare("SELECT hd.MaHopDong, hd.GiaThue, kt.HoTen, p.TenPhong,
            EXISTS (SELECT 1 FROM hoadon h WHERE h.MaHopDong = hd.MaHopDong AND h.KyThang = ?) AS DaLap
        FROM hopdong hd JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong
        WHERE hd.TrangThai = 'HieuLuc' AND hd.NgayBatDau <= LAST_DAY(?) AND (hd.NgayKetThuc IS NULL OR hd.NgayKetThuc >= ?)
        ORDER BY p.TenPhong");
    $stmt->bind_param('sss', $ky, $ky, $ky);
    $stmt->execute();
    $contracts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    ?>
    <div class="hh-heading"><div><h1>Lập hóa đơn hằng tháng</h1><p>Tiền phòng lấy từ hợp đồng; nhập thêm tiền điện, nước, dịch vụ cho từng phòng.</p></div></div>
    <form method="get" class="hh-toolbar" style="border-radius:8px;margin-bottom:14px">
        <input type="hidden" name="tab" value="lap">
        <div class="hh-filters"><label for="thang"><strong>Kỳ hóa đơn:</strong></label><input type="month" id="thang" name="thang" value="<?php echo hhE($thang); ?>"><button type="submit">Xem</button></div>
    </form>
    <?php if (!$contracts): ?>
        <div class="hh-card"><div class="hh-empty">Không có hợp đồng nào đang hiệu lực trong tháng <?php echo date('m/Y', strtotime($ky)); ?>.</div></div>
    <?php else: ?>
    <form method="post">
        <?php echo hhCsrfField(); ?><input type="hidden" name="action" value="generate"><input type="hidden" name="thang" value="<?php echo hhE($thang); ?>">
        <div class="hh-toolbar"><h2>Hợp đồng trong tháng <?php echo date('m/Y', strtotime($ky)); ?></h2>
            <div class="hh-filters"><label for="han">Hạn thanh toán:</label><input type="date" id="han" name="han" value="<?php echo $han; ?>" required></div></div>
        <div class="hh-table-wrap"><table class="hh-table"><thead><tr><th><input type="checkbox" id="all" checked></th><th>Phòng</th><th>Khách thuê</th><th class="num">Tiền phòng</th><th>Tiền điện (đ)</th><th>Tiền nước (đ)</th><th>Dịch vụ (đ)</th><th>Ghi chú</th></tr></thead><tbody>
        <?php foreach ($contracts as $c): $id = (int) $c['MaHopDong']; $da = (int) $c['DaLap'] === 1; ?>
            <tr style="<?php echo $da ? 'opacity:.55' : ''; ?>">
                <td><input type="checkbox" class="row-check" name="chon[]" value="<?php echo $id; ?>" <?php echo $da ? 'disabled' : 'checked'; ?>></td>
                <td><span class="hh-strong"><?php echo hhE($c['TenPhong']); ?></span></td><td><?php echo hhE($c['HoTen']); ?></td>
                <td class="num"><?php echo hhMoney($c['GiaThue']); ?></td>
                <td><input type="number" min="0" step="1000" name="dien[<?php echo $id; ?>]" value="0" <?php echo $da ? 'disabled' : ''; ?>></td>
                <td><input type="number" min="0" step="1000" name="nuoc[<?php echo $id; ?>]" value="0" <?php echo $da ? 'disabled' : ''; ?>></td>
                <td><input type="number" min="0" step="1000" name="dichvu[<?php echo $id; ?>]" value="0" <?php echo $da ? 'disabled' : ''; ?>></td>
                <td><?php echo $da ? hhBadge('Đã lập hóa đơn', 'gray') : ''; ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <div style="margin-top:16px"><button class="hh-btn" type="submit">Lập hóa đơn cho các phòng đã chọn</button></div>
    </form>
    <script>
    document.getElementById('all').addEventListener('change', e => document.querySelectorAll('.row-check:not(:disabled)').forEach(c => c.checked = e.target.checked));
    </script>
    <?php endif;
    hhAdminFooter();
    exit();
}

/* =================== XÁC NHẬN THANH TOÁN =================== */
if ($tab === 'xacnhan') {
    $pend = $conn->query("SELECT t.*, h.KyThang, h.TongTien, kt.HoTen, p.TenPhong
        FROM thanhtoan t JOIN hoadon h ON h.MaHoaDon = t.MaHoaDon JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong
        JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong
        WHERE t.TrangThai = 'ChoXacNhan' ORDER BY t.NgayThanhToan")->fetch_all(MYSQLI_ASSOC);
    ?>
    <div class="hh-heading"><div><h1>Yêu cầu thanh toán chờ xác nhận</h1><p>Đối chiếu với tiền thực nhận rồi xác nhận hoặc từ chối (ghi rõ lý do).</p></div></div>
    <div class="hh-toolbar"><h2><?php echo count($pend); ?> giao dịch đang chờ</h2></div>
    <div class="hh-table-wrap">
    <?php if (!$pend): ?><div class="hh-empty">Không có yêu cầu nào đang chờ xác nhận.</div><?php else: ?>
    <table class="hh-table"><thead><tr><th>Gửi lúc</th><th>Khách thuê / Phòng</th><th>Hóa đơn</th><th class="num">Số tiền</th><th>Hình thức</th><th>Ghi chú của khách</th><th>Xử lý</th></tr></thead><tbody>
    <?php foreach ($pend as $t): ?><tr>
        <td><?php echo hhDate($t['NgayThanhToan'], 'd/m/Y H:i'); ?></td>
        <td><span class="hh-strong"><?php echo hhE($t['HoTen']); ?></span><span class="hh-sub">Phòng <?php echo hhE($t['TenPhong']); ?></span></td>
        <td><a href="<?php echo $self; ?>?id=<?php echo (int) $t['MaHoaDon']; ?>">HDON<?php echo (int) $t['MaHoaDon']; ?></a><span class="hh-sub">Tháng <?php echo date('m/Y', strtotime($t['KyThang'])); ?> · <?php echo hhMoney($t['TongTien']); ?></span></td>
        <td class="num"><strong><?php echo hhMoney($t['SoTien']); ?></strong></td>
        <td><?php echo hhE(HH_PT_LABEL[$t['PhuongThuc']] ?? $t['PhuongThuc']); ?></td>
        <td><?php echo hhE($t['GhiChu'] ?: '—'); ?></td>
        <td><div class="hh-actions">
            <form method="post" onsubmit="return confirm('Xác nhận đã nhận đủ khoản tiền này?');"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="id" value="<?php echo (int) $t['MaThanhToan']; ?>"><button class="hh-btn success small" type="submit">Xác nhận</button></form>
            <form method="post" onsubmit="var r = prompt('Lý do từ chối:'); if (!r) return false; this.ly_do.value = r; return true;"><?php echo hhCsrfField(); ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?php echo (int) $t['MaThanhToan']; ?>"><input type="hidden" name="ly_do" value=""><button class="hh-btn danger small" type="submit">Từ chối</button></form>
        </div></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
    <?php
    hhAdminFooter();
    exit();
}

/* =================== DANH SÁCH HÓA ĐƠN =================== */
$q = hhGet('q');
$st = hhGet('status', 'all');
if ($st !== 'all' && !isset(HH_HDON_LABEL[$st])) { $st = 'all'; }
$thangLoc = hhGet('thang');
if ($thangLoc !== '' && !preg_match('/^\d{4}-\d{2}$/', $thangLoc)) { $thangLoc = ''; }
$page = max(1, hhInt(hhGet('page', '1')));
$pageSize = 10;
$like = '%' . $q . '%';
$kyLoc = $thangLoc === '' ? '' : $thangLoc . '-01';
$where = "WHERE (? = '' OR kt.HoTen LIKE ? OR p.TenPhong LIKE ?) AND (? = 'all' OR h.TrangThai = ?) AND (? = '' OR h.KyThang = ?)";

$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong $where");
$stmt->bind_param('sssssss', $q, $like, $like, $st, $st, $kyLoc, $kyLoc);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$stmt = $conn->prepare("SELECT h.*, kt.HoTen, p.TenPhong,
        COALESCE((SELECT SUM(t.SoTien) FROM thanhtoan t WHERE t.MaHoaDon = h.MaHoaDon AND t.TrangThai = 'DaXacNhan'), 0) AS DaThu
    FROM hoadon h JOIN hopdong hd ON hd.MaHopDong = h.MaHopDong JOIN khachthue kt ON kt.MaKhachThue = hd.MaKhachThue JOIN phong p ON p.MaPhong = hd.MaPhong
    $where ORDER BY h.KyThang DESC, h.MaHoaDon DESC LIMIT ? OFFSET ?");
$stmt->bind_param('sssssssii', $q, $like, $like, $st, $st, $kyLoc, $kyLoc, $pageSize, $offset);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$sum = $conn->query("SELECT COUNT(*) AS Tong, COALESCE(SUM(TongTien),0) AS PhaiThu,
        COALESCE(SUM(CASE WHEN TrangThai <> 'DaThanhToan' THEN 1 ELSE 0 END),0) AS ChuaXong,
        COALESCE(SUM(CASE WHEN TrangThai <> 'DaThanhToan' AND HanThanhToan < CURDATE() THEN 1 ELSE 0 END),0) AS QuaHan FROM hoadon")->fetch_assoc();
$daThuAll = (float) $conn->query("SELECT COALESCE(SUM(SoTien),0) AS s FROM thanhtoan WHERE TrangThai = 'DaXacNhan'")->fetch_assoc()['s'];
$congNo = max(0, (float) $sum['PhaiThu'] - $daThuAll);
?>
<div class="hh-heading"><div><h1>Danh sách hóa đơn</h1><p>Theo dõi hóa đơn và công nợ của từng phòng.</p></div>
    <a class="hh-btn" href="<?php echo $self; ?>?tab=lap">＋ Lập hóa đơn tháng</a></div>
<div class="hh-stats">
    <div class="hh-stat"><div class="hh-stat-label">Tổng số hóa đơn</div><div class="hh-stat-value"><?php echo (int) $sum['Tong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Chưa thanh toán đủ</div><div class="hh-stat-value"><?php echo (int) $sum['ChuaXong']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Quá hạn</div><div class="hh-stat-value red"><?php echo (int) $sum['QuaHan']; ?></div></div>
    <div class="hh-stat"><div class="hh-stat-label">Công nợ còn lại</div><div class="hh-stat-value red"><?php echo hhMoney($congNo); ?></div></div>
</div>
<div class="hh-toolbar"><h2>Tất cả hóa đơn</h2>
    <form class="hh-filters" method="get">
        <input type="search" name="q" value="<?php echo hhE($q); ?>" placeholder="Tìm khách thuê, phòng">
        <input type="month" name="thang" value="<?php echo hhE($thangLoc); ?>" aria-label="Kỳ hóa đơn">
        <select name="status"><option value="all">Tất cả trạng thái</option>
            <?php foreach (HH_HDON_LABEL as $k => $v): ?><option value="<?php echo $k; ?>" <?php echo $st === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
        <button type="submit">Lọc</button>
        <?php if ($q !== '' || $st !== 'all' || $thangLoc !== ''): ?><a class="hh-reset" href="<?php echo $self; ?>">Đặt lại</a><?php endif; ?>
    </form></div>
<div class="hh-table-wrap">
<?php if (!$rows): ?><div class="hh-empty">Chưa có hóa đơn phù hợp.</div><?php else: ?>
<table class="hh-table"><thead><tr><th>Mã</th><th>Kỳ</th><th>Phòng / Khách thuê</th><th class="num">Tổng tiền</th><th class="num">Đã thu</th><th class="num">Còn nợ</th><th>Hạn</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r):
    $con = max(0, (float) $r['TongTien'] - (float) $r['DaThu']);
    $quaHan = $r['TrangThai'] !== 'DaThanhToan' && $r['HanThanhToan'] && $r['HanThanhToan'] < date('Y-m-d'); ?>
<tr><td>HDON<?php echo (int) $r['MaHoaDon']; ?></td><td><?php echo date('m/Y', strtotime($r['KyThang'])); ?></td>
    <td><span class="hh-strong"><?php echo hhE($r['TenPhong']); ?></span><span class="hh-sub"><?php echo hhE($r['HoTen']); ?></span></td>
    <td class="num"><?php echo hhMoney($r['TongTien']); ?></td><td class="num"><?php echo hhMoney($r['DaThu']); ?></td>
    <td class="num"><strong><?php echo hhMoney($con); ?></strong></td>
    <td><?php echo hhDate($r['HanThanhToan']); ?><?php if ($quaHan): ?> <?php echo hhBadge('Quá hạn', 'red'); ?><?php endif; ?></td>
    <td><?php echo hhBadge(HH_HDON_LABEL[$r['TrangThai']] ?? $r['TrangThai'], HH_HDON_CLASS[$r['TrangThai']] ?? 'gray'); ?></td>
    <td><div class="hh-actions"><a href="<?php echo $self; ?>?id=<?php echo (int) $r['MaHoaDon']; ?>">Chi tiết</a></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php echo hhPagination($page, $totalPages, array('q' => $q, 'status' => $st, 'thang' => $thangLoc));
hhAdminFooter();
