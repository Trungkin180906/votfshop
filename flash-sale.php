<?php
/**
 * FLASH SALE: các khung giờ trong ngày, đếm ngược, danh sách sản phẩm của từng khung giờ
 */
require __DIR__ . '/includes/init.php';

$sessions = flash_today_sessions();
$selectedId = (int) ($_GET['session'] ?? 0);
$selected = null;
foreach ($sessions as $s) {
    if ($selectedId && (int) $s['id'] === $selectedId) $selected = $s;
}
if (!$selected) {
    foreach ($sessions as $s) {
        if ($s['state'] === 'live') { $selected = $s; break; }
    }
}
if (!$selected) {
    foreach ($sessions as $s) {
        if ($s['state'] === 'upcoming') { $selected = $s; break; }
    }
}
$selected = $selected ?: ($sessions[0] ?? null);
$products = $selected ? flash_sale_products((int) $selected['id']) : [];

$pageTitle = 'Flash Sale hôm nay';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb(['Flash Sale']) ?>
    <section class="flash-page-head">
        <h1><svg viewBox="0 0 100 160" aria-hidden="true"><polygon points="62,0 8,92 46,92 30,160 94,58 54,58 74,0"/></svg>Flash Sale</h1>
        <p>Giá sốc theo khung giờ, số suất có hạn. Hàng chính hãng, bảo hành đầy đủ.</p>
    </section>

    <?php if (!$sessions): ?>
        <div class="mt-3"><?= render_empty('lightning', 'Hôm nay chưa có Flash Sale', 'Quay lại sau để săn deal giá sốc nhé!', '<a class="btn btn-volt" href="' . url() . '">Về trang chủ</a>') ?></div>
    <?php else: ?>
        <nav class="session-tabs" aria-label="Khung giờ">
            <?php foreach ($sessions as $s): ?>
                <a class="is-<?= e($s['state']) ?><?= $selected && $s['id'] === $selected['id'] ? ' is-active' : '' ?>" href="<?= url('flash-sale.php?session=' . $s['id']) ?>">
                    <b><?= date('H:i', $s['start_ts']) ?> – <?= date('H:i', $s['end_ts'] - 1) ?></b>
                    <span><?= e($s['name']) ?> · <?= $s['state'] === 'live' ? 'Đang diễn ra' : ($s['state'] === 'upcoming' ? 'Sắp diễn ra' : 'Đã kết thúc') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="session-bar">
            <strong><?= e($selected['name']) ?> · <?= count($products) ?> sản phẩm</strong>
            <?php if ($selected['state'] === 'live'): ?>
                <span class="d-flex align-items-center gap-2">Kết thúc sau <?= render_countdown((int) $selected['end_ts']) ?></span>
            <?php elseif ($selected['state'] === 'upcoming'): ?>
                <span class="d-flex align-items-center gap-2">Bắt đầu sau <?= render_countdown((int) $selected['start_ts']) ?></span>
            <?php else: ?>
                <span class="text-secondary">Khung giờ đã kết thúc</span>
            <?php endif; ?>
        </div>

        <?php if ($selected['state'] !== 'live'): ?>
            <p class="small text-secondary">Giá Flash Sale chỉ áp dụng trong khung giờ đang diễn ra. Dưới đây là giá dự kiến khi mở bán.</p>
        <?php endif; ?>
        <div class="grid-products">
            <?php foreach ($products as $p): ?>
                <?php if ($selected['state'] === 'live'): ?>
                    <?= render_product_card($p, ['compact' => true]) ?>
                <?php else: $base = base_price($p); $fp = flash_price($base, (int) $p['discount_percent']); ?>
                    <article class="pcard">
                        <a class="pcard-link" href="<?= e(product_url($p)) ?>">
                            <div class="pcard-media"><img src="<?= e(upload_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="300" height="300"><span class="tag-off">-<?= (int) $p['discount_percent'] ?>%</span></div>
                            <h3 class="pcard-name"><?= e($p['name']) ?></h3>
                            <div class="pcard-price"><strong><?= format_price($fp) ?></strong><s><?= format_price($p['price']) ?></s></div>
                            <div class="pcard-meter"><span class="meter-fill" style="width:8%"></span><span class="meter-text"><?= $selected['state'] === 'upcoming' ? 'Mở bán lúc ' . date('H:i', $selected['start_ts']) : 'Đã kết thúc' ?></span></div>
                        </a>
                    </article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
