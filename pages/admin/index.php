
<?php
require_once __DIR__ . '/../../includes/auth.php';
$currentUser = hhRequireAuth();
$tenDangNhap = $currentUser['username'];
$vaiTro = $currentUser['role'];

if ($vaiTro === 'NhanVien') {
    header("Location: /HappyHome/pages/nhanvien/index.php");
    exit();
}
if ($vaiTro === 'KhachThue') {
    header("Location: /HappyHome/pages/khachthue/index.php");
    exit();
}
if (!in_array($vaiTro, array('QuanLy', 'Admin'), true)) {
    session_unset();
    session_destroy();
    header("Location: /HappyHome/welcome.php");
    exit();
}

require_once __DIR__ . '/../../includes/navigation.php';
$menu = hhAdminMenu();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HappyHome - Dashboard</title>

    <link rel="stylesheet" href="/HappyHome/assets/css/app.css">
</head>

<body>

    <div class="container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="logo">
                Happy<span>Home.</span>
            </div>

            <p class="menu-title">MENU CHÍNH</p>

            <nav>
                <?php foreach ($menu as $item): ?>
                    <a href="<?php echo htmlspecialchars($item['url']); ?>"
                       class="<?php echo $item['url'] == '/HappyHome/pages/admin/index.php' ? 'active' : ''; ?>">

                        <span><?php echo $item['icon']; ?></span>
                        <?php echo htmlspecialchars($item['name']); ?>

                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-bottom">
                <a href="/HappyHome/auth/logout.php" class="logout">
                    🚪 Đăng xuất
                </a>
            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <header class="topbar">
                <div>
                    <h2>Tổng quan</h2>
                    <p>Chào mừng bạn đến với hệ thống HappyHome</p>
                </div>

                <div class="user-info">
                    <div class="avatar">👤</div>

                    <div>
                        <strong>
                            <?php echo htmlspecialchars($tenDangNhap); ?>
                        </strong>

                        <p>
                            <?php echo $vaiTro === 'Admin' ? 'Admin' : 'Quản lý'; ?>
                        </p>
                    </div>
                </div>
            </header>


            <!-- WELCOME -->
            <section class="welcome-banner">
                <div>
                    <h1>Xin chào, <?php echo htmlspecialchars($tenDangNhap); ?>!</h1>
                    <p>Chúc bạn có một ngày làm việc hiệu quả.</p>
                </div>

                <span>🏡</span>
            </section>


            <!-- STATISTICS -->
            <section class="section">
                <h3>Tổng quan hệ thống</h3>

                <div class="dashboard-cards">

                        <div class="card">
                            <span>🏠</span>
                            <h3>Quản lý phòng</h3>
                            <p>Theo dõi tình trạng phòng trọ</p>
                            <a href="/HappyHome/pages/admin/quanlyphong/index.php">Truy cập →</a>
                        </div>

                        <div class="card">
                            <span>👥</span>
                            <h3>Khách thuê</h3>
                            <p>Quản lý thông tin khách thuê</p>
                            <a href="/HappyHome/pages/admin/quanlykhachthue/index.php">Truy cập →</a>
                        </div>

                        <div class="card">
                            <span>👨‍💼</span>
                            <h3>Nhân viên</h3>
                            <p>Quản lý thông tin nhân viên</p>
                            <a href="/HappyHome/pages/admin/quanlynhanvien/index.php">Truy cập →</a>
                        </div>

                        <div class="card">
                            <span>💰</span>
                            <h3>Thu chi</h3>
                            <p>Theo dõi doanh thu và chi phí</p>
                            <a href="/HappyHome/pages/admin/quanlytaichinh/thuchi.php">Truy cập →</a>
                        </div>

                </div>
            </section>

            <footer>
                © 2026 HappyHome - Hệ thống quản lý nhà trọ
            </footer>

        </main>

    </div>

</body>
</html>
