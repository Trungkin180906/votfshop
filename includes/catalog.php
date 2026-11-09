<?php
/**
 * NGHIỆP VỤ SẢN PHẨM
 *  - Truy vấn sản phẩm (kèm hãng, danh mục, ảnh chính, điểm đánh giá)
 *  - Tính giá bán: giá gốc -> giá khuyến mãi -> giá Flash Sale
 *  - Flash Sale theo khung giờ hằng ngày
 *  - Mã giảm giá, danh sách yêu thích, so sánh, sản phẩm đã xem
 */

/* ============================== TRUY VẤN SẢN PHẨM ============================== */

/** Câu SELECT sản phẩm dùng lại ở nhiều trang */
function product_select_sql(): string
{
    return "SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, b.slug AS brand_slug,
        (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id
            ORDER BY pi.is_primary DESC, pi.sort_order, pi.id LIMIT 1) AS image,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 1) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 1) AS review_count,
        (SELECT GROUP_CONCAT(DISTINCT v.version ORDER BY v.sort_order SEPARATOR '|') FROM product_variants v
            WHERE v.product_id = p.id AND v.version <> '') AS versions
        FROM products p
        JOIN categories c ON c.id = p.category_id
        JOIN brands b ON b.id = p.brand_id";
}

/** Lấy danh sách sản phẩm đang bán theo điều kiện */
function get_products(string $where = '1', array $params = [], string $order = 'p.id DESC', int $limit = 10): array
{
    return db_all(product_select_sql() . " WHERE p.status = 1 AND c.status = 1 AND b.status = 1 AND ($where) ORDER BY $order LIMIT " . (int) $limit, $params);
}

/** Lấy sản phẩm theo danh sách id, giữ đúng thứ tự truyền vào */
function get_products_by_ids(array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(product_select_sql() . " WHERE p.status = 1 AND p.id IN ($in)", $ids);
    $byId = [];
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }
    $out = [];
    foreach ($ids as $id) {
        if (isset($byId[$id])) {
            $out[] = $byId[$id];
        }
    }
    return $out;
}

/** Danh mục đang hiển thị kèm số sản phẩm */
function get_categories(): array
{
    static $cats = null;
    if ($cats === null) {
        $cats = db_all("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS product_count
            FROM categories c WHERE c.status = 1 ORDER BY c.sort_order, c.name");
    }
    return $cats;
}

/** Thương hiệu đang hiển thị kèm số sản phẩm */
function get_brands(): array
{
    static $brands = null;
    if ($brands === null) {
        $brands = db_all("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id AND p.status = 1) AS product_count
            FROM brands b WHERE b.status = 1 ORDER BY b.sort_order, b.name");
    }
    return $brands;
}

/** Các thương hiệu có sản phẩm trong một danh mục (dùng cho menu & bộ lọc) */
function category_brands(int $categoryId): array
{
    static $cache = [];
    if (!isset($cache[$categoryId])) {
        $cache[$categoryId] = db_all("SELECT b.id, b.name, b.slug, b.logo, b.color, COUNT(p.id) AS product_count
            FROM brands b JOIN products p ON p.brand_id = b.id AND p.status = 1
            WHERE p.category_id = ? AND b.status = 1 GROUP BY b.id, b.name, b.slug, b.logo, b.color, b.sort_order ORDER BY b.sort_order, b.name", [$categoryId]);
    }
    return $cache[$categoryId];
}

/** Đồng bộ giá / tồn kho / đã bán của sản phẩm từ các biến thể */
function sync_product_summary(int $productId): void
{
    $vars = db_all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order, id', [$productId]);
    if (!$vars) {
        db_query('UPDATE products SET price = 0, sale_price = NULL, stock = 0 WHERE id = ?', [$productId]);
        return;
    }
    $inStock = array_filter($vars, function ($v) { return (int) $v['stock'] > 0; });
    $pool = $inStock ?: $vars;
    usort($pool, function ($a, $b) { return base_price($a) <=> base_price($b); });
    $best = reset($pool);
    db_query('UPDATE products SET price = ?, sale_price = ?, stock = ?, sold = ? WHERE id = ?', [
        $best['price'], $best['sale_price'],
        array_sum(array_column($vars, 'stock')), array_sum(array_column($vars, 'sold')), $productId,
    ]);
}

/** Nhãn biến thể: "256GB - Titan Xanh" */
function variant_label(array $v): string
{
    return implode(' - ', array_filter([trim((string) ($v['version'] ?? '')), trim((string) ($v['color'] ?? ''))], 'strlen'));
}

/* ============================== GIÁ BÁN ============================== */

/** Giá trước Flash Sale = giá khuyến mãi (nếu có) hoặc giá gốc */
function base_price(array $row): int
{
    $price = (int) $row['price'];
    $sale = isset($row['sale_price']) && $row['sale_price'] !== null ? (int) $row['sale_price'] : 0;
    return ($sale > 0 && $sale < $price) ? $sale : $price;
}

/** Giá Flash Sale, làm tròn xuống hàng nghìn */
function flash_price(int $base, int $percent): int
{
    return (int) (floor($base * (100 - $percent) / 100 / 1000) * 1000);
}

/**
 * Giá hiển thị của một dòng có cột price / sale_price (sản phẩm hoặc biến thể)
 * @return array [price => giá bán hiện tại, original => giá gốc, percent => % giảm, flash => item|null]
 */
function pricing(array $row, ?array $flash = null): array
{
    $original = (int) $row['price'];
    $base = base_price($row);
    $current = $flash ? flash_price($base, (int) $flash['discount_percent']) : $base;
    return [
        'price'    => $current,
        'base'     => $base,
        'original' => $original,
        'percent'  => $original > $current ? (int) round(100 - $current * 100 / $original) : 0,
        'flash'    => $flash,
    ];
}

/** Giá hiển thị của sản phẩm (tự áp dụng Flash Sale nếu đang có) */
function product_pricing(array $p): array
{
    return pricing($p, flash_item((int) $p['id']));
}

/* ============================== FLASH SALE ============================== */

/** Thời điểm kết thúc phiên hôm nay của một chương trình */
function flash_session_end(array $sale): int
{
    $end = strtotime($sale['ends_at']);
    if (!empty($sale['daily_start']) && !empty($sale['daily_end'])) {
        $end = min($end, strtotime(date('Y-m-d ') . $sale['daily_end']) + 1);
    }
    return $end;
}

/** Các chương trình Flash Sale đang diễn ra ngay lúc này */
function flash_active_sales(): array
{
    static $cache = null;
    if ($cache === null) {
        $now = date('Y-m-d H:i:s');
        $time = date('H:i:s');
        $cache = db_all("SELECT * FROM flash_sales WHERE status = 1 AND starts_at <= ? AND ends_at > ?
            AND (daily_start IS NULL OR daily_end IS NULL OR (? >= daily_start AND ? <= daily_end)) ORDER BY id", [$now, $now, $time, $time]);
        foreach ($cache as &$s) {
            $s['ends_ts'] = flash_session_end($s);
        }
        unset($s);
    }
    return $cache;
}

/** Bảng [product_id => suất flash sale còn hàng] của các phiên đang diễn ra */
function flash_items(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        $sales = flash_active_sales();
        if ($sales) {
            $ends = array_column($sales, 'ends_ts', 'id');
            $names = array_column($sales, 'name', 'id');
            $ids = array_keys($ends);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $rows = db_all("SELECT * FROM flash_sale_items WHERE flash_sale_id IN ($in) AND sold < quantity ORDER BY discount_percent DESC, id", $ids);
            foreach ($rows as $it) {
                $pid = (int) $it['product_id'];
                if (!isset($map[$pid])) {
                    $it['ends_ts'] = $ends[$it['flash_sale_id']];
                    $it['sale_name'] = $names[$it['flash_sale_id']];
                    $it['remaining'] = (int) $it['quantity'] - (int) $it['sold'];
                    $map[$pid] = $it;
                }
            }
        }
    }
    return $map;
}

function flash_item(int $productId): ?array
{
    return flash_items()[$productId] ?? null;
}

/** Lịch các phiên Flash Sale trong hôm nay (đã/đang/sắp diễn ra) */
function flash_today_sessions(): array
{
    $now = time();
    $today = date('Y-m-d');
    $rows = db_all('SELECT * FROM flash_sales WHERE status = 1 AND starts_at <= ? AND ends_at > ? ORDER BY daily_start, id',
        [$today . ' 23:59:59', $today . ' 00:00:00']);
    $out = [];
    foreach ($rows as $r) {
        if ($r['daily_start'] && $r['daily_end']) {
            $start = max(strtotime($today . ' ' . $r['daily_start']), strtotime($r['starts_at']));
            $end = min(strtotime($today . ' ' . $r['daily_end']) + 1, strtotime($r['ends_at']));
        } else {
            $start = strtotime($r['starts_at']);
            $end = strtotime($r['ends_at']);
        }
        if ($end <= $start) {
            continue;
        }
        $r['start_ts'] = $start;
        $r['end_ts'] = $end;
        $r['state'] = $now < $start ? 'upcoming' : ($now >= $end ? 'ended' : 'live');
        $out[] = $r;
    }
    return $out;
}

/** Sản phẩm của một chương trình Flash Sale (kèm thông tin suất) */
function flash_sale_products(int $saleId): array
{
    return db_all(str_replace('FROM products p', ', fi.id AS fi_id, fi.discount_percent, fi.quantity AS fi_quantity, fi.sold AS fi_sold
        FROM flash_sale_items fi JOIN products p ON p.id = fi.product_id', product_select_sql())
        . ' WHERE fi.flash_sale_id = ? AND p.status = 1 ORDER BY (fi.sold >= fi.quantity), fi.discount_percent DESC, fi.id', [$saleId]);
}

/* ============================== MÃ GIẢM GIÁ ============================== */

function find_coupon(string $code): ?array
{
    $code = strtoupper(trim($code));
    return $code === '' ? null : db_one('SELECT * FROM coupons WHERE code = ?', [$code]);
}

/** Mô tả ngắn: "Giảm 50K" / "Giảm 10%" */
function coupon_value_label(array $c): string
{
    return $c['type'] === 'percent' ? (int) $c['value'] . '%' : short_price((int) $c['value']);
}

/**
 * Kiểm tra mã và tính số tiền được giảm.
 * @return array [số tiền giảm, thông báo lỗi | null]
 */
function coupon_check(?array $c, int $subtotal, ?array $user = null): array
{
    $now = time();
    if (!$c || !(int) $c['status']) {
        return [0, 'Mã giảm giá không tồn tại.'];
    }
    if ($c['starts_at'] && strtotime($c['starts_at']) > $now) {
        return [0, 'Mã giảm giá chưa đến thời gian áp dụng.'];
    }
    if ($c['ends_at'] && strtotime($c['ends_at']) <= $now) {
        return [0, 'Mã giảm giá đã hết hạn.'];
    }
    if ($c['usage_limit'] !== null && (int) $c['used_count'] >= (int) $c['usage_limit']) {
        return [0, 'Mã giảm giá đã hết lượt sử dụng.'];
    }
    if ($subtotal < (int) $c['min_order']) {
        return [0, 'Đơn hàng cần tối thiểu ' . format_price($c['min_order']) . ' để dùng mã ' . $c['code'] . '.'];
    }
    if ($user && db_value("SELECT COUNT(*) FROM orders WHERE user_id = ? AND coupon_code = ? AND status <> 'cancelled'", [$user['id'], $c['code']])) {
        return [0, 'Bạn đã sử dụng mã ' . $c['code'] . ' trước đó.'];
    }
    if ($c['type'] === 'percent') {
        $discount = (int) floor($subtotal * (int) $c['value'] / 100 / 1000) * 1000;
        if ($c['max_discount']) {
            $discount = min($discount, (int) $c['max_discount']);
        }
    } else {
        $discount = (int) $c['value'];
    }
    return [min($discount, $subtotal), null];
}

/** Mã đang áp dụng được (hiển thị trang chủ / giỏ hàng) */
function available_coupons(int $limit = 4): array
{
    $now = date('Y-m-d H:i:s');
    return db_all('SELECT * FROM coupons WHERE status = 1 AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?)
        AND (usage_limit IS NULL OR used_count < usage_limit) ORDER BY min_order, id LIMIT ' . (int) $limit, [$now, $now]);
}

/* ============================== YÊU THÍCH / SO SÁNH / ĐÃ XEM ============================== */

/** Danh sách id sản phẩm yêu thích của người đang đăng nhập */
function wishlist_ids(): array
{
    static $ids = null;
    if ($ids === null) {
        $u = current_user();
        $ids = $u ? array_map('intval', array_column(db_all('SELECT product_id FROM wishlists WHERE user_id = ?', [$u['id']]), 'product_id')) : [];
    }
    return $ids;
}

function compare_ids(): array
{
    return array_values(array_map('intval', $_SESSION['compare'] ?? []));
}

function recent_ids(): array
{
    $raw = (string) ($_COOKIE['recent'] ?? '');
    return array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $raw))))), 0, 12);
}

/** Ghi nhận sản phẩm vừa xem (cookie 30 ngày) */
function recent_add(int $id): void
{
    $ids = array_values(array_diff(recent_ids(), [$id]));
    array_unshift($ids, $id);
    $ids = array_slice($ids, 0, 12);
    setcookie('recent', implode(',', $ids), [
        'expires'  => time() + 86400 * 30,
        'path'     => BASE_URL,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['recent'] = implode(',', $ids);
}

/** Thống kê sao của một sản phẩm: [avg, total, [5 => n, 4 => n, ...]] */
function rating_summary(int $productId): array
{
    $rows = db_all('SELECT rating, COUNT(*) AS n FROM reviews WHERE product_id = ? AND status = 1 GROUP BY rating', [$productId]);
    $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $total = 0;
    $sum = 0;
    foreach ($rows as $r) {
        $dist[(int) $r['rating']] = (int) $r['n'];
        $total += (int) $r['n'];
        $sum += (int) $r['rating'] * (int) $r['n'];
    }
    return ['avg' => $total ? round($sum / $total, 1) : 0, 'total' => $total, 'dist' => $dist];
}

/** Điều kiện tìm kiếm theo từ khóa: mỗi từ phải khớp tên sản phẩm, hãng hoặc danh mục */
function search_condition(string $q, array &$params): string
{
    $words = array_slice(array_filter(preg_split('/\s+/u', mb_substr(trim($q), 0, 100))), 0, 6);
    $parts = [];
    foreach ($words as $w) {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $w) . '%';
        $parts[] = '(p.name LIKE ? OR b.name LIKE ? OR c.name LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    return $parts ? implode(' AND ', $parts) : '1';
}
