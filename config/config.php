<?php
/**
 * ------------------------------------------------------------------
 *  CẤU HÌNH CHUNG - sửa thông tin CSDL cho đúng với máy của bạn
 * ------------------------------------------------------------------
 *  XAMPP mặc định: user "root", mật khẩu rỗng.
 *  Khi deploy lên hosting: đổi DB_HOST / DB_NAME / DB_USER / DB_PASS theo hosting.
 */
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'voltshop');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

/** Tên & thông tin cửa hàng */
define('SITE_NAME', 'VoltShop');
define('SITE_SLOGAN', 'Công nghệ chính hãng, giá sốc mỗi ngày');
define('HOTLINE', '1800 6868');
define('HOTLINE_TECH', '1800 6869');
define('SUPPORT_EMAIL', 'hotro@voltshop.vn');

/**
 * Đường dẫn gốc của website. Để trống thì hệ thống tự nhận
 * (ví dụ http://localhost/voltshop/ -> "/voltshop/").
 * Nếu bị sai đường dẫn CSS/ảnh, hãy điền tay, ví dụ: '/voltshop/'
 */
define('BASE_URL_OVERRIDE', '');

/** Phí vận chuyển & ngưỡng miễn phí vận chuyển (VNĐ) */
define('SHIPPING_FEE', 30000);
define('FREE_SHIP_FROM', 500000);

/** Upload: dung lượng tối đa mỗi ảnh (byte) và số ảnh tối đa mỗi lần */
define('UPLOAD_MAX_SIZE', 3 * 1024 * 1024);
define('UPLOAD_MAX_FILES', 10);

/** Số bản ghi mỗi trang */
define('PER_PAGE_SHOP', 20);
define('PER_PAGE_BLOG', 9);
define('PER_PAGE_ADMIN', 12);

/** Số sản phẩm tối đa trong trang so sánh */
define('COMPARE_MAX', 3);

/** Thông tin chuyển khoản hiển thị khi thanh toán (dữ liệu mẫu) */
define('BANK_INFO', 'Ngân hàng ABC - STK 0123 456 789 - Chủ TK: CONG TY VOLTSHOP');

/** Hệ thống cửa hàng (nhận hàng tại cửa hàng) */
define('STORES', [
    'VoltShop Nguyễn Huệ - 68 Nguyễn Huệ, Quận 1, TP.HCM',
    'VoltShop Cầu Giấy - 241 Cầu Giấy, Hà Nội',
    'VoltShop Hải Châu - 120 Lê Duẩn, Đà Nẵng',
]);

/** Hạng thành viên theo tổng chi tiêu (đơn hoàn thành) */
define('MEMBER_TIERS', [
    ['name' => 'Thành viên', 'from' => 0,          'color' => '#64748b'],
    ['name' => 'Bạc',        'from' => 5000000,    'color' => '#94a3b8'],
    ['name' => 'Vàng',       'from' => 20000000,   'color' => '#e0a800'],
    ['name' => 'Kim cương',  'from' => 50000000,   'color' => '#1844f5'],
]);

/** Hiện ô "Tài khoản dùng thử" ở trang đăng nhập */
define('SHOW_DEMO_ACCOUNTS', true);

date_default_timezone_set('Asia/Ho_Chi_Minh');
