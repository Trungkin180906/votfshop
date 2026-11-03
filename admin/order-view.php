<?php
/**
 * ADMIN - CHI TIẾT & XỬ LÝ ĐƠN HÀNG
 * Luồng trạng thái: Chờ xác nhận -> Đã xác nhận -> Đang giao -> Hoàn thành (Hủy được trước khi hoàn thành).
 * Hủy đơn: hoàn tồn kho biến thể, hoàn suất Flash Sale, hoàn lượt mã giảm giá. Mọi bước được ghi lịch sử.
 */
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$order = db_one('SELECT * FROM orders WHERE id = ?', [$id]);
if (!$order) {
    flash('danger', 'Không tìm thấy đơn hàng.');
    redirect(admin_url('orders.php'));
}

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $note = mb_substr(trim((string) input('note')), 0, 200);

    if ($action === 'status') {
        $new = (string) input('status');
        if (!in_array($new, order_next_statuses($order['status']), true)) {
            flash('danger', 'Không thể chuyển đơn sang trạng thái này.');
        } elseif ($new === 'cancelled') {
            try {
                cancel_order($order, $note ?: 'Cửa hàng hủy đơn', (int) $adminUser['id']);
                flash('success', 'Đã hủy đơn ' . $order['code'] . ', tồn kho và suất khuyến mãi đã được hoàn lại.');
            } catch (RuntimeException $ex) {
                flash('danger', $ex->getMessage());
            }
        } else {
            $defaults = ['confirmed' => 'Cửa hàng đã xác nhận đơn', 'shipping' => 'Đã bàn giao cho đơn vị vận chuyển', 'completed' => 'Giao hàng thành công'];
            $pdo = db();
            $pdo->beginTransaction();
            db_query('UPDATE orders SET status = ?' . ($new === 'completed' ? ", payment_status = 'paid'" : '') . ' WHERE id = ?', [$new, $id]);
            db_insert('order_histories', ['order_id' => $id, 'status' => $new, 'note' => $note ?: $defaults[$new], 'user_id' => $adminUser['id']]);
            $pdo->commit();
            flash('success', 'Đơn ' . $order['code'] . ' đã chuyển sang “' . order_statuses()[$new]['label'] . '”.');
        }
        redirect(admin_url('order-view.php?id=' . $id));
    }

    if ($action === 'paid' && $order['status'] !== 'cancelled') {
        $paid = $order['payment_status'] === 'paid' ? 'unpaid' : 'paid';
        db_update('orders', ['payment_status' => $paid], $id);
        db_insert('order_histories', ['order_id' => $id, 'status' => $order['status'], 'note' => $paid === 'paid' ? 'Đã xác nhận nhận tiền' : 'Bỏ xác nhận thanh toán', 'user_id' => $adminUser['id']]);
        flash('success', $paid === 'paid' ? 'Đã đánh dấu đơn đã thanh toán.' : 'Đã chuyển về chưa thanh toán.');
        redirect(admin_url('order-view.php?id=' . $id));
    }

    if ($action === 'delete') {
        require_admin_only();
        if ($order['status'] !== 'cancelled') {
            flash('danger', 'Chỉ xóa được đơn hàng đã hủy.');
            redirect(admin_url('order-view.php?id=' . $id));
        }
        db_query('DELETE FROM orders WHERE id = ?', [$id]);
        flash('success', 'Đã xóa đơn hàng ' . $order['code'] . '.');
        redirect(admin_url('orders.php'));
    }
}

$items = db_all('SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$id]);
$histories = db_all('SELECT h.*, u.full_name FROM order_histories h LEFT JOIN users u ON u.id = h.user_id WHERE h.order_id = ? ORDER BY h.created_at, h.id', [$id]);
$customer = $order['user_id'] ? db_one("SELECT id, full_name, email, avatar, created_at, (SELECT COUNT(*) FROM orders WHERE user_id = users.id) AS order_count,
    (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = users.id AND status = 'completed') AS spent FROM users WHERE id = ?", [$order['user_id']]) : null;
$next = order_next_statuses($order['status']);
$labels = ['confirmed' => 'Xác nhận đơn', 'shipping' => $order['delivery_method'] === 'store' ? 'Đã chuẩn bị, chờ khách tới lấy' : 'Giao cho vận chuyển',
    'completed' => $order['delivery_method'] === 'store' ? 'Khách đã nhận hàng' : 'Đã giao thành công', 'cancelled' => 'Hủy đơn'];

$pageTitle = 'Đơn ' . $order['code'];
$activeMenu = 'orders';
$breadcrumb = [['Đơn hàng', admin_url('orders.php')]];
$pageActions = '<button class="btn btn-light no-print" type="button" onclick="window.print()"><i class="bi bi-printer"></i> In đơn</button>';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <section class="panel">
            <div class="panel-head"><h2>Sản phẩm trong đơn</h2><?= order_status_badge($order['status']) ?></div>
            <div class="table-responsive">
                <table class="table table-admin">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-end">SL</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><div class="cell-book"><img src="<?= e(upload_url($it['image'])) ?>" alt=""><div>
                                <?php if ($it['product_id']): ?><a href="<?= admin_url('product-form.php?id=' . $it['product_id']) ?>"><?= e($it['product_name']) ?></a><?php else: ?><strong><?= e($it['product_name']) ?></strong><?php endif; ?>
                                <small><?= e($it['variant_label'] ?: '') ?><?= $it['flash_item_id'] ? ' · <span class="text-danger">Flash Sale</span>' : '' ?><?= !$it['product_id'] ? ' · Sản phẩm đã bị xóa' : '' ?></small>
                            </div></div></td>
                            <td class="text-end"><?= format_price($it['price']) ?><?php if ($it['original_price'] > $it['price']): ?><br><del class="muted small"><?= format_price($it['original_price']) ?></del><?php endif; ?></td>
                            <td class="text-end"><?= (int) $it['quantity'] ?></td>
                            <td class="text-end fw-semibold"><?= format_price($it['price'] * $it['quantity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="panel-body border-top">
                <div class="totals">
                    <div><span class="muted">Tạm tính</span><span><?= format_price($order['subtotal']) ?></span></div>
                    <?php if ($order['discount']): ?><div><span class="muted">Mã <?= e($order['coupon_code']) ?></span><span class="text-success">-<?= format_price($order['discount']) ?></span></div><?php endif; ?>
                    <div><span class="muted">Phí giao hàng</span><span><?= $order['shipping_fee'] ? format_price($order['shipping_fee']) : 'Miễn phí' ?></span></div>
                    <div class="grand"><span>Tổng cộng</span><span><?= format_price($order['total']) ?></span></div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Thông tin nhận hàng</h2></div>
            <div class="panel-body">
                <dl class="info-list">
                    <dt>Người nhận</dt><dd class="fw-semibold"><?= e($order['full_name']) ?></dd>
                    <dt>Điện thoại</dt><dd><a href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></dd>
                    <dt>Email</dt><dd><?= e($order['email']) ?></dd>
                    <dt>Hình thức</dt><dd><?= e(delivery_label($order['delivery_method'])) ?></dd>
                    <dt>Địa chỉ</dt><dd><?= e($order['address']) ?></dd>
                    <dt>Ghi chú</dt><dd><?= $order['note'] ? e($order['note']) : '<span class="muted">Không có</span>' ?></dd>
                    <dt>Thanh toán</dt><dd><?= e(payment_label($order['payment_method'])) ?> · <strong class="<?= $order['payment_status'] === 'paid' ? 'text-success' : '' ?>"><?= $order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' ?></strong></dd>
                    <dt>Ngày đặt</dt><dd><?= format_date($order['created_at'], 'H:i d/m/Y') ?></dd>
                    <?php if ($order['cancel_reason']): ?><dt>Lý do hủy</dt><dd class="text-danger"><?= e($order['cancel_reason']) ?></dd><?php endif; ?>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-xl-4 no-print">
        <section class="panel">
            <div class="panel-head"><h2>Xử lý đơn</h2></div>
            <div class="panel-body">
                <?php if ($next): ?>
                    <p class="muted small">Trạng thái hiện tại: <strong class="text-body"><?= e(order_statuses()[$order['status']]['label']) ?></strong>. Chọn bước tiếp theo:</p>
                    <div class="d-grid gap-2">
                        <?php foreach ($next as $st): ?>
                            <form method="post" <?= $st === 'cancelled' ? 'data-confirm="Hủy đơn này? Tồn kho, suất Flash Sale và lượt mã giảm giá sẽ được hoàn lại."' : '' ?>>
                                <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="<?= $st ?>">
                                <?php if ($st === 'cancelled'): ?><input class="form-control form-control-sm mb-2" name="note" placeholder="Lý do hủy (không bắt buộc)" aria-label="Lý do hủy"><?php endif; ?>
                                <button class="btn w-100 <?= $st === 'cancelled' ? 'btn-outline-danger' : 'btn-primary' ?>"><?= e($labels[$st]) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                    <form method="post" class="mt-3">
                        <?= csrf_field() ?><input type="hidden" name="action" value="paid">
                        <button class="btn btn-light w-100 btn-sm"><i class="bi bi-cash-coin"></i> <?= $order['payment_status'] === 'paid' ? 'Bỏ đánh dấu đã thanh toán' : 'Đánh dấu đã nhận tiền' ?></button>
                    </form>
                <?php else: ?>
                    <p class="mb-0 muted">Đơn hàng đã <?= $order['status'] === 'completed' ? 'hoàn thành' : 'bị hủy' ?>, không cần xử lý thêm.</p>
                    <?php if ($order['status'] === 'cancelled' && has_role('admin')): ?>
                        <form method="post" class="mt-3" data-confirm="Xóa vĩnh viễn đơn hàng này?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                            <button class="btn btn-outline-danger w-100"><i class="bi bi-trash3"></i> Xóa đơn hàng</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Lịch sử xử lý</h2></div>
            <div class="panel-body">
                <ol class="timeline-admin">
                    <?php foreach ($histories as $h): ?>
                        <li><strong><?= e(order_statuses()[$h['status']]['label'] ?? $h['status']) ?></strong> – <?= e($h['note']) ?><small><?= format_date($h['created_at'], 'H:i d/m/Y') ?><?= $h['full_name'] ? ' · ' . e($h['full_name']) : '' ?></small></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
        <?php if ($customer): ?>
            <section class="panel">
                <div class="panel-head"><h2>Khách hàng</h2></div>
                <div class="panel-body">
                    <div class="cell-user mb-3"><?= render_avatar($customer, 40) ?><div><strong><?= e($customer['full_name']) ?></strong><small><?= e($customer['email']) ?></small></div></div>
                    <dl class="info-list small">
                        <dt>Số đơn đã đặt</dt><dd><?= (int) $customer['order_count'] ?></dd>
                        <dt>Đã chi tiêu</dt><dd><?= format_price($customer['spent']) ?> · <?= e(member_tier((int) $customer['spent'])['current']['name']) ?></dd>
                        <dt>Thành viên từ</dt><dd><?= format_date($customer['created_at']) ?></dd>
                    </dl>
                    <a class="btn btn-sm btn-light mt-3" href="<?= admin_url('orders.php?q=' . urlencode($customer['email'])) ?>">Xem các đơn của khách</a>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
