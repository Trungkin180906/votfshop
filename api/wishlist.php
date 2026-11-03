<?php
/**
 * API YÊU THÍCH (AJAX): thêm / bỏ sản phẩm khỏi danh sách yêu thích
 */
require __DIR__ . '/../includes/init.php';

if (!is_post()) {
    json_response(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
}
verify_csrf();
$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Vui lòng đăng nhập để lưu sản phẩm yêu thích.'], 401);
}
$pid = (int) input('product_id');
$product = db_one('SELECT id, name FROM products WHERE id = ? AND status = 1', [$pid]);
if (!$product) {
    json_response(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], 404);
}
if (db_value('SELECT COUNT(*) FROM wishlists WHERE user_id = ? AND product_id = ?', [$user['id'], $pid])) {
    db_query('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?', [$user['id'], $pid]);
    json_response(['ok' => true, 'added' => false, 'message' => 'Đã bỏ “' . $product['name'] . '” khỏi danh sách yêu thích.']);
}
db_insert('wishlists', ['user_id' => $user['id'], 'product_id' => $pid]);
json_response(['ok' => true, 'added' => true, 'message' => 'Đã thêm “' . $product['name'] . '” vào danh sách yêu thích.']);
