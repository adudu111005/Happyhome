<?php
function hhRoleFooter(): void
{
    echo '</section><footer>© 2026 HappyHome - Hệ thống quản lý nhà trọ</footer></main></div>'
        . '<script src="/HappyHome/assets/js/script.js" defer></script></body></html>';
}

function hhAdminFooter(): void
{
    hhRoleFooter();
}

function hhKhachFooter(): void
{
    hhRoleFooter();
}

function hienThiDongKhungNhanVien()
{
    hhRoleFooter();
}