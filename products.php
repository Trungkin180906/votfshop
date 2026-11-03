<?php
/**
 * DANH SÁCH SẢN PHẨM
 * Lọc theo danh mục, thương hiệu (nhiều hãng), khoảng giá, đang giảm giá, còn hàng; tìm kiếm; sắp xếp; PHÂN TRANG.
 * URL ví dụ: products.php?cat=dien-thoai&brand=apple,samsung&min=10000000&sort=price_asc&page=2
 */
require __DIR__ . '/includes/init.php';

// ---------------- Đọc tham số ----------------
$catSlug = trim((string) ($_GET['cat'] ?? ''));
$brandParam = $_GET['brand'] ?? '';
$brandSlugs = array_values(array_filter(array_map('trim', is_array($brandParam) ? $brandParam : explode(',', (string) $brandParam))));
$q = trim((string) ($_GET['q'] ?? ''));
$min = max(0, (int) ($_GET['min'] ?? 0));
$max = max(0, (int) ($_GET['max'] ?? 0));
$onSale = !empty($_GET['sale']);
$inStock = !empty($_GET['instock']);
$sort = (string) ($_GET['sort'] ?? 'popular');

// Chuẩn hóa: brand[] từ form -> brand=a,b trên URL
if (is_array($brandParam)) {
    $_GET['brand'] = implode(',', $brandSlugs);
}

$category = $catSlug !== '' ? db_one('SELECT * FROM categories WHERE slug = ? AND status = 1', [$catSlug]) : null;
if ($catSlug !== '' && !$category) {
    not_found('Danh mục không tồn tại.');
}
$selectedBrands = [];
if ($brandSlugs) {
    $in = implode(',', array_fill(0, count($brandSlugs), '?'));
    $selectedBrands = db_all("SELECT * FROM brands WHERE status = 1 AND slug IN ($in) ORDER BY sort_order", $brandSlugs);
}

// ---------------- Điều kiện truy vấn ----------------
$eff = '(CASE WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END)';
$where = ['1'];
$params = [];
if ($category) {
    $where[] = 'p.category_id = ?';
    $params[] = $category['id'];
}
if ($selectedBrands) {
    $where[] = 'p.brand_id IN (' . implode(',', array_fill(0, count($selectedBrands), '?')) . ')';
    $params = array_merge($params, array_column($selectedBrands, 'id'));
}
if ($q !== '') {
    $where[] = search_condition($q, $params);
}
if ($min > 0) {
    $where[] = "$eff >= ?";
    $params[] = $min;
}
if ($max > 0) {
    $where[] = "$eff <= ?";
    $params[] = $max;
}
if ($onSale) {
    $where[] = 'p.sale_price IS NOT NULL AND p.sale_price < p.price';
}
if ($inStock) {
    $where[] = 'p.stock > 0';
}
$whereSql = implode(' AND ', $where);

$sorts = [
    'popular'    => ['Nổi bật', 'p.is_featured DESC, p.sold DESC'],
    'bestseller' => ['Bán chạy', 'p.sold DESC'],
    'new'        => ['Mới nhất', 'p.created_at DESC'],
    'price_asc'  => ['Giá thấp – cao', "$eff ASC"],
    'price_desc' => ['Giá cao – thấp', "$eff DESC"],
    'discount'   => ['Giảm nhiều', "($eff / p.price) ASC"],
];
if (!isset($sorts[$sort])) {
    $sort = 'popular';
}

$baseFrom = ' FROM products p JOIN categories c ON c.id = p.category_id JOIN brands b ON b.id = p.brand_id
    WHERE p.status = 1 AND c.status = 1 AND b.status = 1 AND ' . $whereSql;
$total = (int) db_value('SELECT COUNT(*)' . $baseFrom, $params);
$pg = paginate($total, PER_PAGE_SHOP);
$products = db_all(product_select_sql() . ' WHERE p.status = 1 AND c.status = 1 AND b.status = 1 AND ' . $whereSql
    . ' ORDER BY ' . $sorts[$sort][1] . ', p.id DESC LIMIT ' . PER_PAGE_SHOP . ' OFFSET ' . $pg['offset'], $params);

// ---------------- Dữ liệu cho bộ lọc ----------------
$filterBrands = $category ? category_brands((int) $category['id']) : array_filter(get_brands(), function ($b) { return $b['product_count'] > 0; });
$brandCats = (!$category && count($selectedBrands) === 1)
    ? db_all('SELECT c.name, c.slug, COUNT(*) AS n FROM products p JOIN categories c ON c.id = p.category_id WHERE p.brand_id = ? AND p.status = 1 GROUP BY c.id, c.name, c.slug, c.sort_order ORDER BY c.sort_order', [$selectedBrands[0]['id']])
    : [];

// Tiêu đề trang
if ($q !== '') {
    $title = 'Kết quả cho “' . $q . '”';
} elseif ($category && count($selectedBrands) === 1) {
    $title = $category['name'] . ' ' . $selectedBrands[0]['name'];
} elseif ($category) {
    $title = $category['name'];
} elseif (count($selectedBrands) === 1) {
    $title = 'Sản phẩm ' . $selectedBrands[0]['name'];
} else {
    $title = 'Tất cả sản phẩm';
}

/** Link bật/tắt một hãng trong danh sách đang chọn */
function brand_toggle_url(array $current, string $slug): string
{
    $list = in_array($slug, $current, true) ? array_values(array_diff($current, [$slug])) : array_merge($current, [$slug]);
    return query_with(['brand' => implode(',', $list), 'page' => null]);
}

$crumbs = [];
if ($category) {
    $crumbs[] = $selectedBrands || $q !== '' ? [$category['name'], url('products.php?cat=' . $category['slug'])] : $category['name'];
}
if ($selectedBrands || $q !== '' || !$category) {
    $crumbs[] = $title;
}

$pageTitle = $title;
$metaDescription = $category ? $category['description'] : null;
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb($crumbs) ?>

    <section class="listing-hero">
        <h1><?= e($title) ?> <small><?= number_format($total, 0, ',', '.') ?> sản phẩm</small></h1>
        <?php if ($brandCats): ?>
            <div class="listing-brands">
                <?php foreach ($brandCats as $bc): ?>
                    <a class="brand-chip" href="<?= url('products.php?cat=' . $bc['slug'] . '&brand=' . $selectedBrands[0]['slug']) ?>"><?= e($bc['name']) ?> (<?= (int) $bc['n'] ?>)</a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($filterBrands): ?>
            <div class="listing-brands">
                <?php foreach ($filterBrands as $b): ?>
                    <?= render_brand_chip($b, brand_toggle_url($brandSlugs, $b['slug']), in_array($b['slug'], $brandSlugs, true)) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="listing-layout">
        <aside class="filters" data-filters aria-label="Bộ lọc sản phẩm">
            <form method="get" action="<?= url('products.php') ?>">
                <div class="d-flex d-lg-none justify-content-between align-items-center pb-2">
                    <strong class="fs-5">Bộ lọc</strong>
                    <button type="button" class="btn-close" data-filters-close aria-label="Đóng bộ lọc"></button>
                </div>
                <?php if ($category): ?><input type="hidden" name="cat" value="<?= e($category['slug']) ?>"><?php endif; ?>
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                <input type="hidden" name="sort" value="<?= e($sort) ?>">

                <?php if (!$category): ?>
                    <div class="filter-group">
                        <h2>Danh mục</h2>
                        <div class="filter-list">
                            <?php foreach (get_categories() as $fc): ?>
                                <a class="text-reset small" href="<?= e(query_with(['cat' => $fc['slug'], 'page' => null])) ?>"><i class="bi bi-<?= e($fc['icon']) ?> me-2 text-primary"></i><?= e($fc['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="filter-group">
                    <h2>Thương hiệu</h2>
                    <div class="filter-list">
                        <?php foreach ($filterBrands as $b): ?>
                            <label><input class="form-check-input" type="checkbox" name="brand[]" value="<?= e($b['slug']) ?>" <?= in_array($b['slug'], $brandSlugs, true) ? 'checked' : '' ?>><?= e($b['name']) ?><small><?= (int) $b['product_count'] ?></small></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-group">
                    <h2>Khoảng giá</h2>
                    <div class="filter-list mb-2">
                        <?php foreach (price_ranges($category['slug'] ?? '') as [$label, $rmin, $rmax]): ?>
                            <a class="small <?= ($min === $rmin && $max === $rmax) ? 'fw-bold' : 'text-reset' ?>" href="<?= e(query_with(['min' => $rmin ?: null, 'max' => $rmax ?: null, 'page' => null])) ?>"><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <div class="price-inputs">
                        <input class="form-control" type="number" name="min" min="0" step="100000" value="<?= $min ?: '' ?>" placeholder="Từ" aria-label="Giá từ">
                        <span>–</span>
                        <input class="form-control" type="number" name="max" min="0" step="100000" value="<?= $max ?: '' ?>" placeholder="Đến" aria-label="Giá đến">
                    </div>
                </div>

                <div class="filter-group">
                    <h2>Tiêu chí khác</h2>
                    <div class="filter-list">
                        <label><input class="form-check-input" type="checkbox" name="sale" value="1" <?= $onSale ? 'checked' : '' ?>>Đang giảm giá</label>
                        <label><input class="form-check-input" type="checkbox" name="instock" value="1" <?= $inStock ? 'checked' : '' ?>>Còn hàng</label>
                    </div>
                </div>
                <button class="btn btn-volt w-100" type="submit">Áp dụng bộ lọc</button>
                <a class="btn btn-link w-100 btn-sm mt-1" href="<?= url('products.php' . ($category ? '?cat=' . $category['slug'] : '')) ?>">Xóa bộ lọc</a>
            </form>
        </aside>

        <div>
            <div class="toolbar">
                <button class="btn btn-outline-volt btn-sm filter-toggle" type="button" data-filters-open><i class="bi bi-funnel me-1"></i>Bộ lọc</button>
                <span class="toolbar-count">Hiển thị <strong><?= $pg['from'] ?>–<?= $pg['to'] ?></strong> / <?= $total ?> sản phẩm</span>
                <nav class="sort-tabs" aria-label="Sắp xếp">
                    <?php foreach ($sorts as $key => [$label]): ?>
                        <a class="<?= $sort === $key ? 'is-active' : '' ?>" href="<?= e(query_with(['sort' => $key, 'page' => null])) ?>" <?= $sort === $key ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <?php
            $chips = [];
            foreach ($selectedBrands as $sb) $chips[] = [$sb['name'], brand_toggle_url($brandSlugs, $sb['slug'])];
            if ($min || $max) $chips[] = [($min ? short_price($min) : '0') . ' – ' . ($max ? short_price($max) : 'trở lên'), query_with(['min' => null, 'max' => null, 'page' => null])];
            if ($onSale) $chips[] = ['Đang giảm giá', query_with(['sale' => null, 'page' => null])];
            if ($inStock) $chips[] = ['Còn hàng', query_with(['instock' => null, 'page' => null])];
            if ($q !== '') $chips[] = ['Từ khóa: ' . $q, query_with(['q' => null, 'page' => null])];
            ?>
            <?php if ($chips): ?>
                <div class="active-filters">
                    <span class="small text-secondary">Đang lọc:</span>
                    <?php foreach ($chips as [$label, $href]): ?>
                        <a href="<?= e($href) ?>" aria-label="Bỏ lọc <?= e($label) ?>"><?= e($label) ?> <i class="bi bi-x"></i></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($products): ?>
                <div class="grid-products cols-4">
                    <?php foreach ($products as $p): ?><?= render_product_card($p) ?><?php endforeach; ?>
                </div>
                <?= pagination_links($pg) ?>
            <?php else: ?>
                <?= render_empty('search', 'Không có sản phẩm phù hợp', 'Thử bỏ bớt bộ lọc hoặc tìm với từ khóa khác như “iPhone”, “laptop gaming”, “tai nghe”.',
                    '<a class="btn btn-volt" href="' . url('products.php') . '">Xem tất cả sản phẩm</a>') ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
