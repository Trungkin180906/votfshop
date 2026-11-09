<?php
/**
 * File khởi tạo - được require ở đầu MỌI trang.
 * Nạp cấu hình, mở session, kết nối CSDL và các hàm dùng chung.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,     // JavaScript không đọc được cookie phiên
        'samesite' => 'Lax',
    ]);
    session_name('VOLTSESSID');
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

/** Tự xác định đường dẫn gốc của website (vd: /voltshop/) */
function detect_base_url(): string
{
    if (BASE_URL_OVERRIDE !== '') {
        return rtrim(BASE_URL_OVERRIDE, '/') . '/';
    }
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(ROOT_PATH);
    if ($docRoot && $appRoot && stripos($appRoot, $docRoot) === 0) {
        $rel = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        return rtrim($rel, '/') . '/';
    }
    return '/';
}
define('BASE_URL', detect_base_url());

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/components.php';
require_once __DIR__ . '/order-helpers.php';
