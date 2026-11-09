<?php
/**
 * GIỎ HÀNG: sửa số lượng, xóa, áp mã giảm giá, xem phí giao hàng
 */
require __DIR__ . '/includes/init.php';

$cart = cart_details();
if ($cart['adjusted']) {
    flash('warning', 'Một số sản phẩm trong giỏ đã thay đổi tồn kho hoặc ngừng bán, giỏ hàng đã được cập nhật.');
}
if (!empty($_SESSION['coupon']) && $cart['coupon_error']) {
    $couponError = $cart['coupon_error'];
}
$coupons = available_coupons(6);

$pageTitle = 'Giỏ hàng';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb(['Giỏ hàng']) ?>
    <h1 class="page-title">Giỏ hàng của bạn <?php if ($cart['count']): ?><small class="fs-6 text-secondary fw-normal">(<?= $cart['count'] ?> sản phẩm)</small><?php endif; ?></h1>

    <?php if (!$cart['items']): ?>
        <?= render_empty('bag', 'Giỏ hàng đang trống', 'Hàng ngàn sản phẩm chính hãng đang chờ bạn. Đừng bỏ lỡ Flash Sale hôm nay nhé!',
            '<a class="btn btn-volt" href="' . url('flash-sale.php') . '"><i class="bi bi-lightning-charge-fill me-1"></i>Xem Flash Sale</a> <a class="btn btn-outline-volt" href="' . url() . '">Tiếp tục mua sắm</a>') ?>
    <?php else: ?>
        <ol class="steps" aria-label="Các bước mua hàng">
            <li class="is-current"><b>1</b>Giỏ hàng</li>
            <li><b>2</b>Thông tin đặt hàng</li>
            <li><b>3</b>Hoàn tất</li>
        </ol>
        <div class="cart-layout">
            <section class="panel" aria-label="Sản phẩm trong giỏ">
                <?php foreach ($cart['items'] as $it): ?>
                    <div class="cart-item">
                        <a href="<?= url('product.php?slug=' . urlencode($it['slug'])) ?>"><img src="<?= e(upload_url($it['image'])) ?>" alt="" width="88" height="88"></a>
                        <div>
                            <h3><a href="<?= url('product.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['name']) ?></a></h3>
                            <?php if ($it['label']): ?><div class="variant"><?= e($it['label']) ?></div><?php endif; ?>
                            <div class="unit mt-1"><?= format_price($it['unit_price']) ?><?php if ($it['original'] > $it['unit_price']): ?><s><?= format_price($it['original']) ?></s><?php endif; ?></div>
                            <?php if ($it['flash']): ?><span class="flash-chip mt-1"><i class="bi bi-lightning-charge-fill"></i>Giá Flash Sale</span><?php endif; ?>
                            <?php if ($it['flash_lost']): ?><small class="d-block text-warning mt-1">Không đủ suất Flash Sale cho số lượng này, áp dụng giá thường.</small><?php endif; ?>
                            <?php if ((int) $it['stock'] <= 5): ?><small class="d-block text-danger mt-1">Chỉ còn <?= (int) $it['stock'] ?> sản phẩm</small><?php endif; ?>
                        </div>
                        <div class="cart-item-side">
                            <form method="post" action="<?= url('cart-action.php') ?>" data-autosubmit>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="variant_id" value="<?= (int) $it['variant_id'] ?>">
                                <div class="qty">
                                    <button type="button" data-qty="-1" aria-label="Giảm"><i class="bi bi-dash"></i></button>
                                    <input type="number" name="qty" value="<?= (int) $it['qty'] ?>" min="1" max="<?= min(CART_MAX_PER_LINE, (int) $it['stock']) ?>" aria-label="Số lượng <?= e($it['name']) ?>">
                                    <button type="button" data-qty="1" aria-label="Tăng"><i class="bi bi-plus"></i></button>
                                </div>
                                <noscript><button class="btn btn-sm btn-link">Cập nhật</button></noscript>
                            </form>
                            <strong class="fw-display"><?= format_price($it['line_total']) ?></strong>
                            <form method="post" action="<?= url('cart-action.php') ?>" data-confirm="Xóa “<?= e($it['name']) ?>” khỏi giỏ hàng?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="variant_id" value="<?= (int) $it['variant_id'] ?>">
                                <button class="link-remove" type="submit"><i class="bi bi-trash3"></i>Xóa</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <aside class="summary d-grid gap-3">
                <section class="panel panel-pad">
                    <h2 class="panel-title"><i class="bi bi-ticket-perforated"></i>Mã giảm giá</h2>
                    <?php if ($cart['coupon']): ?>
                        <div class="coupon-applied">
                            <span><strong><?= e($cart['coupon']['code']) ?></strong> – giảm <?= format_price($cart['discount']) ?></span>
                            <form method="post" action="<?= url('cart-action.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove_coupon"><button class="link-remove" type="submit">Bỏ mã</button></form>
                        </div>
                    <?php else: ?>
                        <form class="coupon-form" method="post" action="<?= url('cart-action.php') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="coupon">
                            <label class="visually-hidden" for="couponCode">Mã giảm giá</label>
                            <input class="form-control" id="couponCode" name="code" placeholder="Nhập mã giảm giá" maxlength="30" value="<?= e($_SESSION['coupon'] ?? '') ?>">
                            <button class="btn btn-volt" type="submit">Áp dụng</button>
                        </form>
                        <?php if (!empty($couponError)): ?><div class="text-danger small mt-2"><?= e($couponError) ?></div><?php endif; ?>
                        <?php if ($coupons): ?>
                            <div class="coupon-suggest" aria-label="Mã có thể dùng">
                                <?php foreach ($coupons as $cp): ?>
                                    <button type="button" data-fill-coupon="<?= e($cp['code']) ?>" title="<?= e($cp['description']) ?>"><?= e($cp['code']) ?></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <section class="panel panel-pad">
                    <h2 class="panel-title"><i class="bi bi-receipt"></i>Tóm tắt đơn hàng</h2>
                    <?php if ($cart['subtotal'] < FREE_SHIP_FROM): ?>
                        <div class="freeship-meter">Mua thêm <strong><?= format_price(FREE_SHIP_FROM - $cart['subtotal']) ?></strong> để được miễn phí giao hàng
                            <div class="bar"><i style="width:<?= round($cart['subtotal'] * 100 / FREE_SHIP_FROM) ?>%"></i></div></div>
                    <?php endif; ?>
                    <div class="summary-row"><span>Tạm tính</span><span><?= format_price($cart['subtotal']) ?></span></div>
                    <?php if ($cart['discount']): ?><div class="summary-row is-discount"><span>Mã <?= e($cart['coupon']['code']) ?></span><span>-<?= format_price($cart['discount']) ?></span></div><?php endif; ?>
                    <div class="summary-row"><span>Phí giao hàng</span><span><?= $cart['shipping'] ? format_price($cart['shipping']) : 'Miễn phí' ?></span></div>
                    <div class="summary-row total"><span>Tổng cộng</span><span><?= format_price($cart['total']) ?></span></div>
                    <?php $saved = $cart['original_total'] - $cart['subtotal'] + $cart['discount']; ?>
                    <?php if ($saved > 0): ?><div class="summary-save">Bạn tiết kiệm được <?= format_price($saved) ?></div><?php endif; ?>
                    <a class="btn btn-spark btn-lg w-100 mt-3" href="<?= url('checkout.php') ?>">Tiến hành đặt hàng</a>
                    <a class="btn btn-link w-100 mt-1" href="<?= url() ?>">Tiếp tục mua sắm</a>
                </section>
            </aside>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
