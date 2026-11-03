<?php
/**
 * ADMIN - FLASH SALE: danh sách chương trình (Read + Delete + bật/tắt). Thêm/Sửa ở flash-sale-form.php
 */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    verify_csrf();
    $id = (int) input('id');
    $sale = db_one('SELECT * FROM flash_sales WHERE id = ?', [$id]);
    if ($sale && input('action') === 'delete') {
        db_query('DELETE FROM flash_sales WHERE id = ?', [$id]);
        flash('success', 'Đã xóa chương trình “' . $sale['name'] . '”.');
    } elseif ($sale && input('action') === 'toggle_status') {
        db_update('flash_sales', ['status' => $sale['status'] ? 0 : 1], $id);
        flash('success', ($sale['status'] ? 'Đã tạm dừng' : 'Đã bật') . ' “' . $sale['name'] . '”.');
    }
    redirect(admin_url('flash-sales.php'));
}

$sales = db_all('SELECT f.*, (SELECT COUNT(*) FROM flash_sale_items i WHERE i.flash_sale_id = f.id) AS items,
    (SELECT COALESCE(SUM(sold), 0) FROM flash_sale_items i WHERE i.flash_sale_id = f.id) AS sold,
    (SELECT COALESCE(SUM(quantity), 0) FROM flash_sale_items i WHERE i.flash_sale_id = f.id) AS qty
    FROM flash_sales f ORDER BY f.ends_at < NOW(), f.daily_start, f.id DESC');
$activeIds = array_column(flash_active_sales(), 'id');

$pageTitle = 'Flash Sale';
$activeMenu = 'flash';
$pageActions = '<a class="btn btn-primary" href="' . admin_url('flash-sale-form.php') . '"><i class="bi bi-plus-lg"></i> Tạo chương trình</a>';
require __DIR__ . '/includes/header.php';
?>
<p class="muted mt-n3">Mỗi chương trình có thời gian hiệu lực và có thể lặp lại theo khung giờ mỗi ngày. Giá Flash Sale = giá đang bán × (100% − % giảm), áp dụng tới khi hết số suất.</p>
<section class="panel">
    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead><tr><th>Chương trình</th><th>Khung giờ hằng ngày</th><th>Hiệu lực</th><th class="text-end">Sản phẩm</th><th>Đã bán / suất</th><th>Tình trạng</th><th>Bật</th><th class="actions">Thao tác</th></tr></thead>
            <tbody>
            <?php if (!$sales): ?><tr><td colspan="8" class="empty-row"><i class="bi bi-lightning"></i>Chưa có chương trình Flash Sale.</td></tr><?php endif; ?>
            <?php foreach ($sales as $s):
                $ended = strtotime($s['ends_at']) <= time();
                $live = in_array($s['id'], $activeIds);
                $state = $ended ? ['ended', 'Đã kết thúc'] : ($live ? ['live', 'Đang diễn ra'] : ['upcoming', $s['status'] ? 'Chờ khung giờ' : 'Tạm dừng']); ?>
                <tr>
                    <td><a class="fw-semibold" href="<?= admin_url('flash-sale-form.php?id=' . $s['id']) ?>"><?= e($s['name']) ?></a></td>
                    <td><?= $s['daily_start'] ? substr($s['daily_start'], 0, 5) . ' – ' . substr($s['daily_end'], 0, 5) : '<span class="muted">Cả ngày</span>' ?></td>
                    <td class="small"><?= format_date($s['starts_at'], 'd/m/Y H:i') ?><br><span class="muted">đến <?= format_date($s['ends_at'], 'd/m/Y H:i') ?></span></td>
                    <td class="text-end"><?= (int) $s['items'] ?></td>
                    <td><div class="meter"><span style="width:<?= $s['qty'] ? round($s['sold'] * 100 / $s['qty']) : 0 ?>%"></span></div><small class="muted"><?= (int) $s['sold'] ?>/<?= (int) $s['qty'] ?></small></td>
                    <td><span class="state-<?= $state[0] ?>"><?= $state[1] ?></span></td>
                    <td>
                        <form method="post" class="js-toggle form-check form-switch m-0">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Bật/tắt" <?= $s['status'] ? 'checked' : '' ?>>
                        </form>
                    </td>
                    <td class="actions">
                        <a class="btn btn-icon" href="<?= admin_url('flash-sale-form.php?id=' . $s['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                        <?= admin_delete_button(admin_url('flash-sales.php'), (int) $s['id'], 'Xóa chương trình “' . $s['name'] . '”?') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
