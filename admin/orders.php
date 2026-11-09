<?php
/**
 * ADMIN - QUẢN LÝ ĐƠN HÀNG: lọc theo trạng thái, tìm kiếm, phân trang
 */
require __DIR__ . '/includes/init.php';

$statuses = order_statuses();
$status = (string) ($_GET['status'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
$payment = (string) ($_GET['payment'] ?? '');

$where = [];
$params = [];
if (isset($statuses[$status])) {
    $where[] = 'o.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(o.code LIKE ? OR o.full_name LIKE ? OR o.phone LIKE ? OR o.email LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if (in_array($payment, ['cod', 'bank'], true)) {
    $where[] = 'o.payment_method = ?';
    $params[] = $payment;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) db_value("SELECT COUNT(*) FROM orders o $whereSql", $params);
$pg = paginate($total, PER_PAGE_ADMIN);
$orders = db_all("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS qty
    FROM orders o $whereSql ORDER BY o.created_at DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params);
$counts = array_column(db_all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status'), 'n', 'status');

$pageTitle = 'Đơn hàng';
$activeMenu = 'orders';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <nav class="status-tabs" aria-label="Lọc theo trạng thái">
        <a class="<?= $status === '' ? 'active' : '' ?>" href="<?= e(query_with(['status' => null, 'page' => null])) ?>">Tất cả <span><?= array_sum($counts) ?></span></a>
        <?php foreach ($statuses as $key => $s): ?>
            <a class="<?= $status === $key ? 'active' : '' ?>" href="<?= e(query_with(['status' => $key, 'page' => null])) ?>"><?= e($s['label']) ?> <span><?= (int) ($counts[$key] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form class="filters" method="get">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input class="form-control grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên khách, số điện thoại, email" aria-label="Tìm đơn hàng">
        <select class="form-select" name="payment" aria-label="Thanh toán">
            <option value="">Mọi hình thức thanh toán</option>
            <option value="cod" <?= $payment === 'cod' ? 'selected' : '' ?>>COD</option>
            <option value="bank" <?= $payment === 'bank' ? 'selected' : '' ?>>Chuyển khoản</option>
        </select>
        <button class="btn btn-primary">Tìm</button>
        <?php if ($q || $payment): ?><a class="btn btn-light" href="<?= admin_url('orders.php' . ($status ? '?status=' . $status : '')) ?>">Bỏ lọc</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th class="text-end">SL</th><th class="text-end">Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th class="actions"></th></tr></thead>
            <tbody>
            <?php if (!$orders): ?><tr><td colspan="8" class="empty-row"><i class="bi bi-receipt"></i>Không có đơn hàng phù hợp.</td></tr><?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a class="fw-semibold" href="<?= admin_url('order-view.php?id=' . $o['id']) ?>">#<?= e($o['code']) ?></a></td>
                    <td><div class="cell-user"><div><strong><?= e($o['full_name']) ?></strong><small><?= e($o['phone']) ?></small></div></div></td>
                    <td class="muted text-nowrap"><?= format_date($o['created_at'], 'd/m/Y H:i') ?></td>
                    <td class="text-end"><?= (int) $o['qty'] ?></td>
                    <td class="text-end fw-semibold"><?= format_price($o['total']) ?><?= $o['coupon_code'] ? '<br><span class="code-chip small">' . e($o['coupon_code']) . '</span>' : '' ?></td>
                    <td class="small"><?= $o['payment_method'] === 'bank' ? 'Chuyển khoản' : 'COD' ?><br><span class="<?= $o['payment_status'] === 'paid' ? 'text-success' : 'muted' ?>"><?= $o['payment_status'] === 'paid' ? 'Đã thu tiền' : 'Chưa thu' ?></span><?= $o['delivery_method'] === 'store' ? '<br><span class="muted">Nhận tại CH</span>' : '' ?></td>
                    <td><?= order_status_badge($o['status']) ?></td>
                    <td class="actions"><a class="btn btn-sm btn-light" href="<?= admin_url('order-view.php?id=' . $o['id']) ?>">Xử lý</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot">
        <span><?= $total ? "Hiển thị {$pg['from']}-{$pg['to']} / $total đơn" : '' ?></span>
        <?= pagination_links($pg) ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
