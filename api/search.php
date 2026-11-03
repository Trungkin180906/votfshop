<?php
/**
 * API GỢI Ý TÌM KIẾM (AJAX) - trả về tối đa 6 sản phẩm khớp từ khóa
 */
require __DIR__ . '/../includes/init.php';

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_response(['items' => []]);
}
$params = [];
$where = search_condition($q, $params);
$items = [];
foreach (get_products($where, $params, 'p.sold DESC', 6) as $p) {
    $pr = product_pricing($p);
    $items[] = [
        'name'     => $p['name'],
        'url'      => product_url($p),
        'image'    => upload_url($p['image']),
        'price'    => $pr['price'],
        'original' => $pr['original'],
    ];
}
json_response(['items' => $items]);
