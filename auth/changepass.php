<?php
require_once __DIR__ . '/../includes/auth.php';

$currentUser = hhRequireRole(array('QuanLy', 'Admin', 'NhanVien', 'KhachThue'));
$vaiTro = $currentUser['role'];

if ($vaiTro === 'QuanLy' || $vaiTro === 'Admin') {
    require_once __DIR__ . '/../includes/admin.php';
} elseif ($vaiTro === 'NhanVien') {
    require_once __DIR__ . '/../includes/nhanvien.php';
} else {
    require_once __DIR__ . '/../includes/khachthue.php';
}

$errors = array();
$self = '/HappyHome/auth/changepass.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = isset($_POST['mat_khau_hien_tai']) && is_string($_POST['mat_khau_hien_tai'])
        ? $_POST['mat_khau_hien_tai'] : '';
    $new = isset($_POST['mat_khau_moi']) && is_string($_POST['mat_khau_moi'])
        ? $_POST['mat_khau_moi'] : '';
    $confirm = isset($_POST['xac_nhan_mat_khau']) && is_string($_POST['xac_nhan_mat_khau'])
        ? $_POST['xac_nhan_mat_khau'] : '';

    if (!hhCheckCsrf()) {
        $errors[] = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    }
    if ($current === '' || $new === '' || $confirm === '') {
        $errors[] = 'Vui lòng nhập đầy đủ các trường mật khẩu.';
    }
    if ($new !== '' && strlen($new) < 6) {
        $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    }
    if ($new !== $confirm) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if (!$errors) {
        $stmt = $conn->prepare(
            'SELECT MatKhau FROM taikhoan WHERE MaTaiKhoan = ? AND VaiTro = ? LIMIT 1'
        );
        $stmt->bind_param('is', $maTaiKhoan, $vaiTro);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$account || !password_verify($current, $account['MatKhau'])) {
            $errors[] = 'Mật khẩu hiện tại không chính xác.';
        } else {
            $passwordHash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'UPDATE taikhoan SET MatKhau = ? WHERE MaTaiKhoan = ? AND VaiTro = ?'
            );
            $stmt->bind_param('sis', $passwordHash, $maTaiKhoan, $vaiTro);
            $stmt->execute();
            $changed = $stmt->affected_rows;
            $stmt->close();

            if ($changed === 1) {
                hhFlash('success', 'Đổi mật khẩu thành công.');
                hhRedirect($self);
            }
            $errors[] = 'Không thể đổi mật khẩu. Vui lòng thử lại.';
        }
    }
}

$isEmployee = $vaiTro === 'NhanVien';
if ($isEmployee) {
    hienThiKhungNhanVien('Đổi mật khẩu', 'password');
    foreach ($errors as $error) {
        echo '<div class="notice error">' . hhE($error) . '</div>';
    }
    echo '<div class="panel" style="max-width:620px"><form method="post">';
} elseif ($vaiTro === 'KhachThue') {
    hhKhachHeader('Đổi mật khẩu', 'Cập nhật mật khẩu đăng nhập', $self);
    hhErrors($errors);
    echo '<div class="hh-card" style="max-width:620px"><h3>Đổi mật khẩu</h3>'
        . '<form method="post" class="hh-form" style="grid-template-columns:1fr">';
} else {
    hhAdminHeader('Đổi mật khẩu', 'Cập nhật mật khẩu đăng nhập', 'Đổi mật khẩu');
    hhErrors($errors);
    echo '<div class="hh-card" style="max-width:620px"><h3>Đổi mật khẩu</h3>'
        . '<form method="post" class="hh-form" style="grid-template-columns:1fr">';
}

echo hhCsrfField();
$fields = array(
    array('mat_khau_hien_tai', 'Mật khẩu hiện tại', 'current-password', ''),
    array('mat_khau_moi', 'Mật khẩu mới', 'new-password', ' minlength="6"'),
    array('xac_nhan_mat_khau', 'Xác nhận mật khẩu mới', 'new-password', ' minlength="6"'),
);

foreach ($fields as $field) {
    if ($isEmployee) {
        echo '<div class="form-group"><label for="' . $field[0] . '">' . $field[1] . '</label>'
            . '<input class="form-control" id="' . $field[0] . '" name="' . $field[0]
            . '" type="password" autocomplete="' . $field[2] . '"' . $field[3] . ' required></div>';
    } else {
        echo '<div class="hh-field"><label for="' . $field[0] . '">' . $field[1] . '</label>'
            . '<input id="' . $field[0] . '" name="' . $field[0]
            . '" type="password" autocomplete="' . $field[2] . '"' . $field[3] . ' required></div>';
    }
}

if ($isEmployee) {
    echo '<button class="btn" type="submit">Cập nhật mật khẩu</button></form></div>';
    hienThiDongKhungNhanVien();
} else {
    echo '<div class="hh-form-actions"><button class="hh-btn" type="submit">Cập nhật mật khẩu</button></div>'
        . '</form></div>';
    if ($vaiTro === 'KhachThue') {
        hhKhachFooter();
    } else {
        hhAdminFooter();
    }
}
