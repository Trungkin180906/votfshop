<?php
/**
 * TRANG CHỦ
 * Menu danh mục + banner trượt, mã giảm giá, Flash Sale đếm ngược, sản phẩm theo từng danh mục / hãng,
 * thương hiệu nổi bật, sản phẩm đã xem, tin công nghệ.
 */
require __DIR__ . '/includes/init.php';

$heroBanners = db_all("SELECT * FROM banners WHERE status = 1 AND position = 'hero' ORDER BY sort_order, id");
$sideBanners = db_all("SELECT * FROM banners WHERE status = 1 AND position = 'side' ORDER BY sort_order, id LIMIT 3");
$promoBanners = db_all("SELECT * FROM banners WHERE status = 1 AND position = 'promo' ORDER BY sort_order, id");
$coupons = available_coupons(4);
$categories = get_categories();

// ---- Flash Sale: phiên đang diễn ra, nếu không có thì hiện phiên sắp tới ----
$sessions = flash_today_sessions();
$liveSession = null;
$nextSession = null;
foreach ($sessions as $s) {
    if ($s['state'] === 'live' && !$liveSession) $liveSession = $s;
    if ($s['state'] === 'upcoming' && !$nextSession) $nextSession = $s;
}
$flashProducts = [];
if ($liveSession) {
    $flashIds = array_keys(flash_items());
    $flashProducts = get_products_by_ids($flashIds);
    usort($flashProducts, function ($a, $b) {
        return product_pricing($b)['percent'] <=> product_pricing($a)['percent'];
    });
} elseif ($nextSession) {
    $flashProducts = flash_sale_products((int) $nextSession['id']);
}

// ---- Sản phẩm theo danh mục ----
$sections = [];
foreach ($categories as $c) {
    $limit = in_array($c['slug'], ['dien-thoai', 'laptop'], true) ? 10 : 5;
    $items = get_products('p.category_id = ?', [$c['id']], 'p.is_featured DESC, p.sold DESC', $limit);
    if ($items) {
        $sections[] = ['cat' => $c, 'items' => $items, 'brands' => category_brands((int) $c['id'])];
    }
}

$brands = array_filter(get_brands(), function ($b) { return $b['product_count'] > 0; });
$recent = get_products_by_ids(recent_ids());
$posts = db_all("SELECT p.*, u.full_name AS author FROM posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.status = 'published' ORDER BY p.created_at DESC LIMIT 4");

$bodyClass = 'page-home';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <!-- ============ KHU VỰC ĐẦU TRANG ============ -->
    <section class="home-top">
        <nav class="home-cats d-none d-lg-block" aria-label="Danh mục sản phẩm">
            <?= render_cat_menu($categories) ?>
        </nav>

        <?php if ($heroBanners): ?>
            <div class="hero" data-slider aria-roledescription="carousel" aria-label="Chương trình nổi bật">
                <div class="hero-viewport">
                    <div class="hero-track">
                        <?php foreach ($heroBanners as $i => $b): ?>
                            <a class="hero-slide" href="<?= e(url($b['link'] ?: '')) ?>" role="group" aria-roledescription="slide" aria-label="<?= ($i + 1) . ' / ' . count($heroBanners) ?>">
                                <img src="<?= e(upload_url($b['image'])) ?>" alt="<?= e($b['title'] . ' - ' . $b['subtitle']) ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?> width="1380" height="600">
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <button class="hero-nav is-prev" type="button" data-prev aria-label="Banner trước"><i class="bi bi-chevron-left"></i></button>
                    <button class="hero-nav is-next" type="button" data-next aria-label="Banner sau"><i class="bi bi-chevron-right"></i></button>
                </div>
                <div class="hero-tabs" role="tablist">
                    <?php foreach ($heroBanners as $i => $b): ?>
                        <button type="button" role="tab" class="<?= $i ? '' : 'is-active' ?>" data-go="<?= $i ?>" aria-selected="<?= $i ? 'false' : 'true' ?>">
                            <strong><?= e($b['title']) ?></strong><span><?= e($b['subtitle']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="home-side d-none d-xl-flex">
            <?php foreach ($sideBanners as $b): ?>
                <a href="<?= e(url($b['link'] ?: '')) ?>"><img src="<?= e(upload_url($b['image'])) ?>" alt="<?= e($b['title'] . ' - ' . $b['subtitle']) ?>" loading="lazy" width="580" height="200"></a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Danh mục dạng biểu tượng (màn hình nhỏ) -->
    <nav class="cat-icons d-lg-none" aria-label="Danh mục nhanh">
        <a href="<?= url('flash-sale.php') ?>" class="is-flash"><span><i class="bi bi-lightning-charge-fill"></i></span>Flash Sale</a>
        <?php foreach ($categories as $c): ?>
            <a href="<?= url('products.php?cat=' . $c['slug']) ?>"><span><i class="bi bi-<?= e($c['icon']) ?>"></i></span><?= e($c['name']) ?></a>
        <?php endforeach; ?>
    </nav>

    <!-- ============ MÃ GIẢM GIÁ ============ -->
    <?php if ($coupons): ?>
        <section class="vouchers" aria-labelledby="voucherTitle">
            <h2 class="visually-hidden" id="voucherTitle">Mã giảm giá</h2>
            <?php foreach ($coupons as $cp): ?>
                <div class="voucher">
                    <div class="voucher-value"><small>Giảm</small><?= e(coupon_value_label($cp)) ?></div>
                    <div class="voucher-body">
                        <strong><?= e($cp['description']) ?></strong>
                        <span>HSD: <?= $cp['ends_at'] ? format_date($cp['ends_at']) : 'Không giới hạn' ?></span>
                    </div>
                    <button type="button" class="voucher-copy" data-copy="<?= e($cp['code']) ?>" aria-label="Sao chép mã <?= e($cp['code']) ?>"><span><?= e($cp['code']) ?></span><i class="bi bi-copy"></i></button>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- ============ FLASH SALE ============ -->
    <?php if ($flashProducts): ?>
        <section class="flash" aria-labelledby="flashTitle">
            <div class="flash-head">
                <h2 class="flash-title" id="flashTitle">
                    <svg viewBox="0 0 100 160" aria-hidden="true"><polygon points="62,0 8,92 46,92 30,160 94,58 54,58 74,0"/></svg>
                    <span>Flash Sale</span>
                </h2>
                <div class="flash-timer">
                    <?php if ($liveSession): ?>
                        <span>Kết thúc sau</span><?= render_countdown((int) $liveSession['end_ts'], 'is-lg') ?>
                    <?php else: ?>
                        <span>Bắt đầu sau</span><?= render_countdown((int) $nextSession['start_ts'], 'is-lg') ?>
                    <?php endif; ?>
                </div>
                <ol class="flash-sessions" aria-label="Khung giờ hôm nay">
                    <?php foreach ($sessions as $s): ?>
                        <li class="is-<?= e($s['state']) ?>">
                            <b><?= date('H:i', $s['start_ts']) ?> – <?= date('H:i', $s['end_ts'] - 1) ?></b>
                            <span><?= $s['state'] === 'live' ? 'Đang diễn ra' : ($s['state'] === 'upcoming' ? 'Sắp diễn ra' : 'Đã kết thúc') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <a class="flash-more" href="<?= url('flash-sale.php') ?>">Xem tất cả <i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="rail-wrap">
                <div class="rail" data-rail>
                    <?php foreach (array_slice($flashProducts, 0, 12) as $p): ?>
                        <?= render_product_card($p, ['compact' => true]) ?>
                    <?php endforeach; ?>
                </div>
                <button class="rail-nav is-prev" type="button" data-rail-prev aria-label="Cuộn trái"><i class="bi bi-chevron-left"></i></button>
                <button class="rail-nav is-next" type="button" data-rail-next aria-label="Cuộn phải"><i class="bi bi-chevron-right"></i></button>
            </div>
        </section>
    <?php endif; ?>

    <!-- ============ SẢN PHẨM THEO DANH MỤC ============ -->
    <?php foreach ($sections as $idx => $sec): $c = $sec['cat']; ?>
        <section class="shelf" aria-labelledby="shelf-<?= e($c['slug']) ?>">
            <div class="shelf-head">
                <h2 id="shelf-<?= e($c['slug']) ?>"><a href="<?= url('products.php?cat=' . $c['slug']) ?>"><?= e($c['name']) ?> nổi bật</a></h2>
                <div class="shelf-brands">
                    <?php foreach (array_slice($sec['brands'], 0, 8) as $b): ?>
                        <?= render_brand_chip($b, url('products.php?cat=' . $c['slug'] . '&brand=' . $b['slug'])) ?>
                    <?php endforeach; ?>
                    <a class="brand-chip is-all" href="<?= url('products.php?cat=' . $c['slug']) ?>">Xem tất cả</a>
                </div>
            </div>
            <div class="grid-products<?= count($sec['items']) <= 5 ? ' is-one-row' : '' ?>">
                <?php foreach ($sec['items'] as $p): ?>
                    <?= render_product_card($p) ?>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if (($idx === 0 || $idx === 2) && $promoBanners): $pair = array_splice($promoBanners, 0, 2); ?>
            <div class="promo-row">
                <?php foreach ($pair as $b): ?>
                    <a href="<?= e(url($b['link'] ?: '')) ?>"><img src="<?= e(upload_url($b['image'])) ?>" alt="<?= e($b['title'] . ' - ' . $b['subtitle']) ?>" loading="lazy" width="1224" height="400"></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- ============ THƯƠNG HIỆU ============ -->
    <section class="shelf" aria-labelledby="brandTitle">
        <div class="shelf-head"><h2 id="brandTitle">Thương hiệu chính hãng</h2></div>
        <div class="brand-wall">
            <?php foreach ($brands as $b): ?>
                <a href="<?= url('products.php?brand=' . $b['slug']) ?>" style="--brand: <?= e($b['color']) ?>">
                    <?php if ($b['logo']): ?><img src="<?= e(upload_url($b['logo'])) ?>" alt="<?= e($b['name']) ?>"><?php else: ?><strong><?= e($b['name']) ?></strong><?php endif; ?>
                    <span><?= (int) $b['product_count'] ?> sản phẩm</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ============ ĐÃ XEM ============ -->
    <?php if ($recent): ?>
        <section class="shelf" aria-labelledby="recentTitle">
            <div class="shelf-head"><h2 id="recentTitle">Sản phẩm bạn đã xem</h2></div>
            <div class="rail-wrap">
                <div class="rail" data-rail>
                    <?php foreach ($recent as $p): ?><?= render_product_card($p, ['compact' => true]) ?><?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ============ TIN CÔNG NGHỆ ============ -->
    <?php if ($posts): ?>
        <section class="shelf" aria-labelledby="newsTitle">
            <div class="shelf-head">
                <h2 id="newsTitle"><a href="<?= url('blog.php') ?>">Tin công nghệ</a></h2>
                <a class="shelf-more" href="<?= url('blog.php') ?>">Xem tất cả <i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="news-grid">
                <?php foreach ($posts as $i => $post): ?>
                    <a class="news-card<?= $i === 0 ? ' is-lead' : '' ?>" href="<?= url('post.php?slug=' . urlencode($post['slug'])) ?>">
                        <img src="<?= e(upload_url($post['thumbnail'])) ?>" alt="" loading="lazy" width="1200" height="675">
                        <div>
                            <span class="news-topic"><?= e($post['topic']) ?></span>
                            <h3><?= e($post['title']) ?></h3>
                            <?php if ($i === 0): ?><p><?= e($post['excerpt']) ?></p><?php endif; ?>
                            <small><?= time_ago($post['created_at']) ?> · <?= number_format($post['views'], 0, ',', '.') ?> lượt xem</small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
