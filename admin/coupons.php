<?php
/**
 * ADMIN - MÃ GIẢM GIÁ (đủ CRUD trên một trang)
 */
require __DIR__ . '/includes/init.php';

$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? db_one('SELECT * FROM coupons WHERE id = ?', [$editId]) : null;
$data = $editing ?: ['code' => '', 'description' => '', 'type' => 'fixed', 'value' => '', 'max_discount' => '', 'min_order' => 0,
    'usage_limit' => '', 'starts_at' => date('Y-m-d H:i:s'), 'ends_at' => date('Y-m-d 23:59:00', strtotime('+30 days')), 'status' => 1];
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    if ($action === 'delete') {
        $c = db_one('SELECT * FROM coupons WHERE id = ?', [(int) input('id')]);
        if ($c) {
            db_query('DELETE FROM coupons WHERE id = ?', [$c['id']]);
            flash('success', 'Đã xóa mã ' . $c['code'] . '.');
        }
        redirect(admin_url('coupons.php'));
    }
    if ($action === 'save') {
        $num = function ($v) { return str_replace(['.', ',', ' '], '', trim((string) $v)); };
        $data['code'] = strtoupper(preg_replace('/\s+/', '', (string) input('code')));
        $data['description'] = trim((string) input('description'));
        $data['type'] = input('type') === 'percent' ? 'percent' : 'fixed';
        foreach (['value', 'max_discount', 'min_order', 'usage_limit'] as $f) {
            $data[$f] = $num(input($f));
        }
        $data['starts_at'] = str_replace('T', ' ', (string) input('starts_at'));
        $data['ends_at'] = str_replace('T', ' ', (string) input('ends_at'));
        $data['status'] = input('status') ? 1 : 0;

        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $data['code'])) {
            $errors['code'] = 'Mã gồm 3–30 ký tự chữ, số, gạch ngang.';
        } elseif (db_value('SELECT COUNT(*) FROM coupons WHERE code = ? AND id <> ?', [$data['code'], $editId])) {
            $errors['code'] = 'Mã này đã tồn tại.';
        }
        if (!ctype_digit($data['value']) || (int) $data['value'] <= 0) $errors['value'] = 'Giá trị giảm phải là số nguyên dương.';
        elseif ($data['type'] === 'percent' && (int) $data['value'] > 90) $errors['value'] = 'Giảm theo % tối đa 90%.';
        foreach (['max_discount', 'usage_limit'] as $f) {
            if ($data[$f] !== '' && !ctype_digit($data[$f])) $errors[$f] = 'Phải là số nguyên.';
        }
        if ($data['min_order'] !== '' && !ctype_digit($data['min_order'])) $errors['min_order'] = 'Phải là số nguyên.';
        $st = $data['starts_at'] ? strtotime($data['starts_at']) : null;
        $en = $data['ends_at'] ? strtotime($data['ends_at']) : null;
        if ($st && $en && $en <= $st) $errors['ends_at'] = 'Ngày hết hạn phải sau ngày bắt đầu.';

        if (!$errors) {
            $row = [
                'code' => $data['code'], 'description' => $data['description'] ?: null, 'type' => $data['type'], 'value' => (int) $data['value'],
                'max_discount' => $data['type'] === 'percent' && $data['max_discount'] !== '' ? (int) $data['max_discount'] : null,
                'min_order' => (int) $data['min_order'], 'usage_limit' => $data['usage_limit'] !== '' ? (int) $data['usage_limit'] : null,
                'starts_at' => $st ? date('Y-m-d H:i:s', $st) : null, 'ends_at' => $en ? date('Y-m-d H:i:s', $en) : null, 'status' => $data['status'],
            ];
            if ($editing) {
                db_update('coupons', $row, $editId);
                flash('success', 'Đã cập nhật mã ' . $row['code'] . '.');
            } else {
                db_insert('coupons', $row);
                flash('success', 'Đã tạo mã ' . $row['code'] . '.');
            }
            redirect(admin_url('coupons.php'));
        }
    }
}

$coupons = db_all('SELECT * FROM coupons ORDER BY status DESC, (ends_at IS NOT NULL AND ends_at < NOW()), id DESC');
$pageTitle = 'Mã giảm giá';
$activeMenu = 'coupons';
require __DIR__ . '/includes/header.php';
$err = function ($k) use ($errors) { return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : ''; };
?>
<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <section class="panel">
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Mã</th><th>Ưu đãi</th><th>Điều kiện</th><th>Đã dùng</th><th>Hạn dùng</th><th>Tình trạng</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php if (!$coupons): ?><tr><td colspan="7" class="empty-row"><i class="bi bi-ticket-perforated"></i>Chưa có mã giảm giá.</td></tr><?php endif; ?>
                    <?php foreach ($coupons as $c):
                        $expired = $c['ends_at'] && strtotime($c['ends_at']) <= time();
                        $used = $c['usage_limit'] !== null && $c['used_count'] >= $c['usage_limit'];
                        $state = !$c['status'] ? ['ended', 'Đã tắt'] : ($expired ? ['ended', 'Hết hạn'] : ($used ? ['ended', 'Hết lượt'] : ($c['starts_at'] && strtotime($c['starts_at']) > time() ? ['upcoming', 'Chưa bắt đầu'] : ['live', 'Đang áp dụng']))); ?>
                        <tr class="<?= $editId === (int) $c['id'] ? 'table-warning' : '' ?>">
                            <td><span class="code-chip"><?= e($c['code']) ?></span><?php if ($c['description']): ?><br><small class="muted"><?= e(excerpt($c['description'], 60)) ?></small><?php endif; ?></td>
                            <td class="fw-semibold"><?= $c['type'] === 'percent' ? (int) $c['value'] . '%' . ($c['max_discount'] ? '<br><small class="muted fw-normal">tối đa ' . format_price($c['max_discount']) . '</small>' : '') : format_price($c['value']) ?></td>
                            <td class="small">Đơn từ <?= format_price($c['min_order']) ?></td>
                            <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] !== null ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
                            <td class="small"><?= $c['ends_at'] ? format_date($c['ends_at'], 'd/m/Y') : 'Không giới hạn' ?></td>
                            <td><span class="state-<?= $state[0] ?>"><?= $state[1] ?></span></td>
                            <td class="actions">
                                <a class="btn btn-icon" href="<?= admin_url('coupons.php?edit=' . $c['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                                <?= admin_delete_button(admin_url('coupons.php'), (int) $c['id'], 'Xóa mã ' . $c['code'] . '?') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel side-sticky">
            <div class="panel-head"><h2><?= $editing ? 'Sửa mã giảm giá' : 'Tạo mã giảm giá' ?></h2><?php if ($editing): ?><a href="<?= admin_url('coupons.php') ?>">Hủy sửa</a><?php endif; ?></div>
            <form method="post" class="panel-body" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="mb-3"><label class="form-label" for="code">Mã</label><input class="form-control text-uppercase<?= isset($errors['code']) ? ' is-invalid' : '' ?>" id="code" name="code" value="<?= e($data['code']) ?>" placeholder="vd: VOLT50K"><?= $err('code') ?></div>
                <div class="mb-3"><label class="form-label" for="description">Mô tả hiển thị cho khách</label><input class="form-control" id="description" name="description" value="<?= e($data['description']) ?>" placeholder="vd: Giảm 50.000đ cho đơn từ 500.000đ"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label" for="type">Loại</label><select class="form-select" id="type" name="type"><option value="fixed" <?= $data['type'] === 'fixed' ? 'selected' : '' ?>>Số tiền (đ)</option><option value="percent" <?= $data['type'] === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option></select></div>
                    <div class="col-6"><label class="form-label" for="value">Giá trị</label><input class="form-control<?= isset($errors['value']) ? ' is-invalid' : '' ?>" id="value" name="value" value="<?= e($data['value']) ?>" inputmode="numeric"><?= $err('value') ?></div>
                    <div class="col-6"><label class="form-label" for="max_discount">Giảm tối đa (đ)</label><input class="form-control" id="max_discount" name="max_discount" value="<?= e($data['max_discount']) ?>" inputmode="numeric" placeholder="với loại %"><?= $err('max_discount') ?></div>
                    <div class="col-6"><label class="form-label" for="min_order">Đơn tối thiểu (đ)</label><input class="form-control" id="min_order" name="min_order" value="<?= e($data['min_order']) ?>" inputmode="numeric"><?= $err('min_order') ?></div>
                    <div class="col-6"><label class="form-label" for="usage_limit">Số lượt</label><input class="form-control" id="usage_limit" name="usage_limit" value="<?= e($data['usage_limit']) ?>" inputmode="numeric" placeholder="không giới hạn"><?= $err('usage_limit') ?></div>
                    <div class="col-6 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?>><label class="form-check-label" for="status">Kích hoạt</label></div></div>
                    <div class="col-12"><label class="form-label" for="starts_at">Bắt đầu</label><input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="<?= $data['starts_at'] ? e(date('Y-m-d\TH:i', strtotime($data['starts_at']))) : '' ?>"></div>
                    <div class="col-12"><label class="form-label" for="ends_at">Hết hạn</label><input class="form-control<?= isset($errors['ends_at']) ? ' is-invalid' : '' ?>" type="datetime-local" id="ends_at" name="ends_at" value="<?= $data['ends_at'] ? e(date('Y-m-d\TH:i', strtotime($data['ends_at']))) : '' ?>"><?= $err('ends_at') ?></div>
                </div>
                <?php if ($editing): ?><p class="small muted">Đã dùng <?= (int) $editing['used_count'] ?> lượt. Mỗi khách chỉ dùng một mã một lần.</p><?php endif; ?>
                <button class="btn btn-primary w-100"><?= $editing ? 'Lưu thay đổi' : 'Tạo mã' ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
