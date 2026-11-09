<?php
/**
 * ADMIN - THÊM / SỬA CHƯƠNG TRÌNH FLASH SALE + danh sách sản phẩm (% giảm, số suất)
 */
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$sale = $id ? db_one('SELECT * FROM flash_sales WHERE id = ?', [$id]) : null;
if ($id && !$sale) {
    flash('danger', 'Không tìm thấy chương trình.');
    redirect(admin_url('flash-sales.php'));
}
$isEdit = (bool) $sale;
$data = $sale ?: ['name' => '', 'starts_at' => date('Y-m-d 00:00:00'), 'ends_at' => date('Y-m-d 23:59:00', strtotime('+7 days')),
    'daily_start' => '20:00:00', 'daily_end' => '23:59:59', 'status' => 1];
$items = $isEdit ? db_all('SELECT i.*, p.name AS product_name FROM flash_sale_items i JOIN products p ON p.id = i.product_id WHERE i.flash_sale_id = ? ORDER BY i.id', [$id]) : [];
$products = db_all('SELECT p.id, p.name, p.price, p.sale_price, p.stock FROM products p WHERE p.status = 1 ORDER BY p.name');
$errors = [];

if (is_post()) {
    verify_csrf();
    $data['name'] = trim((string) input('name'));
    $data['starts_at'] = str_replace('T', ' ', (string) input('starts_at'));
    $data['ends_at'] = str_replace('T', ' ', (string) input('ends_at'));
    $useDaily = (bool) input('use_daily');
    $data['daily_start'] = $useDaily ? (string) input('daily_start') : null;
    $data['daily_end'] = $useDaily ? (string) input('daily_end') : null;
    $data['status'] = input('status') ? 1 : 0;

    if (mb_strlen($data['name']) < 3) $errors['name'] = 'Vui lòng nhập tên chương trình.';
    $st = strtotime($data['starts_at']);
    $en = strtotime($data['ends_at']);
    if (!$st || !$en || $en <= $st) $errors['ends_at'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
    if ($useDaily && (!preg_match('/^\d{2}:\d{2}/', (string) $data['daily_start']) || !preg_match('/^\d{2}:\d{2}/', (string) $data['daily_end']) || $data['daily_end'] <= $data['daily_start'])) {
        $errors['daily'] = 'Khung giờ hằng ngày không hợp lệ (giờ kết thúc phải sau giờ bắt đầu, trong cùng một ngày).';
    }

    $items = [];
    $seen = [];
    foreach ((array) ($_POST['items'] ?? []) as $row) {
        $pid = (int) ($row['product_id'] ?? 0);
        if (!$pid) continue;
        $it = ['id' => (int) ($row['id'] ?? 0), 'product_id' => $pid, 'discount_percent' => (int) ($row['discount_percent'] ?? 0),
            'quantity' => (int) ($row['quantity'] ?? 0), 'sold' => (int) ($row['sold'] ?? 0)];
        if ($it['discount_percent'] < 1 || $it['discount_percent'] > 90) $errors['items'] = 'Phần trăm giảm phải từ 1 đến 90.';
        if ($it['quantity'] < 1) $errors['items'] = 'Số suất phải lớn hơn 0.';
        if (isset($seen[$pid])) $errors['items'] = 'Một sản phẩm chỉ được thêm một lần trong chương trình.';
        $seen[$pid] = true;
        $items[] = $it;
    }

    if (!$errors) {
        $row = ['name' => $data['name'], 'starts_at' => date('Y-m-d H:i:s', $st), 'ends_at' => date('Y-m-d H:i:s', $en),
            'daily_start' => $useDaily ? substr($data['daily_start'], 0, 5) . ':00' : null,
            'daily_end' => $useDaily ? substr($data['daily_end'], 0, 5) . ':59' : null, 'status' => $data['status']];
        if ($isEdit) {
            db_update('flash_sales', $row, $id);
        } else {
            $id = db_insert('flash_sales', $row);
        }
        $oldIds = array_map('intval', array_column(db_all('SELECT id FROM flash_sale_items WHERE flash_sale_id = ?', [$id]), 'id'));
        $keep = [];
        foreach ($items as $it) {
            $r = ['flash_sale_id' => $id, 'product_id' => $it['product_id'], 'discount_percent' => $it['discount_percent'], 'quantity' => $it['quantity']];
            if ($it['id'] && in_array($it['id'], $oldIds, true)) {
                db_update('flash_sale_items', $r, $it['id']);
                $keep[] = $it['id'];
            } else {
                $keep[] = db_insert('flash_sale_items', $r);
            }
        }
        foreach (array_diff($oldIds, $keep) as $gone) {
            db_query('DELETE FROM flash_sale_items WHERE id = ?', [$gone]);
        }
        flash('success', ($isEdit ? 'Đã cập nhật' : 'Đã tạo') . ' chương trình “' . $data['name'] . '” với ' . count($items) . ' sản phẩm.');
        redirect(admin_url('flash-sales.php'));
    }
}

function item_row_html($i, array $it, array $products): string
{
    $opts = '<option value="">Chọn sản phẩm</option>';
    foreach ($products as $p) {
        $opts .= '<option value="' . $p['id'] . '"' . ((int) ($it['product_id'] ?? 0) === (int) $p['id'] ? ' selected' : '') . '>' . e($p['name']) . ' – ' . e(format_price(base_price($p))) . '</option>';
    }
    return '<div class="repeater-row" data-row style="grid-template-columns:minmax(200px,3fr) 110px 110px 110px 34px">'
        . '<input type="hidden" name="items[' . $i . '][id]" value="' . e($it['id'] ?? '') . '"><input type="hidden" name="items[' . $i . '][sold]" value="' . (int) ($it['sold'] ?? 0) . '">'
        . '<select class="form-select" name="items[' . $i . '][product_id]" aria-label="Sản phẩm">' . $opts . '</select>'
        . '<div class="input-group"><input class="form-control" type="number" min="1" max="90" name="items[' . $i . '][discount_percent]" value="' . e($it['discount_percent'] ?? 10) . '" aria-label="% giảm"><span class="input-group-text">%</span></div>'
        . '<input class="form-control" type="number" min="1" name="items[' . $i . '][quantity]" value="' . e($it['quantity'] ?? 20) . '" aria-label="Số suất">'
        . '<span class="small muted">Đã bán: ' . (int) ($it['sold'] ?? 0) . '</span>'
        . '<button type="button" class="btn btn-icon btn-icon-danger" data-remove-row aria-label="Bỏ sản phẩm"><i class="bi bi-x-lg"></i></button></div>';
}

$pageTitle = $isEdit ? 'Sửa Flash Sale' : 'Tạo Flash Sale';
$activeMenu = 'flash';
$breadcrumb = [['Flash Sale', admin_url('flash-sales.php')]];
require __DIR__ . '/includes/header.php';
$daily = !empty($data['daily_start']);
?>
<?php if ($errors): ?><div class="alert alert-danger">Vui lòng kiểm tra lại thông tin.</div><?php endif; ?>
<form method="post" class="form-grid" novalidate>
    <?= csrf_field() ?>
    <div>
        <section class="panel">
            <div class="panel-head"><h2>Sản phẩm trong chương trình</h2><span class="muted small">% giảm tính trên giá đang bán của từng biến thể</span></div>
            <div class="panel-body">
                <div class="repeater-head" style="grid-template-columns:minmax(200px,3fr) 110px 110px 110px 34px"><span>Sản phẩm</span><span>Giảm</span><span>Số suất</span><span></span><span></span></div>
                <div class="repeater" data-repeater="items">
                    <?php foreach ($items ?: [[]] as $i => $it): ?><?= item_row_html($i, $it, $products) ?><?php endforeach; ?>
                </div>
                <template data-template="items"><?= item_row_html('__i__', [], $products) ?></template>
                <?php if (isset($errors['items'])): ?><div class="invalid-feedback d-block"><?= e($errors['items']) ?></div><?php endif; ?>
                <button type="button" class="btn btn-light btn-sm mt-2" data-add-row="items"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</button>
            </div>
        </section>
    </div>
    <div class="side-sticky">
        <section class="panel">
            <div class="panel-head"><h2>Thông tin chương trình</h2></div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label" for="name">Tên chương trình</label>
                    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($data['name']) ?>" placeholder="vd: Săn deal tối">
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3"><label class="form-label" for="starts_at">Bắt đầu</label><input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="<?= e(date('Y-m-d\TH:i', strtotime($data['starts_at']))) ?>"></div>
                <div class="mb-3">
                    <label class="form-label" for="ends_at">Kết thúc</label><input class="form-control<?= isset($errors['ends_at']) ? ' is-invalid' : '' ?>" type="datetime-local" id="ends_at" name="ends_at" value="<?= e(date('Y-m-d\TH:i', strtotime($data['ends_at']))) ?>">
                    <?php if (isset($errors['ends_at'])): ?><div class="invalid-feedback"><?= e($errors['ends_at']) ?></div><?php endif; ?>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="use_daily" name="use_daily" value="1" <?= $daily ? 'checked' : '' ?>>
                    <label class="form-check-label" for="use_daily">Lặp lại theo khung giờ mỗi ngày</label>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small" for="daily_start">Từ giờ</label><input class="form-control" type="time" id="daily_start" name="daily_start" value="<?= e(substr((string) ($data['daily_start'] ?? '20:00'), 0, 5)) ?>"></div>
                    <div class="col-6"><label class="form-label small" for="daily_end">Đến giờ</label><input class="form-control" type="time" id="daily_end" name="daily_end" value="<?= e(substr((string) ($data['daily_end'] ?? '23:59'), 0, 5)) ?>"></div>
                </div>
                <?php if (isset($errors['daily'])): ?><div class="invalid-feedback d-block mb-2"><?= e($errors['daily']) ?></div><?php endif; ?>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="status">Kích hoạt</label>
                </div>
            </div>
            <div class="panel-body border-top d-grid gap-2">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo chương trình' ?></button>
                <a class="btn btn-link" href="<?= admin_url('flash-sales.php') ?>">Hủy</a>
            </div>
        </section>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
