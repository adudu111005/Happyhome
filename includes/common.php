<?php
// Hàm và hằng số dùng chung cho các trang.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Hàm tiện ích ---------- */
function hhE($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function hhMoney($v): string
{
    return number_format((float) $v, 0, ',', '.') . ' đ';
}

function hhDate($v, string $fmt = 'd/m/Y'): string
{
    return ($v && $v !== '0000-00-00')
        ? date($fmt, strtotime((string) $v))
        : '—';
}

function hhPost(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

function hhGet(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function hhInt($v): int
{
    $i = filter_var($v, FILTER_VALIDATE_INT);
    return ($i === false || $i < 0) ? 0 : (int) $i;
}

function hhValidDate(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

if (!isset($_SESSION['csrf_hh'])) {
    $_SESSION['csrf_hh'] = bin2hex(random_bytes(32));
}
function hhCsrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . hhE($_SESSION['csrf_hh']) . '">';
}

function hhCheckCsrf(): bool
{
    $s = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return hash_equals($_SESSION['csrf_hh'], $s);
}

function hhFlash(string $type, string $text): void
{
    $_SESSION['hh_flash'] = array('type' => $type, 'text' => $text);
}

function hhTakeFlash(): ?array
{
    $f = $_SESSION['hh_flash'] ?? null;
    unset($_SESSION['hh_flash']);
    return is_array($f) ? $f : null;
}

function hhRedirect(string $url): void
{
    header('Location: ' . $url);
    exit();
}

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

function hhBadge(string $text, string $class): string
{
    return '<span class="hh-badge hh-' . hhE($class) . '">' . hhE($text) . '</span>';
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
