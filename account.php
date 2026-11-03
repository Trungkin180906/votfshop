<?php
/**
 * TÀI KHOẢN - TỔNG QUAN: hạng thành viên, thống kê mua sắm, đơn gần đây, mã giảm giá
 */
require __DIR__ . '/includes/init.php';

$user = require_login();
$spent = (int) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ? AND status = 'completed'", [$user['id']]);
$tier = member_tier($spent);
$orderCount = (int) db_value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$user['id']]);
$activeCount = (int) db_value("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('pending','confirmed','shipping')", [$user['id']]);
$wishCount = (int) db_value('SELECT COUNT(*) FROM wishlists WHERE user_id = ?', [$user['id']]);
$recentOrders = db_all('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 3', [$user['id']]);
$coupons = available_coupons(4);
$recent = get_products_by_ids(array_slice(recent_ids(), 0, 5));

$pageTitle = 'Tài khoản của tôi';
$accountActive = 'overview';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb(['Tài khoản']) ?>
    <div class="account-layout">
        <?php require __DIR__ . '/includes/account-nav.php'; ?>
        <div class="d-grid gap-3">
            <section class="tier-card">
                <small class="opacity-75">Hạng thành viên</small>
                <div class="tier-name"><?= e($tier['current']['name']) ?></div>
                <div class="tier-progress"><i style="width:<?= $tier['progress'] ?>%"></i></div>
                <small>
                    <?php if ($tier['next']): ?>
                        Chi tiêu thêm <strong><?= format_price($tier['next']['from'] - $spent) ?></strong> để lên hạng <?= e($tier['next']['name']) ?>
                    <?php else: ?>
                        Bạn đang ở hạng cao nhất. Cảm ơn bạn đã đồng hành cùng VoltShop!
                    <?php endif; ?>
                </small>
            </section>
            <div class="stat-grid">
                <div class="stat"><small>Tổng chi tiêu</small><strong><?= short_price($spent) ?></strong></div>
                <div class="stat"><small>Điểm tích lũy</small><strong><?= number_format(intdiv($spent, 1000), 0, ',', '.') ?></strong></div>
                <div class="stat"><small>Đơn hàng</small><strong><?= $orderCount ?></strong></div>
                <div class="stat"><small>Đang xử lý</small><strong><?= $activeCount ?></strong></div>
                <div class="stat"><small>Yêu thích</small><strong><?= $wishCount ?></strong></div>
            </div>
            <section class="panel">
                <div class="d-flex justify-content-between align-items-center px-3 pt-3"><h2 class="panel-title mb-0"><i class="bi bi-receipt"></i>Đơn hàng gần đây</h2><a href="<?= url('orders.php') ?>" class="small fw-semibold">Xem tất cả</a></div>
                <?php if (!$recentOrders): ?><p class="p-3 mb-0 text-secondary">Bạn chưa có đơn hàng nào.</p><?php endif; ?>
                <?php foreach ($recentOrders as $o): ?>
                    <a class="order-card text-reset" href="<?= url('order.php?code=' . $o['code']) ?>">
                        <div class="order-card-head"><div><strong><?= e($o['code']) ?></strong><span class="small text-secondary ms-2"><?= format_date($o['created_at'], 'd/m/Y') ?></span></div>
                            <div class="d-flex gap-3 align-items-center"><strong class="text-spark fw-display"><?= format_price($o['total']) ?></strong><?= order_status_badge($o['status']) ?></div></div>
                    </a>
                <?php endforeach; ?>
            </section>
            <?php if ($coupons): ?>
                <section class="panel panel-pad">
                    <h2 class="panel-title"><i class="bi bi-ticket-perforated"></i>Mã giảm giá dành cho bạn</h2>
                    <div class="vouchers mt-0" style="grid-auto-columns:minmax(260px,1fr)">
                        <?php foreach ($coupons as $cp): ?>
                            <div class="voucher" style="box-shadow:none;border:1px solid var(--line)">
                                <div class="voucher-value"><small>Giảm</small><?= e(coupon_value_label($cp)) ?></div>
                                <div class="voucher-body"><strong><?= e($cp['description']) ?></strong><span>HSD: <?= $cp['ends_at'] ? format_date($cp['ends_at']) : 'Không giới hạn' ?></span></div>
                                <button type="button" class="voucher-copy" data-copy="<?= e($cp['code']) ?>"><span><?= e($cp['code']) ?></span><i class="bi bi-copy"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($recent): ?>
                <section>
                    <h2 class="panel-title"><i class="bi bi-clock-history"></i>Đã xem gần đây</h2>
                    <div class="grid-products"><?php foreach ($recent as $p): ?><?= render_product_card($p, ['compact' => true]) ?><?php endforeach; ?></div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
