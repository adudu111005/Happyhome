
<?php
require_once __DIR__ . "/../../includes/auth.php";
$currentUser = hhRequireRole(array('KhachThue'));
require_once __DIR__ . "/../../includes/common.php";
require_once __DIR__ . "/../../includes/navigation.php";
require_once __DIR__ . "/../../includes/header.php";
require_once __DIR__ . "/../../includes/footer.php";

if ($currentUser['username'] !== '') {
    $tenHienThi = $currentUser['username'];
} else {
    $tenHienThi = 'Khách thuê';
}
hhKhachHeader('Trang chủ', 'Chào mừng bạn đến với HappyHome', '/HappyHome/pages/khachthue/index.php');
?>

            <section class="welcome-banner">
                <div>
                    <h1>Xin chào, <?php echo hhE($tenHienThi); ?>!</h1>
                    <p>
                        Chào mừng bạn đến với HappyHome. Tại đây, bạn có thể theo dõi
                        thông tin thuê phòng, hợp đồng và các khoản thanh toán.
                    </p>
                </div>
                <span>🏡</span>
            </section>

            <section class="section">
                <h3>Các chức năng của bạn</h3>
                <div class="dashboard-cards">
                    <div class="card">
                        <span>🔍</span>
                        <h3>Tìm kiếm phòng</h3>
                        <p>Xem thông tin và tìm kiếm phòng trọ phù hợp.</p>
                        <a href="phong.php">Xem chi tiết →</a>
                    </div>
                    <div class="card">
                        <span>📄</span>
                        <h3>Hợp đồng của tôi</h3>
                        <p>Theo dõi thông tin và thời hạn hợp đồng thuê.</p>
                        <a href="hopdong.php">Xem chi tiết →</a>
                    </div>
                    <div class="card">
                        <span>🧾</span>
                        <h3>Hóa đơn và thanh toán</h3>
                        <p>Kiểm tra hóa đơn và lịch sử thanh toán.</p>
                        <a href="hoadon.php">Xem chi tiết →</a>
                    </div>
                    <div class="card">
                        <span>📩</span>
                        <h3>Kiến nghị / Báo sự cố</h3>
                        <p>Gửi phản hồi hoặc báo cáo vấn đề trong quá trình thuê.</p>
                        <a href="kiennghi.php">Gửi phản hồi →</a>
                    </div>
                    <div class="card">
                        <span>👤</span>
                        <h3>Thông tin cá nhân</h3>
                        <p>Xem và quản lý thông tin tài khoản của bạn.</p>
                        <a href="thongtin.php">Xem chi tiết →</a>
                    </div>
                </div>
            </section>

            <div class="hh-note">
                <strong>Lưu ý dành cho khách thuê</strong>
                <p>
                    Vui lòng kiểm tra hóa đơn và thanh toán đúng thời hạn.
                    Nếu gặp vấn đề về phòng hoặc dịch vụ, bạn có thể gửi
                    kiến nghị để nhân viên HappyHome hỗ trợ.
                </p>
            </div>

<?php hhKhachFooter(); ?>
