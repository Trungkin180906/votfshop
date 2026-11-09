<?php
/**
 * CHI TIẾT SẢN PHẨM
 * Thư viện nhiều ảnh, chọn phiên bản / màu (giá đổi theo biến thể), giá Flash Sale + đếm ngược,
 * khuyến mãi, thêm giỏ (AJAX) / mua ngay, tính trả góp, thông số kỹ thuật, đánh giá sao, sản phẩm liên quan.
 */
require __DIR__ . '/includes/init.php';

$slug = (string) ($_GET['slug'] ?? '');
$product = db_one(product_select_sql() . ' WHERE p.slug = ? AND p.status = 1', [$slug]);
if (!$product) {
    not_found('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
}
$pid = (int) $product['id'];
$user = current_user();

// ---------------- Gửi đánh giá ----------------
if (is_post() && input('action') === 'review') {
    verify_csrf();
    if (!$user) {
        redirect('login.php?redirect=' . urlencode(product_url($product) . '#reviews'));
    }
    $rating = (int) input('rating');
    $comment = trim((string) input('comment'));
    if ($rating < 1 || $rating > 5) {
        flash('danger', 'Vui lòng chọn số sao từ 1 đến 5.');
    } elseif (mb_strlen($comment) < 10) {
        flash('danger', 'Nội dung đánh giá cần ít nhất 10 ký tự.');
    } else {
        $comment = mb_substr($comment, 0, 1000);
        $old = db_one('SELECT id FROM reviews WHERE product_id = ? AND user_id = ?', [$pid, $user['id']]);
        if ($old) {
            db_update('reviews', ['rating' => $rating, 'comment' => $comment, 'status' => 1], (int) $old['id']);
            flash('success', 'Đã cập nhật đánh giá của bạn. Cảm ơn bạn!');
        } else {
            db_insert('reviews', ['product_id' => $pid, 'user_id' => $user['id'], 'rating' => $rating, 'comment' => $comment]);
            flash('success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
        }
    }
    redirect(product_url($product) . '#reviews');
}

// ---------------- Lượt xem & đã xem ----------------
if (empty($_SESSION['viewed'][$pid])) {
    db_query('UPDATE products SET views = views + 1 WHERE id = ?', [$pid]);
    $_SESSION['viewed'][$pid] = 1;
}
recent_add($pid);

// ---------------- Dữ liệu ----------------
$images = db_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$pid]);
$variantRows = db_all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order, id', [$pid]);
$flash = flash_item($pid);
$variants = [];
$versionPrices = [];
foreach ($variantRows as $v) {
    $pr = pricing($v, $flash);
    $variants[] = ['id' => (int) $v['id'], 'version' => $v['version'], 'color' => $v['color'], 'hex' => $v['color_hex'],
        'price' => $pr['price'], 'original' => $pr['original'], 'percent' => $pr['percent'], 'stock' => (int) $v['stock']];
    if (!isset($versionPrices[$v['version']]) || $pr['price'] < $versionPrices[$v['version']]) {
        $versionPrices[$v['version']] = $pr['price'];
    }
}
$hasVersions = count($versionPrices) > 1 || (count($versionPrices) === 1 && array_key_first($versionPrices) !== '');
$hasColors = (bool) array_filter(array_column($variantRows, 'color'), 'strlen');
// biến thể mặc định: còn hàng đầu tiên
$default = null;
foreach ($variants as $v) {
    if ($v['stock'] > 0) { $default = $v; break; }
}
$default = $default ?: ($variants[0] ?? null);
$pricingNow = $default ?: ['price' => 0, 'original' => 0, 'percent' => 0, 'stock' => 0];

$specs = db_all('SELECT * FROM product_specs WHERE product_id = ? ORDER BY sort_order, id', [$pid]);
$specGroups = [];
foreach ($specs as $s) {
    $specGroups[$s['spec_group']][] = $s;
}
$highlights = array_values(array_filter(array_map('trim', explode("\n", (string) $product['short_description']))));
$promotions = array_values(array_filter(array_map('trim', explode("\n", (string) $product['promotions']))));

$rating = rating_summary($pid);
$reviews = db_all("SELECT r.*, u.full_name, u.avatar,
        EXISTS(SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id
               WHERE o.user_id = r.user_id AND oi.product_id = r.product_id AND o.status = 'completed') AS bought
    FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status = 1 ORDER BY r.created_at DESC LIMIT 30", [$pid]);
$myReview = $user ? db_one('SELECT * FROM reviews WHERE product_id = ? AND user_id = ?', [$pid, $user['id']]) : null;

$eff = (int) $product['sale_price'] ?: (int) $product['price'];
$related = get_products('p.category_id = ? AND p.id <> ?', [$product['category_id'], $pid], 'ABS(CAST(p.price AS SIGNED) - ' . (int) $eff . ') ASC', 10);
$sameBrand = get_products('p.brand_id = ? AND p.id <> ? AND p.category_id <> ?', [$product['brand_id'], $pid, $product['category_id']], 'p.sold DESC', 10);
$wished = in_array($pid, wishlist_ids(), true);
$compared = in_array($pid, compare_ids(), true);

$pageTitle = $product['name'] . ' chính hãng, giá tốt';
$metaDescription = excerpt($product['short_description'] ?: $product['description'], 155);
$bodyClass = 'page-product';
require __DIR__ . '/includes/header.php';
?>
<div class="container" data-product>
    <?= render_breadcrumb([[$product['category_name'], url('products.php?cat=' . $product['category_slug'])],
        [$product['brand_name'], url('products.php?cat=' . $product['category_slug'] . '&brand=' . $product['brand_slug'])], $product['name']]) ?>

    <div class="pd-head">
        <h1><?= e($product['name']) ?></h1>
        <div class="pd-meta">
            <?php if ($rating['total']): ?>
                <a href="#reviews"><?= render_stars($rating['avg']) ?> <strong class="text-body"><?= $rating['avg'] ?></strong> (<?= $rating['total'] ?> đánh giá)</a>
            <?php else: ?>
                <a href="#reviews">Chưa có đánh giá</a>
            <?php endif; ?>
            <span>Đã bán <?= number_format((int) $product['sold'], 0, ',', '.') ?></span>
            <button type="button" class="js-compare<?= $compared ? ' is-on' : '' ?>" data-id="<?= $pid ?>" aria-pressed="<?= $compared ? 'true' : 'false' ?>"><i class="bi bi-plus-circle"></i>So sánh</button>
            <button type="button" class="js-wish<?= $wished ? ' is-on' : '' ?>" data-id="<?= $pid ?>" aria-pressed="<?= $wished ? 'true' : 'false' ?>"><i class="bi bi-heart<?= $wished ? '-fill' : '' ?>"></i><span data-wish-label><?= $wished ? 'Đã thích' : 'Yêu thích' ?></span></button>
        </div>
    </div>

    <div class="pd-layout">
        <!-- ======== ẢNH + ĐẶC ĐIỂM ======== -->
        <div class="gallery-sticky">
            <div class="gallery">
                <div class="gallery-main">
                    <img data-gallery-main src="<?= e(upload_url($images[0]['image'] ?? null)) ?>" alt="<?= e($product['name']) ?>" width="600" height="600">
                    <?php if (count($images) > 1): ?>
                        <button class="hero-nav is-prev" type="button" data-gallery-prev aria-label="Ảnh trước"><i class="bi bi-chevron-left"></i></button>
                        <button class="hero-nav is-next" type="button" data-gallery-next aria-label="Ảnh sau"><i class="bi bi-chevron-right"></i></button>
                    <?php endif; ?>
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($images as $i => $img): ?>
                            <button type="button" class="<?= $i ? '' : 'is-active' ?>" data-thumb="<?= e(upload_url($img['image'])) ?>" aria-label="Xem ảnh <?= $i + 1 ?>">
                                <img src="<?= e(upload_url($img['image'])) ?>" alt="" loading="lazy" width="68" height="68">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($highlights): ?>
                <div class="highlights">
                    <h2>Đặc điểm nổi bật</h2>
                    <ul><?php foreach ($highlights as $hl): ?><li><?= e($hl) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
        </div>

        <!-- ======== MUA HÀNG ======== -->
        <div class="buybox">
            <?php if ($hasVersions): ?>
                <div class="opt-group">
                    <h2>Phiên bản</h2>
                    <div class="opt-grid">
                        <?php foreach ($versionPrices as $ver => $vp): ?>
                            <button type="button" class="opt" data-version="<?= e($ver) ?>" aria-pressed="false"><strong><?= e($ver ?: 'Tiêu chuẩn') ?></strong><small><?= format_price($vp) ?></small></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($hasColors): ?>
                <div class="opt-group">
                    <h2>Màu sắc</h2>
                    <div class="opt-grid" data-colors></div>
                </div>
            <?php endif; ?>

            <div class="price-box<?= $flash ? ' is-flash' : '' ?>">
                <?php if ($flash): ?>
                    <div class="flash-strip"><span><i class="bi bi-lightning-charge-fill"></i> Flash Sale</span><span class="d-flex align-items-center gap-2"><small class="fw-normal" style="font-style:normal;font-family:var(--font)">Kết thúc sau</small><?= render_countdown((int) $flash['ends_ts']) ?></span></div>
                <?php endif; ?>
                <div class="d-flex flex-wrap align-items-baseline gap-2">
                    <span class="price-now" data-price-now><?= format_price($pricingNow['price']) ?></span>
                    <span class="price-was"><s data-price-was <?= $pricingNow['original'] > $pricingNow['price'] ? '' : 'hidden' ?>><?= format_price($pricingNow['original']) ?></s></span>
                    <span class="price-pct" data-price-pct <?= $pricingNow['percent'] ? '' : 'hidden' ?>>-<?= (int) $pricingNow['percent'] ?>%</span>
                </div>
                <?php if ($flash): ?>
                    <?php $pct = (int) round($flash['sold'] * 100 / max(1, $flash['quantity'])); ?>
                    <div class="pcard-meter"><span class="meter-fill" style="width:<?= max(8, $pct) ?>%"></span><span class="meter-text"><i class="bi bi-lightning-charge-fill"></i>Đã bán <?= (int) $flash['sold'] ?>/<?= (int) $flash['quantity'] ?> suất giá sốc</span></div>
                <?php else: ?>
                    <small class="text-secondary">Giá đã bao gồm VAT. <?= $product['installment'] && $pricingNow['price'] >= 3000000 ? 'Hỗ trợ trả góp 0%.' : '' ?></small>
                <?php endif; ?>
            </div>

            <?php if ($promotions): ?>
                <div class="promo-box">
                    <h2><i class="bi bi-gift-fill"></i>Khuyến mãi</h2>
                    <ol><?php foreach ($promotions as $promo): ?><li><?= e($promo) ?></li><?php endforeach; ?></ol>
                </div>
            <?php endif; ?>

            <form class="js-add-cart d-grid gap-3" method="post" action="<?= url('cart-action.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="variant_id" value="<?= (int) ($default['id'] ?? 0) ?>">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="qty">
                        <button type="button" data-qty="-1" aria-label="Giảm số lượng"><i class="bi bi-dash"></i></button>
                        <input type="number" name="qty" value="1" min="1" max="10" aria-label="Số lượng">
                        <button type="button" data-qty="1" aria-label="Tăng số lượng"><i class="bi bi-plus"></i></button>
                    </div>
                    <span class="stock-note" data-stock></span>
                </div>
                <div class="buy-actions">
                    <button class="btn btn-spark btn-buy" type="submit" name="buy_now" value="1" data-buy>
                        <strong>MUA NGAY</strong><small>Giao nhanh 2 giờ hoặc nhận tại cửa hàng</small>
                    </button>
                    <button class="btn-addcart" type="submit" data-buy aria-label="Thêm vào giỏ hàng"><i class="bi bi-cart-plus"></i>Thêm giỏ</button>
                </div>
                <?php if ($product['installment'] && $pricingNow['price'] >= 3000000): ?>
                    <div class="buy-secondary">
                        <button type="button" class="btn btn-volt" data-bs-toggle="modal" data-bs-target="#installmentModal"><span>TRẢ GÓP 0%</span><small>Duyệt nhanh qua điện thoại</small></button>
                        <button type="button" class="btn btn-volt" data-bs-toggle="modal" data-bs-target="#installmentModal"><span>TRẢ GÓP QUA THẺ</span><small>Visa, Mastercard, JCB</small></button>
                    </div>
                <?php endif; ?>
            </form>

            <div class="policies">
                <div><i class="bi bi-shield-check"></i><span>Bảo hành <?= e($product['warranty'] ?: '12 tháng') ?></span></div>
                <div><i class="bi bi-arrow-repeat"></i><span>1 đổi 1 trong 30 ngày nếu lỗi nhà sản xuất</span></div>
                <div><i class="bi bi-box-seam"></i><span>Mới 100%, nguyên hộp, đầy đủ phụ kiện</span></div>
                <div><i class="bi bi-truck"></i><span>Giao miễn phí đơn từ <?= short_price(FREE_SHIP_FROM) ?></span></div>
            </div>
        </div>
    </div>

    <!-- ======== MÔ TẢ, THÔNG SỐ, ĐÁNH GIÁ ======== -->
    <div class="pd-sections">
        <div class="d-grid gap-3">
            <section class="panel panel-pad pd-desc" aria-labelledby="descTitle">
                <h2 class="panel-title" id="descTitle"><i class="bi bi-file-text"></i>Thông tin sản phẩm</h2>
                <div class="prose"><?= $product['description'] ?: '<p>Đang cập nhật.</p>' ?></div>
                <div class="more-fade"></div>
                <div class="text-center mt-3"><button type="button" class="btn btn-outline-volt" data-more>Xem thêm <i class="bi bi-chevron-down"></i></button></div>
            </section>

            <section class="panel panel-pad" id="reviews" aria-labelledby="reviewTitle">
                <h2 class="panel-title" id="reviewTitle"><i class="bi bi-star"></i>Đánh giá <?= e($product['name']) ?></h2>
                <div class="review-summary">
                    <div class="review-score"><strong><?= $rating['total'] ? $rating['avg'] : '–' ?></strong><?= render_stars((float) $rating['avg']) ?><small><?= $rating['total'] ?> đánh giá</small></div>
                    <div class="review-bars">
                        <?php foreach ($rating['dist'] as $star => $n): ?>
                            <div><span><?= $star ?> <i class="bi bi-star-fill text-warning"></i></span><span class="bar"><i style="width:<?= $rating['total'] ? round($n * 100 / $rating['total']) : 0 ?>%"></i></span><span><?= $n ?></span></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($user): ?>
                    <form method="post" class="py-3 border-bottom" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="review">
                        <p class="fw-semibold mb-1"><?= $myReview ? 'Cập nhật đánh giá của bạn' : 'Bạn thấy sản phẩm này thế nào?' ?></p>
                        <div class="star-input mb-2" role="radiogroup" aria-label="Chọn số sao">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= (int) ($myReview['rating'] ?? 0) === $i ? 'checked' : '' ?>>
                                <label for="star<?= $i ?>" title="<?= $i ?> sao"><i class="bi bi-star-fill"></i></label>
                            <?php endfor; ?>
                        </div>
                        <textarea class="form-control mb-2" name="comment" rows="3" maxlength="1000" placeholder="Chia sẻ trải nghiệm của bạn (tối thiểu 10 ký tự)" aria-label="Nội dung đánh giá"><?= e($myReview['comment'] ?? '') ?></textarea>
                        <button class="btn btn-volt" type="submit"><?= $myReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button>
                    </form>
                <?php else: ?>
                    <p class="py-3 border-bottom mb-0"><a href="<?= url('login.php?redirect=' . urlencode(product_url($product) . '#reviews')) ?>">Đăng nhập</a> để viết đánh giá cho sản phẩm này.</p>
                <?php endif; ?>

                <?php foreach ($reviews as $r): ?>
                    <article class="review">
                        <?= render_avatar($r, 40) ?>
                        <div>
                            <div class="review-head">
                                <strong><?= e($r['full_name']) ?></strong>
                                <?php if ($r['bought']): ?><span class="badge-bought"><i class="bi bi-patch-check-fill"></i>Đã mua tại VoltShop</span><?php endif; ?>
                                <small><?= time_ago($r['created_at']) ?></small>
                            </div>
                            <?= render_stars((float) $r['rating']) ?>
                            <p><?= nl2br(e($r['comment'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php if (!$reviews): ?><p class="text-secondary pt-3 mb-0">Chưa có đánh giá nào. Hãy là người đầu tiên đánh giá sản phẩm!</p><?php endif; ?>
            </section>
        </div>

        <section class="panel panel-pad spec-short" aria-labelledby="specTitle">
            <h2 class="panel-title" id="specTitle"><i class="bi bi-cpu"></i>Thông số kỹ thuật</h2>
            <?php if ($specGroups): ?>
                <table class="spec-table">
                    <?php $row = 0; foreach ($specGroups as $group => $items): ?>
                        <tr class="<?= $row >= 8 ? 'is-extra' : '' ?>"><th colspan="2"><?= e($group) ?></th></tr>
                        <?php foreach ($items as $s): $row++; ?>
                            <tr class="<?= $row > 8 ? 'is-extra' : '' ?>"><td><?= e($s['name']) ?></td><td><?= e($s['value']) ?></td></tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </table>
                <?php if ($row > 8): ?><button type="button" class="btn btn-outline-volt w-100 mt-3" data-spec-more>Xem cấu hình chi tiết</button><?php endif; ?>
            <?php else: ?>
                <p class="text-secondary mb-0">Đang cập nhật.</p>
            <?php endif; ?>
        </section>
    </div>

    <?php foreach ([['Sản phẩm tương tự', $related], ['Cùng thương hiệu ' . $product['brand_name'], $sameBrand]] as [$secTitle, $list]): ?>
        <?php if ($list): ?>
            <section class="shelf">
                <div class="shelf-head"><h2><?= e($secTitle) ?></h2></div>
                <div class="rail-wrap">
                    <div class="rail" data-rail><?php foreach ($list as $p): ?><?= render_product_card($p, ['compact' => true]) ?><?php endforeach; ?></div>
                    <button class="rail-nav is-prev" type="button" data-rail-prev aria-label="Cuộn trái"><i class="bi bi-chevron-left"></i></button>
                    <button class="rail-nav is-next" type="button" data-rail-next aria-label="Cuộn phải"><i class="bi bi-chevron-right"></i></button>
                </div>
            </section>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="sticky-buy">
        <div class="flex-grow-1"><small class="d-block text-secondary text-truncate"><?= e($product['name']) ?></small><span class="price-now" data-price-now><?= format_price($pricingNow['price']) ?></span></div>
        <button type="button" class="btn btn-spark" onclick="document.querySelector('.js-add-cart [name=buy_now]').click()" data-buy>Mua ngay</button>
    </div>
</div>

<script type="application/json" id="variantData"><?= json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<?php if ($product['installment']): ?>
    <div class="modal fade" id="installmentModal" tabindex="-1" aria-labelledby="instTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title fs-5 fw-bold" id="instTitle">Tính trả góp 0% – <?= e($product['name']) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body d-grid gap-3" data-installment data-price="<?= (int) $pricingNow['price'] ?>">
                    <div>
                        <p class="fw-semibold mb-2">Trả trước</p>
                        <div class="seg">
                            <?php foreach ([0, 20, 30, 40, 50] as $i => $pre): ?>
                                <input type="radio" name="inst_pre" id="pre<?= $pre ?>" value="<?= $pre ?>" <?= $pre === 30 ? 'checked' : '' ?>><label for="pre<?= $pre ?>"><?= $pre ?>%</label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <p class="fw-semibold mb-2">Kỳ hạn</p>
                        <div class="seg">
                            <?php foreach ([3, 6, 9, 12] as $m): ?>
                                <input type="radio" name="inst_months" id="m<?= $m ?>" value="<?= $m ?>" <?= $m === 6 ? 'checked' : '' ?>><label for="m<?= $m ?>"><?= $m ?> tháng</label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="inst-result">
                        <span>Giá sản phẩm<br><strong data-inst-price></strong></span>
                        <span>Trả trước<br><strong data-inst-pre></strong></span>
                        <span>Số tiền vay<br><strong data-inst-loan></strong></span>
                        <span>Tổng phải trả<br><strong data-inst-total></strong></span>
                        <span class="inst-monthly">Góp mỗi tháng<br><strong data-inst-monthly></strong></span>
                    </div>
                    <p class="small text-secondary mb-0">Lãi suất 0%, không phí chuyển đổi (minh họa). Số tiền thực tế phụ thuộc chính sách đối tác tài chính khi duyệt hồ sơ.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
