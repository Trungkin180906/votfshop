<?php
/**
 * API SO SÁNH (AJAX): danh sách so sánh lưu trong session, tối đa COMPARE_MAX sản phẩm cùng danh mục
 */
require __DIR__ . '/../includes/init.php';

if (!is_post()) {
    json_response(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
}
verify_csrf();
$action = (string) input('action');
$pid = (int) input('product_id');
$ids = compare_ids();
$message = '';

if ($action === 'clear') {
    $ids = [];
} elseif ($action === 'remove') {
    $ids = array_values(array_diff($ids, [$pid]));
} elseif ($action === 'toggle') {
    $product = db_one('SELECT id, name, category_id FROM products WHERE id = ? AND status = 1', [$pid]);
    if (!$product) {
        json_response(['ok' => false, 'message' => 'Sản phẩm không tồn tại.'], 404);
    }
    if (in_array($pid, $ids, true)) {
        $ids = array_values(array_diff($ids, [$pid]));
        $message = 'Đã bỏ “' . $product['name'] . '” khỏi danh sách so sánh.';
    } else {
        if ($ids) {
            $cat = (int) db_value('SELECT category_id FROM products WHERE id = ?', [$ids[0]]);
            if ($cat !== (int) $product['category_id']) {
                json_response(['ok' => false, 'message' => 'Chỉ so sánh được các sản phẩm cùng danh mục. Hãy xóa danh sách hiện tại trước.']);
            }
        }
        if (count($ids) >= COMPARE_MAX) {
            json_response(['ok' => false, 'message' => 'Chỉ so sánh tối đa ' . COMPARE_MAX . ' sản phẩm cùng lúc.']);
        }
        $ids[] = $pid;
        $message = 'Đã thêm “' . $product['name'] . '” vào so sánh.';
    }
}
$_SESSION['compare'] = $ids;
json_response(['ok' => true, 'ids' => $ids, 'message' => $message, 'html' => render_compare_bar(get_products_by_ids($ids))]);
