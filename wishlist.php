<?php
/**
 * SẢN PHẨM YÊU THÍCH
 */
require __DIR__ . '/includes/init.php';

$user = require_login();
$ids = array_column(db_all('SELECT product_id FROM wishlists WHERE user_id = ? ORDER BY created_at DESC', [$user['id']]), 'product_id');
$products = get_products_by_ids($ids);

$pageTitle = 'Sản phẩm yêu thích';
$accountActive = 'wishlist';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([['Tài khoản', url('account.php')], 'Yêu thích']) ?>
    <div class="account-layout">
        <?php require __DIR__ . '/includes/account-nav.php'; ?>
        <section>
            <h1 class="page-title mt-0 fs-4">Sản phẩm yêu thích (<?= count($products) ?>)</h1>
            <?php if ($products): ?>
                <div class="grid-products cols-4" data-remove-on-unwish>
                    <?php foreach ($products as $p): ?><?= render_product_card($p) ?><?php endforeach; ?>
                </div>
            <?php else: ?>
                <?= render_empty('heart', 'Chưa có sản phẩm yêu thích', 'Bấm biểu tượng trái tim trên sản phẩm để lưu lại và xem sau.', '<a class="btn btn-volt" href="' . url() . '">Khám phá sản phẩm</a>') ?>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
