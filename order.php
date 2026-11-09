<?php
/**
 * CHI TIẾT / THEO DÕI ĐƠN HÀNG
 * Xem được khi: là chủ đơn, là nhân viên/quản trị, hoặc vừa tra cứu đúng mã + số điện thoại.
 * Khách được tự hủy khi đơn còn "Chờ xác nhận".
 */
require __DIR__ . '/includes/init.php';

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
$order = $code !== '' ? db_one('SELECT * FROM orders WHERE code = ?', [$code]) : null;
$user = current_user();
$isOwner = $order && $user && (int) $order['user_id'] === (int) $user['id'];
$allowed = $order && ($isOwner || can_access_admin() || !empty($_SESSION['tracked'][$order['code']]));
if (!$order || !$allowed) {
    if (!$user && $order === null && $code === '') {
        redirect('orders.php');
    }
    not_found('Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn này.');
}

if (is_post() && input('action') === 'cancel') {
    verify_csrf();
    if (!$isOwner || $order['status'] !== 'pending') {
        flash('danger', 'Đơn hàng không thể hủy ở trạng thái hiện tại. Vui lòng liên hệ hotline ' . HOTLINE . '.');
    } else {
        $reason = trim((string) input('reason')) ?: 'Khách hàng tự hủy';
        try {
            cancel_order($order, $reason, (int) $user['id']);
            flash('success', 'Đã hủy đơn hàng ' . $order['code'] . '.');
        } catch (RuntimeException $ex) {
            flash('danger', $ex->getMessage());
        }
    }
    redirect('order.php?code=' . $order['code']);
}

$items = db_all('SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$order['id']]);
$histories = db_all('SELECT * FROM order_histories WHERE order_id = ? ORDER BY created_at, id', [$order['id']]);
$isNew = !empty($_GET['new']) && $isOwner;

$pageTitle = 'Đơn hàng ' . $order['code'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([$user ? ['Đơn hàng của tôi', url('orders.php')] : ['Tra cứu đơn hàng', url('orders.php')], $order['code']]) ?>

    <?php if ($isNew): ?>
        <section class="panel order-success mb-3">
            <div class="ok-ico"><i class="bi bi-check-lg"></i></div>
            <h1 class="page-title mb-1">Đặt hàng thành công!</h1>
            <p class="text-secondary mb-3">Cảm ơn <?= e($order['full_name']) ?>. Mã đơn của bạn là <strong class="text-body fw-display fs-5"><?= e($order['code']) ?></strong>. VoltShop sẽ gọi xác nhận trong ít phút.</p>
            <?php if ($order['payment_method'] === 'bank'): ?>
                <div class="alert alert-primary d-inline-block text-start mb-3"><strong>Chuyển khoản:</strong> <?= e(BANK_INFO) ?><br>Số tiền: <strong><?= format_price($order['total']) ?></strong> – Nội dung: <strong><?= e($order['code']) ?></strong></div><br>
            <?php endif; ?>
            <a class="btn btn-volt" href="<?= url() ?>">Tiếp tục mua sắm</a>
            <a class="btn btn-outline-volt" href="<?= url('orders.php') ?>">Xem đơn hàng của tôi</a>
            <ol class="steps justify-content-center mt-4 mb-0" aria-label="Các bước mua hàng">
                <li class="is-done"><b><i class="bi bi-check"></i></b>Giỏ hàng</li><li class="is-done"><b><i class="bi bi-check"></i></b>Thông tin đặt hàng</li><li class="is-current"><b>3</b>Hoàn tất</li>
            </ol>
        </section>
    <?php else: ?>
        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
            <h1 class="page-title m-0">Đơn hàng <?= e($order['code']) ?></h1>
            <?= order_status_badge($order['status']) ?>
            <span class="text-secondary small">Đặt lúc <?= format_date($order['created_at'], 'H:i d/m/Y') ?></span>
        </div>
    <?php endif; ?>

    <section class="panel panel-pad mb-3">
        <?= render_order_timeline($order, $histories) ?>
        <?php if ($order['status'] === 'cancelled' && $order['cancel_reason']): ?><p class="text-center text-secondary small mt-3 mb-0">Lý do hủy: <?= e($order['cancel_reason']) ?></p><?php endif; ?>
    </section>

    <div class="cart-layout">
        <section class="panel">
            <h2 class="panel-title px-3 pt-3 mb-0"><i class="bi bi-box-seam"></i>Sản phẩm</h2>
            <?php foreach ($items as $it): ?>
                <div class="cart-item">
                    <img src="<?= e(upload_url($it['image'])) ?>" alt="" width="88" height="88">
                    <div>
                        <h3><?php if ($it['slug']): ?><a href="<?= url('product.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['product_name']) ?></a><?php else: ?><?= e($it['product_name']) ?><?php endif; ?></h3>
                        <?php if ($it['variant_label']): ?><div class="variant"><?= e($it['variant_label']) ?></div><?php endif; ?>
                        <div class="unit mt-1"><?= format_price($it['price']) ?><?php if ($it['original_price'] > $it['price']): ?><s><?= format_price($it['original_price']) ?></s><?php endif; ?></div>
                        <?php if ($it['flash_item_id']): ?><span class="flash-chip mt-1"><i class="bi bi-lightning-charge-fill"></i>Giá Flash Sale</span><?php endif; ?>
                    </div>
                    <div class="cart-item-side"><span class="text-secondary">x<?= (int) $it['quantity'] ?></span><strong class="fw-display"><?= format_price($it['price'] * $it['quantity']) ?></strong></div>
                </div>
            <?php endforeach; ?>
        </section>

        <aside class="d-grid gap-3">
            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-geo-alt"></i>Nhận hàng</h2>
                <p class="mb-1"><strong><?= e($order['full_name']) ?></strong> · <?= e($order['phone']) ?></p>
                <p class="mb-1 small text-secondary"><?= e($order['email']) ?></p>
                <p class="mb-1"><span class="badge text-bg-light"><?= e(delivery_label($order['delivery_method'])) ?></span></p>
                <p class="mb-0"><?= e($order['address']) ?></p>
                <?php if ($order['note']): ?><p class="small text-secondary mt-2 mb-0">Ghi chú: <?= e($order['note']) ?></p><?php endif; ?>
            </section>
            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-receipt"></i>Thanh toán</h2>
                <div class="summary-row"><span>Phương thức</span><span class="text-end"><?= e(payment_label($order['payment_method'])) ?></span></div>
                <div class="summary-row"><span>Trạng thái</span><span><?= $order['payment_status'] === 'paid' ? '<span class="text-success fw-semibold">Đã thanh toán</span>' : 'Chưa thanh toán' ?></span></div>
                <div class="summary-row"><span>Tạm tính</span><span><?= format_price($order['subtotal']) ?></span></div>
                <?php if ($order['discount']): ?><div class="summary-row is-discount"><span>Mã <?= e($order['coupon_code']) ?></span><span>-<?= format_price($order['discount']) ?></span></div><?php endif; ?>
                <div class="summary-row"><span>Phí giao hàng</span><span><?= $order['shipping_fee'] ? format_price($order['shipping_fee']) : 'Miễn phí' ?></span></div>
                <div class="summary-row total"><span>Tổng cộng</span><span><?= format_price($order['total']) ?></span></div>
            </section>
            <?php if ($isOwner && $order['status'] === 'pending'): ?>
                <form method="post" class="panel panel-pad" data-confirm="Bạn chắc chắn muốn hủy đơn <?= e($order['code']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <label class="form-label" for="reason">Lý do hủy (không bắt buộc)</label>
                    <select class="form-select mb-2" id="reason" name="reason">
                        <option>Muốn đổi sang sản phẩm / phiên bản khác</option>
                        <option>Đặt nhầm, muốn đặt lại</option>
                        <option>Tìm được giá tốt hơn</option>
                        <option>Không còn nhu cầu</option>
                    </select>
                    <button class="btn btn-outline-danger w-100" type="submit">Hủy đơn hàng</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
