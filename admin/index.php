<?php
/**
 * ADMIN - BẢNG ĐIỀU KHIỂN: doanh thu, đơn hàng, doanh thu theo danh mục, Flash Sale, sản phẩm bán chạy / sắp hết
 */
require __DIR__ . '/includes/init.php';

$monthStart = date('Y-m-01');
$prevMonthStart = date('Y-m-01', strtotime('-1 month', strtotime($monthStart)));

$revenueTotal = (int) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed'");
$since30 = date('Y-m-d H:i:s', strtotime('-30 days'));
$since60 = date('Y-m-d H:i:s', strtotime('-60 days'));
$revenueMonth = (int) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed' AND created_at >= ?", [$since30]);
$revenuePrev = (int) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed' AND created_at >= ? AND created_at < ?", [$since60, $since30]);
$ordersMonth = (int) db_value('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [$since30]);
$ordersPending = (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$productCount = (int) db_value('SELECT COUNT(*) FROM products');
$lowStockCount = (int) db_value('SELECT COUNT(*) FROM products WHERE status = 1 AND stock <= 5');
$customerCount = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$customerNew = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'customer' AND created_at >= ?", [$since30]);

// Doanh thu 12 tháng gần nhất (chỉ tính đơn đã hoàn thành)
$from = date('Y-m-01', strtotime('-11 months', strtotime($monthStart)));
$rows = db_all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(total) AS revenue, COUNT(*) AS orders
    FROM orders WHERE status = 'completed' AND created_at >= ? GROUP BY ym", [$from]);
$byMonth = array_column($rows, null, 'ym');
$chart = [];
for ($i = 0; $i < 12; $i++) {
    $ym = date('Y-m', strtotime("+$i months", strtotime($from)));
    $chart[] = [
        'label'   => 'T' . (int) substr($ym, 5) . '/' . substr($ym, 2, 2),
        'revenue' => (int) ($byMonth[$ym]['revenue'] ?? 0),
        'orders'  => (int) ($byMonth[$ym]['orders'] ?? 0),
    ];
}

$statusCounts = array_column(db_all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status'), 'n', 'status');
$statusTotal = max(1, array_sum($statusCounts));
$recentOrders = db_all('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6');
$topProducts = db_all(product_select_sql() . ' ORDER BY p.sold DESC LIMIT 5');
$lowStock = db_all(product_select_sql() . ' WHERE p.status = 1 AND p.stock <= 5 ORDER BY p.stock ASC LIMIT 5');
$byCategory = db_all("SELECT c.name, c.icon, SUM(oi.price * oi.quantity) AS revenue, SUM(oi.quantity) AS qty
    FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id JOIN categories c ON c.id = p.category_id
    WHERE o.status = 'completed' GROUP BY c.id, c.name, c.icon ORDER BY revenue DESC");
$catMax = max(1, (int) ($byCategory[0]['revenue'] ?? 1));
$flashSessions = flash_today_sessions();
foreach ($flashSessions as &$fs) {
    $agg = db_one('SELECT COUNT(*) AS n, COALESCE(SUM(sold), 0) AS sold, COALESCE(SUM(quantity), 0) AS qty FROM flash_sale_items WHERE flash_sale_id = ?', [$fs['id']]);
    $fs += $agg;
}
unset($fs);

$growth = $revenuePrev ? round(($revenueMonth - $revenuePrev) * 100 / $revenuePrev) : null;

$pageTitle = 'Bảng điều khiển';
$activeMenu = 'dashboard';
$useChart = true;
$pageActions = '<a class="btn btn-primary" href="' . admin_url('product-form.php') . '"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</a>';
require __DIR__ . '/includes/header.php';
?>

<p class="muted mt-n3 mb-4">Xin chào <?= e($adminUser['full_name']) ?>, hôm nay là <?= date('d/m/Y') ?>.</p>

<div class="stats">
    <div class="stat">
        <span class="stat-icon gold"><i class="bi bi-cash-stack"></i></span>
        <div>
            <p class="stat-label">Doanh thu 30 ngày qua</p>
            <p class="stat-value"><?= format_price($revenueMonth) ?></p>
            <p class="stat-note">
                <?php if ($growth !== null): ?>
                    <span class="<?= $growth >= 0 ? 'text-success' : 'text-danger' ?>"><i class="bi bi-arrow-<?= $growth >= 0 ? 'up' : 'down' ?>-right"></i> <?= abs($growth) ?>%</span> so với 30 ngày trước
                <?php else: ?>Tổng: <?= format_price($revenueTotal) ?><?php endif; ?>
            </p>
        </div>
    </div>
    <div class="stat">
        <span class="stat-icon"><i class="bi bi-receipt"></i></span>
        <div>
            <p class="stat-label">Đơn hàng 30 ngày qua</p>
            <p class="stat-value"><?= $ordersMonth ?></p>
            <p class="stat-note"><a href="<?= admin_url('orders.php?status=pending') ?>"><?= $ordersPending ?> đơn chờ xác nhận</a></p>
        </div>
    </div>
    <div class="stat">
        <span class="stat-icon"><i class="bi bi-phone"></i></span>
        <div>
            <p class="stat-label">Sản phẩm</p>
            <p class="stat-value"><?= $productCount ?></p>
            <p class="stat-note"><?php if ($lowStockCount): ?><a class="text-danger" href="<?= admin_url('products.php?stock=low') ?>"><?= $lowStockCount ?> sản phẩm sắp hết hàng</a><?php else: ?>Kho hàng ổn định<?php endif; ?></p>
        </div>
    </div>
    <div class="stat">
        <span class="stat-icon"><i class="bi bi-people"></i></span>
        <div>
            <p class="stat-label">Khách hàng</p>
            <p class="stat-value"><?= $customerCount ?></p>
            <p class="stat-note">+<?= $customerNew ?> khách mới trong 30 ngày</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <section class="panel h-100">
            <div class="panel-head">
                <h2>Doanh thu 12 tháng gần nhất</h2>
                <button class="btn btn-sm btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#revenueTable" aria-expanded="false">Xem dạng bảng</button>
            </div>
            <div class="panel-body">
                <div class="chart-box"><canvas id="revenueChart" role="img" aria-label="Biểu đồ cột doanh thu theo tháng"></canvas></div>
                <div class="collapse mt-3" id="revenueTable">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Tháng</th><th class="text-end">Số đơn hoàn thành</th><th class="text-end">Doanh thu</th></tr></thead>
                        <tbody>
                        <?php foreach ($chart as $c): ?>
                            <tr><td><?= e($c['label']) ?></td><td class="text-end"><?= $c['orders'] ?></td><td class="text-end"><?= format_price($c['revenue']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel h-100">
            <div class="panel-head"><h2>Đơn hàng theo trạng thái</h2></div>
            <div class="panel-body">
                <?php foreach (order_statuses() as $key => $s): $n = (int) ($statusCounts[$key] ?? 0); ?>
                    <div class="bar-row">
                        <a class="text-decoration-none text-body" href="<?= admin_url('orders.php?status=' . $key) ?>"><?= e($s['label']) ?></a>
                        <div class="bar-track"><span class="bar-<?= $key ?>" style="width:<?= round($n * 100 / $statusTotal) ?>%"></span></div>
                        <strong class="text-end"><?= $n ?></strong>
                    </div>
                <?php endforeach; ?>
                <hr>
                <dl class="info-list">
                    <dt>Tổng doanh thu</dt><dd class="fw-semibold"><?= format_price($revenueTotal) ?></dd>
                    <dt>Tổng số đơn</dt><dd class="fw-semibold"><?= array_sum($statusCounts) ?></dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-xl-6">
        <section class="panel h-100">
            <div class="panel-head"><h2>Doanh thu theo danh mục</h2><span class="muted small">Đơn đã hoàn thành</span></div>
            <div class="panel-body">
                <?php foreach ($byCategory as $bc): ?>
                    <div class="bar-row" style="grid-template-columns:150px 1fr 120px">
                        <span><i class="bi bi-<?= e($bc['icon']) ?> me-2 text-primary"></i><?= e($bc['name']) ?></span>
                        <div class="bar-track"><span style="width:<?= round($bc['revenue'] * 100 / $catMax) ?>%;background:#1844f5"></span></div>
                        <strong class="text-end small"><?= short_price((int) $bc['revenue']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php if (!$byCategory): ?><p class="muted mb-0">Chưa có dữ liệu.</p><?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="panel h-100">
            <div class="panel-head"><h2><i class="bi bi-lightning-charge-fill text-warning"></i> Flash Sale hôm nay</h2><a href="<?= admin_url('flash-sales.php') ?>">Quản lý</a></div>
            <div class="table-responsive">
                <table class="table table-admin">
                    <thead><tr><th>Khung giờ</th><th>Chương trình</th><th>Đã bán / suất</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php foreach ($flashSessions as $fs): ?>
                        <tr>
                            <td class="fw-semibold"><?= date('H:i', $fs['start_ts']) ?> – <?= date('H:i', $fs['end_ts'] - 1) ?></td>
                            <td><a href="<?= admin_url('flash-sale-form.php?id=' . $fs['id']) ?>"><?= e($fs['name']) ?></a><br><small class="muted"><?= (int) $fs['n'] ?> sản phẩm</small></td>
                            <td><div class="meter"><span style="width:<?= $fs['qty'] ? round($fs['sold'] * 100 / $fs['qty']) : 0 ?>%"></span></div><small class="muted"><?= (int) $fs['sold'] ?>/<?= (int) $fs['qty'] ?></small></td>
                            <td><span class="state-<?= e($fs['state']) ?>"><?= $fs['state'] === 'live' ? 'Đang diễn ra' : ($fs['state'] === 'upcoming' ? 'Sắp diễn ra' : 'Đã kết thúc') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$flashSessions): ?><tr><td colspan="4" class="empty-row"><i class="bi bi-lightning"></i>Hôm nay không có Flash Sale.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-xl-8">
        <section class="panel h-100">
            <div class="panel-head"><h2>Đơn hàng mới nhất</h2><a href="<?= admin_url('orders.php') ?>">Tất cả đơn hàng</a></div>
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th class="text-end">Tổng tiền</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><a class="fw-semibold" href="<?= admin_url('order-view.php?id=' . $o['id']) ?>">#<?= e($o['code']) ?></a></td>
                            <td><?= e($o['full_name']) ?></td>
                            <td class="muted"><?= format_date($o['created_at'], 'd/m H:i') ?></td>
                            <td class="text-end fw-semibold"><?= format_price($o['total']) ?></td>
                            <td><?= order_status_badge($o['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel">
            <div class="panel-head"><h2>Bán chạy nhất</h2><a href="<?= admin_url('products.php?sort=sold') ?>">Xem thêm</a></div>
            <ol class="mini-list">
                <?php foreach ($topProducts as $i => $p): ?>
                    <li>
                        <span class="rank<?= $i === 0 ? ' top' : '' ?>"><?= $i + 1 ?></span>
                        <img src="<?= e(upload_url($p['image'])) ?>" alt="">
                        <div class="grow"><a href="<?= admin_url('product-form.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a><small><?= e($p['brand_name'] . ' · ' . $p['category_name']) ?></small></div>
                        <strong><?= (int) $p['sold'] ?></strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
        <?php if ($lowStock): ?>
        <section class="panel">
            <div class="panel-head"><h2>Sắp hết hàng</h2><a href="<?= admin_url('products.php?stock=low') ?>">Nhập thêm</a></div>
            <ul class="mini-list">
                <?php foreach ($lowStock as $p): ?>
                    <li>
                        <img src="<?= e(upload_url($p['image'])) ?>" alt="">
                        <div class="grow"><a href="<?= admin_url('product-form.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a><small><?= e($p['category_name']) ?></small></div>
                        <span class="stock-low">còn <?= (int) $p['stock'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </div>
</div>

<?php
$extraScripts = '<script>
(function () {
    var data = ' . json_encode($chart) . ';
    var fmt = new Intl.NumberFormat("vi-VN");
    new Chart(document.getElementById("revenueChart"), {
        type: "bar",
        data: {
            labels: data.map(function (d) { return d.label; }),
            datasets: [{
                label: "Doanh thu",
                data: data.map(function (d) { return d.revenue; }),
                backgroundColor: "#1844f5",
                hoverBackgroundColor: "#0f2db0",
                borderRadius: { topLeft: 4, topRight: 4 },
                borderSkipped: "start",
                maxBarThickness: 30
            }]
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: "index", intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: "#0a1a4f", padding: 10, displayColors: false,
                    callbacks: {
                        label: function (ctx) { return "Doanh thu: " + fmt.format(ctx.raw) + "đ"; },
                        afterLabel: function (ctx) { return "Số đơn: " + data[ctx.dataIndex].orders; }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: "#5b6478" }, border: { color: "#e3e7ef" } },
                y: {
                    beginAtZero: true, border: { display: false },
                    grid: { color: "#eef1f6" },
                    ticks: { color: "#5b6478", callback: function (v) { return v >= 1e6 ? (v / 1e6).toLocaleString("vi-VN") + " tr" : fmt.format(v); } }
                }
            }
        }
    });
})();
</script>';
require __DIR__ . '/includes/footer.php';
