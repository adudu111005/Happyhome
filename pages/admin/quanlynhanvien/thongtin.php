<?php
require_once __DIR__ . '/../../../includes/admin.php';

$self = '/HappyHome/pages/admin/quanlynhanvien/thongtin.php';
$errors = array();
$form = array(
    'HoTen' => '',
    'ChucVu' => '',
    'SoDienThoai' => '',
    'Email' => '',
    'DiaChi' => '',
    'NgayVaoLam' => date('Y-m-d'),
    'TenDangNhap' => ''
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $form[$key] = hhPost($key);
    }
    $password = isset($_POST['MatKhau']) && is_string($_POST['MatKhau']) ? $_POST['MatKhau'] : '';
    $phone = $form['SoDienThoai'];
    $email = $form['Email'];

    if (!hhCheckCsrf()) {
        $errors[] = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    }
    if ($form['HoTen'] === '' || mb_strlen($form['HoTen'], 'UTF-8') > 100) {
        $errors[] = 'Họ tên là bắt buộc và tối đa 100 ký tự.';
    }
    if (!in_array($form['ChucVu'], array('KyThuat', 'VeSinh'), true)) {
        $errors[] = 'Vui lòng chọn bộ phận hợp lệ.';
    }
    if ($phone !== '' && !preg_match('/^[0-9]{10,15}$/', $phone)) {
        $errors[] = 'Số điện thoại phải gồm 10 đến 15 chữ số.';
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 100)) {
        $errors[] = 'Email không hợp lệ hoặc dài quá 100 ký tự.';
    }
    if (mb_strlen($form['DiaChi'], 'UTF-8') > 255) {
        $errors[] = 'Địa chỉ tối đa 255 ký tự.';
    }
    if (!hhValidDate($form['NgayVaoLam'])) {
        $errors[] = 'Ngày vào làm không hợp lệ.';
    }
    if (!preg_match('/^[A-Za-z0-9_.@+-]{3,50}$/', $form['TenDangNhap'])) {
        $errors[] = 'Tên đăng nhập phải dài 3 đến 50 ký tự và chỉ gồm chữ, số hoặc . _ @ + -.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự.';
    }

    if (!$errors) {
        $transactionStarted = false;
        try {
            $check = $conn->prepare('SELECT MaTaiKhoan FROM taikhoan WHERE TenDangNhap = ? LIMIT 1');
            $check->bind_param('s', $form['TenDangNhap']);
            $check->execute();
            $usernameExists = $check->get_result()->num_rows > 0;
            $check->close();

            if ($usernameExists) {
                $errors[] = 'Tên đăng nhập đã được sử dụng.';
            } else {
                $conn->begin_transaction();
                $transactionStarted = true;

                $employee = $conn->prepare(
                    "INSERT INTO nhanvien
                        (HoTen, SoDienThoai, Email, DiaChi, ChucVu, NgayVaoLam, TrangThai)
                     VALUES (?, ?, ?, ?, ?, ?, 'DangLam')"
                );
                $employee->bind_param(
                    'ssssss',
                    $form['HoTen'],
                    $form['SoDienThoai'],
                    $form['Email'],
                    $form['DiaChi'],
                    $form['ChucVu'],
                    $form['NgayVaoLam']
                );
                $employee->execute();
                $maNhanVien = (int) $conn->insert_id;
                $employee->close();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $account = $conn->prepare(
                    "INSERT INTO taikhoan
                        (TenDangNhap, MatKhau, VaiTro, MaNhanVien, TrangThai, SoDienThoai)
                     VALUES (?, ?, 'NhanVien', ?, 'HoatDong', ?)"
                );
                $account->bind_param('ssis', $form['TenDangNhap'], $passwordHash, $maNhanVien, $phone);
                $account->execute();
                $account->close();

                $conn->commit();
                $transactionStarted = false;
                hhFlash('success', 'Đã thêm nhân viên và tài khoản đăng nhập.');
                hhRedirect('/HappyHome/pages/admin/quanlynhanvien/index.php');
            }
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            if ((int) $exception->getCode() === 1062) {
                $errors[] = 'Tên đăng nhập đã được sử dụng.';
            } else {
                error_log('Không thể thêm nhân viên: ' . $exception->getMessage());
                $errors[] = 'Không thể thêm nhân viên. Vui lòng thử lại.';
            }
        }
    }
}

hhAdminHeader('Thêm nhân viên', 'Tạo hồ sơ và tài khoản cho nhân viên', 'Nhân viên');
hhErrors($errors);
?>
<div class="hh-heading">
    <div>
        <h1>Thêm nhân viên</h1>
        <p>Nhân viên sẽ dùng tài khoản này để đăng nhập hệ thống.</p>
    </div>
    <a class="hh-btn secondary" href="index.php">Quay lại danh sách</a>
</div>

<div class="hh-card">
    <form method="post" class="hh-form">
        <?php echo hhCsrfField(); ?>
        <div class="hh-field">
            <label for="HoTen">Họ tên *</label>
            <input id="HoTen" name="HoTen" type="text" maxlength="100" required value="<?php echo hhE($form['HoTen']); ?>">
        </div>
        <div class="hh-field">
            <label for="ChucVu">Bộ phận *</label>
            <select id="ChucVu" name="ChucVu" required>
                <option value="">-- Chọn bộ phận --</option>
                <option value="KyThuat" <?php echo $form['ChucVu'] === 'KyThuat' ? 'selected' : ''; ?>>Kỹ thuật</option>
                <option value="VeSinh" <?php echo $form['ChucVu'] === 'VeSinh' ? 'selected' : ''; ?>>Vệ sinh</option>
            </select>
        </div>
        <div class="hh-field">
            <label for="SoDienThoai">Số điện thoại</label>
            <input id="SoDienThoai" name="SoDienThoai" type="tel" maxlength="15" value="<?php echo hhE($form['SoDienThoai']); ?>">
        </div>
        <div class="hh-field">
            <label for="Email">Email</label>
            <input id="Email" name="Email" type="email" maxlength="100" value="<?php echo hhE($form['Email']); ?>">
        </div>
        <div class="hh-field">
            <label for="DiaChi">Địa chỉ</label>
            <input id="DiaChi" name="DiaChi" type="text" maxlength="255" value="<?php echo hhE($form['DiaChi']); ?>">
        </div>
        <div class="hh-field">
            <label for="NgayVaoLam">Ngày vào làm *</label>
            <input id="NgayVaoLam" name="NgayVaoLam" type="date" required value="<?php echo hhE($form['NgayVaoLam']); ?>">
        </div>
        <div class="hh-field">
            <label for="TenDangNhap">Tên đăng nhập *</label>
            <input id="TenDangNhap" name="TenDangNhap" type="text" maxlength="50" required value="<?php echo hhE($form['TenDangNhap']); ?>">
        </div>
        <div class="hh-field">
            <label for="MatKhau">Mật khẩu *</label>
            <input id="MatKhau" name="MatKhau" type="password" minlength="8" required>
        </div>
        <div class="hh-form-actions">
            <button class="hh-btn" type="submit">Lưu nhân viên</button>
            <a class="hh-btn secondary" href="index.php">Hủy</a>
        </div>
    </form>
</div>
<?php hhAdminFooter(); ?>