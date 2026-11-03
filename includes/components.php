<?php
/**
 * Các khối giao diện dùng lại (thẻ sản phẩm, sao đánh giá, avatar, breadcrumb...)
 */

function product_url(array $p): string
{
    return url('product.php?slug=' . urlencode($p['slug']));
}

/** Sao đánh giá dạng icon */
function render_stars(float $rating, string $class = ''): string
{
    $html = '<span class="stars ' . e($class) . '" aria-label="' . e(number_format($rating, 1)) . ' trên 5 sao">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="bi bi-star-fill"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="bi bi-star-half"></i>';
        } else {
            $html .= '<i class="bi bi-star"></i>';
        }
    }
    return $html . '</span>';
}

/** Thẻ sản phẩm (dùng ở trang chủ, danh sách, flash sale...) */
function render_product_card(array $p, array $opt = []): string
{
    $pr = product_pricing($p);
    $flash = $pr['flash'];
    $url = product_url($p);
    $wished = in_array((int) $p['id'], wishlist_ids(), true);
    $compared = in_array((int) $p['id'], compare_ids(), true);
    $outOfStock = (int) $p['stock'] <= 0;

    $h = '<article class="pcard' . ($flash ? ' is-flash' : '') . ($outOfStock ? ' is-out' : '') . '">';
    $h .= '<a class="pcard-link" href="' . e($url) . '">';
    $h .= '<div class="pcard-media"><img src="' . e(upload_url($p['image'])) . '" alt="' . e($p['name']) . '" loading="lazy" width="300" height="300">';
    if ($pr['percent'] > 0) {
        $h .= '<span class="tag-off">Giảm ' . $pr['percent'] . '%</span>';
    }
    if (!empty($p['installment']) && $pr['price'] >= 3000000) {
        $h .= '<span class="tag-inst">Trả góp 0%</span>';
    }
    if ($outOfStock) {
        $h .= '<span class="tag-out">Tạm hết hàng</span>';
    }
    $h .= '</div>';
    $h .= '<h3 class="pcard-name">' . e($p['name']) . '</h3>';
    if (!empty($p['versions']) && empty($opt['compact'])) {
        $vers = explode('|', $p['versions']);
        // "12GB - 256GB", "12GB - 512GB" -> chỉ hiện phần dung lượng khi cùng RAM
        $prefixes = array_unique(array_map(function ($v) { return preg_match('/^(\d+GB) - /', $v, $m) ? $m[1] : ''; }, $vers));
        if (count($prefixes) === 1 && reset($prefixes) !== '') {
            $vers = array_map(function ($v) { return preg_replace('/^\d+GB - /', '', $v); }, $vers);
        }
        $h .= '<div class="pcard-vers">';
        foreach (array_slice(array_unique($vers), 0, 3) as $v) {
            $h .= '<span>' . e($v) . '</span>';
        }
        $h .= '</div>';
    }
    $h .= '<div class="pcard-price"><strong>' . format_price($pr['price']) . '</strong>';
    if ($pr['original'] > $pr['price']) {
        $h .= '<s>' . format_price($pr['original']) . '</s>';
    }
    $h .= '</div>';
    if ($flash) {
        $pct = (int) round($flash['sold'] * 100 / max(1, $flash['quantity']));
        $h .= '<div class="pcard-meter" role="img" aria-label="Đã bán ' . (int) $flash['sold'] . ' trên ' . (int) $flash['quantity'] . ' suất">'
            . '<span class="meter-fill" style="width:' . max(8, $pct) . '%"></span>'
            . '<span class="meter-text"><i class="bi bi-lightning-charge-fill"></i>' . ($flash['remaining'] <= 5 ? 'Sắp cháy hàng' : 'Còn ' . (int) $flash['remaining'] . '/' . (int) $flash['quantity'] . ' suất') . '</span></div>';
    } elseif (!empty($p['promotions']) && empty($opt['compact'])) {
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $p['promotions']))));
        $h .= '<p class="pcard-promo">' . e($lines[(int) $p['id'] % count($lines)]) . '</p>';
    }
    $h .= '</a>';
    $h .= '<div class="pcard-foot">';
    if ((int) $p['review_count'] > 0) {
        $h .= '<span class="pcard-rate"><i class="bi bi-star-fill"></i>' . e(number_format((float) $p['avg_rating'], 1)) . '<small>(' . (int) $p['review_count'] . ')</small></span>';
    } else {
        $h .= '<span class="pcard-rate is-empty">Chưa có đánh giá</span>';
    }
    $h .= '<span class="pcard-actions">';
    $h .= '<button type="button" class="icon-btn js-compare' . ($compared ? ' is-on' : '') . '" data-id="' . (int) $p['id'] . '" title="So sánh" aria-label="Thêm ' . e($p['name']) . ' vào so sánh" aria-pressed="' . ($compared ? 'true' : 'false') . '"><i class="bi bi-arrow-left-right"></i></button>';
    $h .= '<button type="button" class="icon-btn js-wish' . ($wished ? ' is-on' : '') . '" data-id="' . (int) $p['id'] . '" title="Yêu thích" aria-label="Yêu thích ' . e($p['name']) . '" aria-pressed="' . ($wished ? 'true' : 'false') . '"><i class="bi bi-heart' . ($wished ? '-fill' : '') . '"></i></button>';
    $h .= '</span></div>';
    return $h . '</article>';
}

/** Avatar người dùng (ảnh hoặc chữ cái đầu) */
function render_avatar(?array $user, int $size = 40): string
{
    $name = $user['full_name'] ?? '?';
    if (!empty($user['avatar'])) {
        return '<img class="avatar" src="' . e(upload_url($user['avatar'])) . '" alt="" width="' . $size . '" height="' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px">';
    }
    $parts = preg_split('/\s+/u', trim($name));
    $initial = mb_strtoupper(mb_substr(end($parts) ?: '?', 0, 1));
    $hue = crc32($name) % 360;
    return '<span class="avatar avatar-text" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .42) . 'px;background:hsl(' . $hue . ',62%,45%)" aria-hidden="true">' . e($initial) . '</span>';
}

/** Breadcrumb: mảng các phần tử [nhãn, link] hoặc chuỗi (trang hiện tại) */
function render_breadcrumb(array $items): string
{
    $h = '<nav aria-label="breadcrumb" class="crumbs"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="' . url() . '"><i class="bi bi-house-door"></i> Trang chủ</a></li>';
    foreach ($items as $it) {
        if (is_array($it)) {
            $h .= '<li class="breadcrumb-item"><a href="' . e($it[1]) . '">' . e($it[0]) . '</a></li>';
        } else {
            $h .= '<li class="breadcrumb-item active" aria-current="page">' . e($it) . '</li>';
        }
    }
    return $h . '</ol></nav>';
}

/** Trạng thái rỗng */
function render_empty(string $icon, string $title, string $text = '', string $actionHtml = ''): string
{
    return '<div class="empty-state"><div class="empty-icon"><i class="bi bi-' . e($icon) . '"></i></div><h2>' . e($title) . '</h2>'
        . ($text ? '<p>' . e($text) . '</p>' : '') . $actionHtml . '</div>';
}

/** Ô đếm ngược (JS cập nhật theo data-countdown = timestamp kết thúc) */
function render_countdown(int $endTs, string $class = ''): string
{
    $left = max(0, $endTs - time());
    $h = intdiv($left, 3600);
    $m = intdiv($left % 3600, 60);
    $s = $left % 60;
    return '<span class="countdown ' . e($class) . '" data-countdown="' . $endTs . '" role="timer" aria-label="Thời gian còn lại">'
        . '<b data-h>' . sprintf('%02d', $h) . '</b><i>:</i><b data-m>' . sprintf('%02d', $m) . '</b><i>:</i><b data-s>' . sprintf('%02d', $s) . '</b></span>';
}

/** Chip thương hiệu (logo nếu có, không thì tên) */
function render_brand_chip(array $b, string $href, bool $active = false): string
{
    $inner = !empty($b['logo']) ? '<img src="' . e(upload_url($b['logo'])) . '" alt="' . e($b['name']) . '">' : e($b['name']);
    return '<a class="brand-chip' . ($active ? ' is-active' : '') . '" href="' . e($href) . '"' . ($active ? ' aria-current="true"' : '') . '>' . $inner . '</a>';
}

/** Các mức giá gợi ý theo danh mục: [nhãn, giá từ, giá đến] */
function price_ranges(string $catSlug = ''): array
{
    if ($catSlug === 'dien-thoai' || $catSlug === 'may-tinh-bang') {
        return [['Dưới 5 triệu', 0, 5000000], ['Từ 5 – 10 triệu', 5000000, 10000000], ['Từ 10 – 20 triệu', 10000000, 20000000],
            ['Từ 20 – 30 triệu', 20000000, 30000000], ['Trên 30 triệu', 30000000, 0]];
    }
    if ($catSlug === 'laptop') {
        return [['Dưới 15 triệu', 0, 15000000], ['Từ 15 – 20 triệu', 15000000, 20000000], ['Từ 20 – 30 triệu', 20000000, 30000000],
            ['Từ 30 – 40 triệu', 30000000, 40000000], ['Trên 40 triệu', 40000000, 0]];
    }
    return [['Dưới 1 triệu', 0, 1000000], ['Từ 1 – 3 triệu', 1000000, 3000000], ['Từ 3 – 7 triệu', 3000000, 7000000],
        ['Từ 7 – 15 triệu', 7000000, 15000000], ['Trên 15 triệu', 15000000, 0]];
}

/** Menu danh mục nhiều cấp (dùng ở header và cột trái trang chủ) */
function render_cat_menu(array $cats): string
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $h = '<ul class="catmenu">';
    foreach ($cats as $c) {
        $base = 'products.php?cat=' . $c['slug'];
        $h .= '<li class="catmenu-item"><a class="catmenu-link" href="' . e(url($base)) . '"><i class="bi bi-' . e($c['icon']) . '"></i><span>' . e($c['name']) . '</span><i class="bi bi-chevron-right catmenu-arrow"></i></a>';
        $h .= '<div class="catmenu-panel"><div class="catmenu-col"><h3>Thương hiệu</h3><div class="catmenu-brands">';
        foreach (category_brands((int) $c['id']) as $b) {
            $h .= '<a href="' . e(url($base . '&brand=' . $b['slug'])) . '">' . e($b['name']) . '</a>';
        }
        $h .= '</div></div><div class="catmenu-col"><h3>Mức giá</h3><ul>';
        foreach (price_ranges($c['slug']) as [$label, $min, $max]) {
            $h .= '<li><a href="' . e(url($base . '&min=' . $min . ($max ? '&max=' . $max : ''))) . '">' . e($label) . '</a></li>';
        }
        $h .= '</ul></div><div class="catmenu-col"><h3>Bán chạy</h3><ul>';
        foreach (db_all('SELECT name, slug FROM products WHERE category_id = ? AND status = 1 ORDER BY sold DESC LIMIT 5', [$c['id']]) as $tp) {
            $h .= '<li><a href="' . e(product_url($tp)) . '">' . e($tp['name']) . '</a></li>';
        }
        $h .= '</ul></div></div></li>';
    }
    $h .= '</ul>';
    return $cache = $h;
}

/** Nội dung thanh so sánh nổi ở cuối trang */
function render_compare_bar(array $products): string
{
    $h = '<div class="container compare-inner"><strong class="compare-title"><i class="bi bi-arrow-left-right"></i>So sánh <span>(' . count($products) . '/' . COMPARE_MAX . ')</span></strong><div class="compare-slots">';
    for ($i = 0; $i < COMPARE_MAX; $i++) {
        $p = $products[$i] ?? null;
        if ($p) {
            $h .= '<div class="compare-slot"><img src="' . e(upload_url($p['image'])) . '" alt=""><span>' . e($p['name']) . '</span>'
                . '<button type="button" class="js-compare-remove" data-id="' . (int) $p['id'] . '" aria-label="Bỏ ' . e($p['name']) . ' khỏi so sánh"><i class="bi bi-x-lg"></i></button></div>';
        } else {
            $h .= '<div class="compare-slot is-empty"><i class="bi bi-plus-lg"></i><span>Thêm sản phẩm</span></div>';
        }
    }
    $h .= '</div><div class="compare-cta"><a class="btn btn-volt' . (count($products) < 2 ? ' disabled' : '') . '" href="' . url('compare.php') . '">So sánh ngay</a>'
        . '<button type="button" class="btn btn-link btn-sm js-compare-clear">Xóa tất cả</button></div></div>';
    return $h;
}
