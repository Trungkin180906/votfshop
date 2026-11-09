<?php
/**
 * ĐƠN HÀNG CỦA TÔI (đã đăng nhập) + TRA CỨU ĐƠN HÀNG bằng mã đơn và số điện thoại (khách chưa đăng nhập)
 */
require __DIR__ . '/includes/init.php';

$user = current_user();
$lookupError = '';
if (is_post() && input('action') === 'lookup') {
    verify_csrf();
    $code = strtoupper(trim((string) input('code')));
    $phone = preg_replace('/\D/', '', (string) input('phone'));
    $found = $code !== '' ? db_one('SELECT code, phone FROM orders WHERE code = ?', [$code]) : null;
    if ($found && $phone !== '' && preg_replace('/\D/', '', $found['phone']) === $phone) {
        $_SESSION['tracked'][$found['code']] = true;
        redirect('order.php?code=' . $found['code']);
    }
    $lookupError = 'Không tìm thấy đơn hàng khớp mã và số điện thoại.';
}

if (!$user) {
    $pageTitle = 'Tra cứu đơn hàng';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container">
        <?= render_breadcrumb(['Tra cứu đơn hàng']) ?>
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <section class="panel panel-pad mt-2">
                    <h1 class="page-title mt-0">Tra cứu đơn hàng</h1>
                    <p class="text-secondary">Nhập mã đơn (ví dụ VS123456) và số điện thoại đặt hàng.</p>
                    <?php if ($lookupError): ?><div class="alert alert-danger py-2"><?= e($lookupError) ?></div><?php endif; ?>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="lookup">
                        <div class="mb-3"><label class="form-label" for="code">Mã đơn hàng</label><input class="form-control text-uppercase" id="code" name="code" value="<?= e($_POST['code'] ?? '') ?>" required></div>
                        <div class="mb-3"><label class="form-label" for="phone">Số điện thoại</label><input class="form-control" id="phone" name="phone" inputmode="tel" value="<?= e($_POST['phone'] ?? '') ?>" required></div>
                        <button class="btn btn-volt w-100" type="submit">Tra cứu</button>
                    </form>
                    <p class="text-center mt-3 mb-0 small">Có tài khoản? <a href="<?= url('login.php?redirect=' . urlencode(url('orders.php'))) ?>">Đăng nhập</a> để xem tất cả đơn hàng.</p>
                </section>
            </div>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$statuses = order_statuses();
$status = (string) ($_GET['status'] ?? '');
if ($status !== '' && !isset($statuses[$status])) {
    $status = '';
}
$counts = array_column(db_all('SELECT status, COUNT(*) AS n FROM orders WHERE user_id = ? GROUP BY status', [$user['id']]), 'n', 'status');
$where = 'user_id = ?' . ($status ? ' AND status = ?' : '');
$params = $status ? [$user['id'], $status] : [$user['id']];
$pg = paginate((int) db_value("SELECT COUNT(*) FROM orders WHERE $where", $params), 8);
$orders = db_all("SELECT * FROM orders WHERE $where ORDER BY created_at DESC LIMIT 8 OFFSET {$pg['offset']}", $params);
$thumbs = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (db_all("SELECT order_id, image, product_name, quantity FROM order_items WHERE order_id IN ($in)", $ids) as $it) {
        $thumbs[$it['order_id']][] = $it;
    }
}

$pageTitle = 'Đơn hàng của tôi';
$accountActive = 'orders';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([['Tài khoản', url('account.php')], 'Đơn hàng']) ?>
    <div class="account-layout">
        <?php require __DIR__ . '/includes/account-nav.php'; ?>
        <section class="panel">
            <h1 class="page-title px-3 pt-3 mb-0 fs-4">Đơn hàng của tôi</h1>
            <nav class="status-tabs" aria-label="Lọc theo trạng thái">
                <a class="<?= $status === '' ? 'is-active' : '' ?>" href="<?= url('orders.php') ?>">Tất cả<span>(<?= array_sum($counts) ?>)</span></a>
                <?php foreach ($statuses as $key => $st): ?>
                    <a class="<?= $status === $key ? 'is-active' : '' ?>" href="<?= url('orders.php?status=' . $key) ?>"><?= e($st['label']) ?><span>(<?= (int) ($counts[$key] ?? 0) ?>)</span></a>
                <?php endforeach; ?>
            </nav>
            <?php if (!$orders): ?>
                <div class="p-3"><?= render_empty('receipt', 'Chưa có đơn hàng nào', 'Các đơn hàng bạn đặt sẽ xuất hiện ở đây.', '<a class="btn btn-volt" href="' . url() . '">Mua sắm ngay</a>') ?></div>
            <?php endif; ?>
            <?php foreach ($orders as $o): $list = $thumbs[$o['id']] ?? []; ?>
                <article class="order-card">
                    <div class="order-card-head">
                        <div><strong><?= e($o['code']) ?></strong> <span class="small text-secondary ms-2"><?= format_date($o['created_at'], 'H:i d/m/Y') ?></span></div>
                        <?= order_status_badge($o['status']) ?>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="order-thumbs">
                            <?php foreach (array_slice($list, 0, 4) as $t): ?><img src="<?= e(upload_url($t['image'])) ?>" alt="<?= e($t['product_name']) ?>" title="<?= e($t['product_name']) ?>"><?php endforeach; ?>
                            <span class="small text-secondary ms-1"><?= e(excerpt($list[0]['product_name'] ?? '', 40)) ?><?= count($list) > 1 ? ' và ' . (count($list) - 1) . ' sản phẩm khác' : '' ?></span>
                        </div>
                        <div class="text-end"><span class="small text-secondary">Tổng tiền</span> <strong class="text-spark fw-display fs-5"><?= format_price($o['total']) ?></strong></div>
                    </div>
                    <div class="text-end"><a class="btn btn-sm btn-outline-volt" href="<?= url('order.php?code=' . $o['code']) ?>">Xem chi tiết</a></div>
                </article>
            <?php endforeach; ?>
            <div class="pb-3"><?= pagination_links($pg) ?></div>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
