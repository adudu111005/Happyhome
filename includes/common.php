<?php
// Hàm, hằng số và CSS dùng chung cho mọi vai trò (quản lý, khách thuê).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Hàm tiện ích ---------- */
function hhE($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function hhMoney($v): string { return number_format((float) $v, 0, ',', '.') . ' đ'; }
function hhDate($v, string $fmt = 'd/m/Y'): string { return ($v && $v !== '0000-00-00') ? date($fmt, strtotime((string) $v)) : '—'; }
function hhPost(string $key): string { return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : ''; }
function hhGet(string $key, string $default = ''): string { return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default; }
function hhInt($v): int { $i = filter_var($v, FILTER_VALIDATE_INT); return ($i === false || $i < 0) ? 0 : (int) $i; }
function hhValidDate(string $d): bool { $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

if (!isset($_SESSION['csrf_hh'])) {
    $_SESSION['csrf_hh'] = bin2hex(random_bytes(32));
}
function hhCsrfField(): string { return '<input type="hidden" name="csrf_token" value="' . hhE($_SESSION['csrf_hh']) . '">'; }
function hhCheckCsrf(): bool {
    $s = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return hash_equals($_SESSION['csrf_hh'], $s);
}
function hhFlash(string $type, string $text): void { $_SESSION['hh_flash'] = array('type' => $type, 'text' => $text); }
function hhTakeFlash(): ?array { $f = $_SESSION['hh_flash'] ?? null; unset($_SESSION['hh_flash']); return is_array($f) ? $f : null; }
function hhRedirect(string $url): void { header('Location: ' . $url); exit(); }

/* ---------- Nhãn trạng thái ---------- */
const HH_CV_LABEL = array('ChoXuLy' => 'Chờ xử lý', 'DangXuLy' => 'Đang thực hiện', 'HoanThanh' => 'Đã hoàn thành', 'DaHuy' => 'Đã hủy');
const HH_CV_CLASS = array('ChoXuLy' => 'orange', 'DangXuLy' => 'blue', 'HoanThanh' => 'green', 'DaHuy' => 'gray');
const HH_KN_LABEL = array('ChoXuLy' => 'Chờ tiếp nhận', 'DangXuLy' => 'Đang xử lý', 'DaXuLy' => 'Đã xử lý', 'TuChoi' => 'Từ chối');
const HH_KN_CLASS = array('ChoXuLy' => 'orange', 'DangXuLy' => 'blue', 'DaXuLy' => 'green', 'TuChoi' => 'red');
const HH_KN_LOAI = array('KienNghi' => 'Phản hồi / kiến nghị', 'SuCo' => 'Báo sự cố', 'DichVu' => 'Góp ý dịch vụ');
const HH_HD_LABEL = array('ChoDuyet' => 'Chờ duyệt', 'HieuLuc' => 'Hiệu lực', 'HetHan' => 'Hết hạn', 'DaHuy' => 'Đã hủy');
const HH_HD_CLASS = array('ChoDuyet' => 'orange', 'HieuLuc' => 'green', 'HetHan' => 'gray', 'DaHuy' => 'red');
const HH_HDON_LABEL = array('ChuaThanhToan' => 'Chưa thanh toán', 'ThanhToanMotPhan' => 'Thanh toán một phần', 'DaThanhToan' => 'Đã thanh toán');
const HH_HDON_CLASS = array('ChuaThanhToan' => 'red', 'ThanhToanMotPhan' => 'orange', 'DaThanhToan' => 'green');
const HH_PT_LABEL = array('TienMat' => 'Tiền mặt', 'ChuyenKhoan' => 'Chuyển khoản');
const HH_TT_LABEL = array('ChoXacNhan' => 'Chờ xác nhận', 'DaXacNhan' => 'Đã xác nhận', 'TuChoi' => 'Bị từ chối');
const HH_TT_CLASS = array('ChoXacNhan' => 'orange', 'DaXacNhan' => 'green', 'TuChoi' => 'red');
const HH_UT_LIST = array('Thấp', 'Bình thường', 'Cao', 'Khẩn cấp');

function hhBadge(string $text, string $class): string { return '<span class="hh-badge hh-' . hhE($class) . '">' . hhE($text) . '</span>'; }

/* ---------- Tính tiền hóa đơn ---------- */
// Tổng đã thu = các khoản thanh toán đã được xác nhận.
function hhDaThu(mysqli $conn, int $maHoaDon): float
{
    $stmt = $conn->prepare("SELECT COALESCE(SUM(SoTien),0) AS s FROM thanhtoan WHERE MaHoaDon = ? AND TrangThai = 'DaXacNhan'");
    $stmt->bind_param('i', $maHoaDon);
    $stmt->execute();
    $s = (float) $stmt->get_result()->fetch_assoc()['s'];
    $stmt->close();
    return $s;
}

// Cập nhật trạng thái hóa đơn theo số tiền đã thu.
function hhCapNhatTrangThaiHoaDon(mysqli $conn, int $maHoaDon): string
{
    $stmt = $conn->prepare('SELECT TongTien FROM hoadon WHERE MaHoaDon = ?');
    $stmt->bind_param('i', $maHoaDon);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return 'ChuaThanhToan';
    }
    $daThu = hhDaThu($conn, $maHoaDon);
    $tong = (float) $row['TongTien'];
    $tt = $daThu <= 0 ? 'ChuaThanhToan' : ($daThu + 0.001 >= $tong ? 'DaThanhToan' : 'ThanhToanMotPhan');
    $stmt = $conn->prepare('UPDATE hoadon SET TrangThai = ? WHERE MaHoaDon = ?');
    $stmt->bind_param('si', $tt, $maHoaDon);
    $stmt->execute();
    $stmt->close();
    return $tt;
}

function hhCss(): string
{
    return <<<'CSS'
.hh-page, .hh-page * { box-sizing: border-box; }
.hh-page { max-width: 1440px; margin: 0 auto; }
.hh-heading { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin: 6px 0 22px; flex-wrap: wrap; }
.hh-heading h1 { color: #1e4e79; font-size: 25px; margin-bottom: 6px; }
.hh-heading p { color: #777; font-size: 14px; }
.hh-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 40px; padding: 9px 16px; border: 1px solid transparent; border-radius: 6px; background: #1e4e79; color: #fff; text-decoration: none; font-size: 14px; font-weight: 700; white-space: nowrap; cursor: pointer; font-family: inherit; }
.hh-btn:hover { background: #286090; }
.hh-btn.secondary { background: #fff; border-color: #d5dce5; color: #344054; }
.hh-btn.secondary:hover { background: #f7f9fb; }
.hh-btn.danger { background: #c0392b; }
.hh-btn.success { background: #1e8449; }
.hh-btn.small { min-height: 32px; padding: 5px 11px; font-size: 13px; }
.hh-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 22px; }
.hh-stat { background: #fff; border: 1px solid #e3e8ee; border-radius: 8px; padding: 16px 18px; box-shadow: 0 2px 8px rgba(27,55,80,.04); }
.hh-stat-label { color: #667085; font-size: 13px; }
.hh-stat-value { color: #1e4e79; font-size: 24px; font-weight: 700; margin-top: 6px; }
.hh-stat-value.red { color: #b42318; }
.hh-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 14px; background: #fff; border: 1px solid #e3e8ee; border-radius: 8px 8px 0 0; padding: 16px; flex-wrap: wrap; }
.hh-toolbar h2 { color: #27364b; font-size: 17px; }
.hh-filters { display: flex; flex-wrap: wrap; gap: 9px; align-items: center; }
.hh-filters input, .hh-filters select { min-height: 40px; padding: 8px 11px; border: 1px solid #d5dce5; border-radius: 6px; background: #fff; color: #344054; font-size: 14px; font-family: inherit; }
.hh-filters input[type=search], .hh-filters input[type=text] { width: min(250px, 44vw); }
.hh-filters button, .hh-reset { min-height: 40px; padding: 8px 13px; border: 1px solid #d5dce5; border-radius: 6px; background: #f8fafc; color: #344054; text-decoration: none; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; font-family: inherit; }
.hh-table-wrap { overflow-x: auto; background: #fff; border: 1px solid #e3e8ee; border-top: 0; border-radius: 0 0 8px 8px; }
.hh-table { width: 100%; border-collapse: collapse; min-width: 860px; }
.hh-table th, .hh-table td { padding: 12px 14px; border-bottom: 1px solid #edf0f3; text-align: left; vertical-align: middle; font-size: 13px; }
.hh-table th { background: #f8fafc; color: #667085; font-size: 12px; font-weight: 700; white-space: nowrap; }
.hh-table tbody tr:hover { background: #fbfdff; }
.hh-table tbody tr:last-child td { border-bottom: 0; }
.hh-table td.num, .hh-table th.num { text-align: right; white-space: nowrap; }
.hh-table input[type=number], .hh-table input[type=date], .hh-table input[type=text] { width: 100%; min-width: 90px; padding: 6px 8px; border: 1px solid #d5dce5; border-radius: 5px; font-size: 13px; font-family: inherit; }
.hh-strong { color: #26384b; font-weight: 700; font-size: 14px; }
.hh-sub { display: block; color: #98a2b3; font-size: 11px; margin-top: 3px; }
.hh-badge { display: inline-block; padding: 5px 9px; border-radius: 20px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.hh-green { background: #e8f7ee; color: #21834a; }
.hh-blue { background: #e8f1fb; color: #1e5fa8; }
.hh-orange { background: #fff4e0; color: #a35f00; }
.hh-red { background: #fdeceb; color: #b42318; }
.hh-gray { background: #f1f3f5; color: #667085; }
.hh-actions { display: flex; gap: 12px; align-items: center; white-space: nowrap; }
.hh-actions form { display: inline; }
.hh-actions a, .hh-actions button { padding: 0; border: 0; background: none; color: #1e4e79; font: inherit; font-size: 12px; text-decoration: none; cursor: pointer; }
.hh-actions a:hover, .hh-actions button:hover { text-decoration: underline; }
.hh-actions .hh-danger-link { color: #c0392b; }
.hh-empty { padding: 30px 16px; color: #667085; text-align: center; }
.hh-pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 15px 16px; background: #fff; border: 1px solid #e3e8ee; border-top: 0; border-radius: 0 0 8px 8px; color: #667085; font-size: 13px; }
.hh-pages { display: flex; gap: 6px; }
.hh-pages a, .hh-pages span { min-width: 34px; padding: 8px 10px; border: 1px solid #e0e5eb; border-radius: 5px; color: #344054; text-align: center; text-decoration: none; }
.hh-pages .current { background: #1e4e79; border-color: #1e4e79; color: #fff; }
.hh-alert { padding: 12px 15px; margin-bottom: 15px; border: 1px solid; border-radius: 6px; font-size: 14px; line-height: 1.55; }
.hh-alert.error { background: #fff5f4; border-color: #f3c6c2; color: #a1261c; }
.hh-alert.success { background: #effaf3; border-color: #b6e2c4; color: #18713c; }
.hh-alert.warning { background: #fff9e9; border-color: #f0dda6; color: #775b0b; }
.hh-alert ul { margin: 0; padding-left: 20px; }
.hh-card { background: #fff; border: 1px solid #e2e8ef; border-radius: 8px; padding: 22px; box-shadow: 0 2px 8px rgba(27,55,80,.04); margin-bottom: 18px; }
.hh-card h3 { color: #27364b; font-size: 16px; margin-bottom: 14px; }
.hh-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 20px; }
.hh-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.hh-field.full { grid-column: 1 / -1; }
.hh-field label { color: #344054; font-size: 13px; font-weight: 700; }
.hh-field input, .hh-field select, .hh-field textarea { width: 100%; min-height: 42px; padding: 10px 12px; border: 1px solid #d5dce5; border-radius: 6px; background: #fff; color: #27364b; font-size: 14px; font-family: inherit; }
.hh-field textarea { min-height: 96px; resize: vertical; }
.hh-field input:focus, .hh-field select:focus, .hh-field textarea:focus { outline: 0; border-color: #1e4e79; box-shadow: 0 0 0 3px rgba(30,78,121,.12); }
.hh-help { color: #7a8492; font-size: 12px; }
.hh-form-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; grid-column: 1 / -1; }
.hh-detail { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px 20px; }
.hh-detail span { display: block; color: #667085; font-size: 12px; margin-bottom: 4px; }
.hh-detail strong { color: #26384b; font-size: 14px; font-weight: 600; word-break: break-word; }
.hh-cols { display: grid; grid-template-columns: 2fr 1fr; gap: 18px; align-items: start; }
.hh-tabs { display: flex; gap: 6px; margin-bottom: 16px; flex-wrap: wrap; }
.hh-tabs a { padding: 9px 15px; border: 1px solid #d5dce5; border-radius: 6px; background: #fff; color: #344054; text-decoration: none; font-size: 14px; }
.hh-tabs a.active { background: #1e4e79; border-color: #1e4e79; color: #fff; font-weight: 700; }
.hh-tabs .count { background: #c0392b; color: #fff; border-radius: 10px; padding: 1px 7px; font-size: 11px; margin-left: 5px; }
.hh-note { margin-top: 14px; padding: 12px 14px; border-radius: 6px; background: #f5f8fb; color: #586779; font-size: 13px; line-height: 1.6; }
.hh-text { white-space: pre-wrap; line-height: 1.6; color: #344054; font-size: 14px; }
.hh-timeline { list-style: none; border-left: 2px solid #d5dce5; margin-left: 6px; padding-left: 18px; }
.hh-timeline li { position: relative; margin-bottom: 14px; font-size: 13px; color: #475467; }
.hh-timeline li::before { content: ''; position: absolute; left: -25px; top: 3px; width: 10px; height: 10px; border-radius: 50%; background: #1e4e79; }
.hh-timeline li.pending::before { background: #d0d5dd; }
.hh-timeline li small { display: block; color: #98a2b3; }
@media (max-width: 900px) { .hh-cols { grid-template-columns: 1fr; } }
@media (max-width: 760px) { .hh-form { grid-template-columns: 1fr; } .hh-field.full { grid-column: auto; } .hh-toolbar { flex-direction: column; align-items: stretch; } .hh-pagination { flex-direction: column; align-items: flex-start; } }
CSS;
}

// In danh sách lỗi (mảng chuỗi)
function hhErrors(array $errors): void
{
    if ($errors) {
        echo '<div class="hh-alert error"><ul>';
        foreach ($errors as $e) {
            echo '<li>' . hhE($e) . '</li>';
        }
        echo '</ul></div>';
    }
}

// Phân trang: trả về HTML
function hhPagination(int $page, int $totalPages, array $query, string $base = ''): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $link = function ($p) use ($query, $base) { return $base . '?' . hhE(http_build_query($query + array('page' => $p))); };
    $h = '<nav class="hh-pagination"><span>Trang ' . $page . ' / ' . $totalPages . '</span><div class="hh-pages">';
    if ($page > 1) { $h .= '<a href="' . $link($page - 1) . '">‹</a>'; }
    for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++) {
        $h .= $p === $page ? '<span class="current">' . $p . '</span>' : '<a href="' . $link($p) . '">' . $p . '</a>';
    }
    if ($page < $totalPages) { $h .= '<a href="' . $link($page + 1) . '">›</a>'; }
    return $h . '</div></nav>';
}
