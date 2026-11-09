<?php
/**
 * ĐĂNG XUẤT (có kiểm tra token để tránh bị đăng xuất bởi link giả mạo)
 */
require __DIR__ . '/includes/init.php';

if (hash_equals(csrf_token(), (string) ($_GET['token'] ?? ''))) {
    logout_user();
    flash('success', 'Bạn đã đăng xuất.');
}
redirect('');
