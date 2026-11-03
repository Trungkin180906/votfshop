<?php
/**
 * SO SÁNH SẢN PHẨM: đặt tối đa 3 sản phẩm cùng danh mục cạnh nhau, tô sáng các thông số khác nhau
 */
require __DIR__ . '/includes/init.php';

$products = get_products_by_ids(compare_ids());
$specs = [];      // [nhóm][tên] => [product_id => giá trị]
foreach ($products as $p) {
    foreach (db_all('SELECT spec_group, name, value FROM product_specs WHERE product_id = ? ORDER BY sort_order, id', [$p['id']]) as $s) {
        $specs[$s['spec_group']][$s['name']][(int) $p['id']] = $s['value'];
    }
}
$suggest = $products ? get_products('p.category_id = (SELECT category_id FROM products WHERE id = ?) AND p.id NOT IN (' . implode(',', array_map('intval', compare_ids())) . ')',
    [$products[0]['id']], 'p.sold DESC', 5) : [];

$pageTitle = 'So sánh sản phẩm';
$bodyClass = 'page-compare';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb(['So sánh sản phẩm']) ?>
    <h1 class="page-title">So sánh sản phẩm</h1>
    <?php if (count($products) < 1): ?>
        <?= render_empty('arrow-left-right', 'Chưa có sản phẩm để so sánh', 'Bấm nút “So sánh” trên thẻ sản phẩm (tối đa ' . COMPARE_MAX . ' sản phẩm cùng danh mục).', '<a class="btn btn-volt" href="' . url('products.php?cat=dien-thoai') . '">Chọn điện thoại để so sánh</a>') ?>
    <?php else: ?>
        <section class="panel compare-table-wrap">
            <table class="compare-table">
                <thead>
                <tr>
                    <th scope="col"><span class="small text-secondary fw-normal">Tô vàng: thông số khác nhau</span></th>
                    <?php foreach ($products as $p): $pr = product_pricing($p); ?>
                        <th scope="col" class="compare-prod">
                            <button type="button" class="icon-btn js-compare-remove" data-id="<?= (int) $p['id'] ?>" aria-label="Bỏ <?= e($p['name']) ?>"><i class="bi bi-x-lg"></i></button>
                            <a href="<?= e(product_url($p)) ?>"><img src="<?= e(upload_url($p['image'])) ?>" alt=""></a>
                            <h2><a class="text-reset" href="<?= e(product_url($p)) ?>"><?= e($p['name']) ?></a></h2>
                            <div class="price"><?= format_price($pr['price']) ?></div>
                            <?php if ($pr['original'] > $pr['price']): ?><s class="small text-secondary"><?= format_price($pr['original']) ?></s><?php endif; ?>
                            <div class="mt-2"><a class="btn btn-sm btn-spark" href="<?= e(product_url($p)) ?>">Mua ngay</a></div>
                        </th>
                    <?php endforeach; ?>
                    <?php for ($i = count($products); $i < COMPARE_MAX; $i++): ?>
                        <th scope="col" class="compare-prod text-secondary fw-normal"><div class="compare-slot is-empty mx-auto" style="max-width:180px"><i class="bi bi-plus-lg"></i><span>Thêm sản phẩm</span></div></th>
                    <?php endfor; ?>
                </tr>
                </thead>
                <tbody>
                <tr><th scope="row">Đánh giá</th><?php foreach ($products as $p): ?><td><?= $p['review_count'] ? render_stars((float) $p['avg_rating']) . ' ' . $p['avg_rating'] : '–' ?></td><?php endforeach; ?><?php for ($i = count($products); $i < COMPARE_MAX; $i++): ?><td></td><?php endfor; ?></tr>
                <tr><th scope="row">Thương hiệu</th><?php foreach ($products as $p): ?><td><?= e($p['brand_name']) ?></td><?php endforeach; ?><?php for ($i = count($products); $i < COMPARE_MAX; $i++): ?><td></td><?php endfor; ?></tr>
                <?php foreach ($specs as $group => $rows): ?>
                    <tr class="group-row"><th colspan="<?= COMPARE_MAX + 1 ?>"><?= e($group) ?></th></tr>
                    <?php foreach ($rows as $name => $vals): $distinct = count(array_unique($vals)) > 1 || count($vals) < count($products); ?>
                        <tr>
                            <th scope="row"><?= e($name) ?></th>
                            <?php foreach ($products as $p): ?><td class="<?= $distinct && count($products) > 1 ? 'is-diff' : '' ?>"><?= e($vals[(int) $p['id']] ?? '–') ?></td><?php endforeach; ?>
                            <?php for ($i = count($products); $i < COMPARE_MAX; $i++): ?><td></td><?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        <?php if ($suggest && count($products) < COMPARE_MAX): ?>
            <section class="shelf">
                <div class="shelf-head"><h2>Gợi ý thêm vào so sánh</h2></div>
                <div class="grid-products"><?php foreach ($suggest as $p): ?><?= render_product_card($p, ['compact' => true]) ?><?php endforeach; ?></div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
