<?php
/**
 * ADMIN - QUẢN LÝ THƯƠNG HIỆU (đủ CRUD trên một trang, có upload logo)
 */
require __DIR__ . '/includes/init.php';

$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? db_one('SELECT * FROM brands WHERE id = ?', [$editId]) : null;
$data = $editing ?: ['name' => '', 'color' => '#1844f5', 'logo' => null, 'description' => '', 'sort_order' => 0, 'status' => 1];
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'delete') {
        $id = (int) input('id');
        $count = (int) db_value('SELECT COUNT(*) FROM products WHERE brand_id = ?', [$id]);
        if ($count > 0) {
            flash('danger', "Không thể xóa: thương hiệu đang có $count sản phẩm.");
        } else {
            $logo = db_value('SELECT logo FROM brands WHERE id = ?', [$id]);
            db_query('DELETE FROM brands WHERE id = ?', [$id]);
            delete_upload($logo ?: null);
            flash('success', 'Đã xóa thương hiệu.');
        }
        redirect(admin_url('brands.php'));
    }

    if ($action === 'save') {
        $data['name'] = trim((string) input('name'));
        $data['description'] = trim((string) input('description'));
        $data['color'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) input('color')) ? input('color') : '#1844f5';
        $data['sort_order'] = (int) input('sort_order');
        $data['status'] = input('status') ? 1 : 0;
        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = 'Vui lòng nhập tên thương hiệu.';
        } elseif (db_value('SELECT COUNT(*) FROM brands WHERE name = ? AND id <> ?', [$data['name'], $editId])) {
            $errors['name'] = 'Tên thương hiệu đã tồn tại.';
        }
        $logoFiles = normalize_files($_FILES['logo'] ?? null);
        $newLogo = null;
        if (!$errors && $logoFiles) {
            [$newLogo, $err] = upload_image($logoFiles[0], 'brands');
            if ($err) $errors['logo'] = $err;
        }
        if (!$errors) {
            $row = [
                'name' => $data['name'],
                'slug' => unique_slug('brands', $data['name'], $editing ? $editId : null),
                'color' => $data['color'],
                'description' => $data['description'] ?: null,
                'sort_order' => $data['sort_order'],
                'status' => $data['status'],
            ];
            if ($newLogo) {
                $row['logo'] = $newLogo;
                if ($editing) delete_upload($editing['logo']);
            } elseif ($editing && input('remove_logo')) {
                $row['logo'] = null;
                delete_upload($editing['logo']);
            }
            if ($editing) {
                db_update('brands', $row, $editId);
                flash('success', 'Đã cập nhật thương hiệu “' . $row['name'] . '”.');
            } else {
                db_insert('brands', $row);
                flash('success', 'Đã thêm thương hiệu “' . $row['name'] . '”.');
            }
            redirect(admin_url('brands.php'));
        }
    }
}

$categories = db_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = c.id) AS product_count,
    (SELECT COALESCE(SUM(p.sold), 0) FROM products p WHERE p.brand_id = c.id) AS sold
    FROM brands c ORDER BY c.sort_order, c.name');

$pageTitle = 'Thương hiệu';
$activeMenu = 'brands';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <section class="panel">
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Thứ tự</th><th>Thương hiệu</th><th class="text-end">Sản phẩm</th><th class="text-end">Đã bán</th><th>Trạng thái</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php if (!$categories): ?><tr><td colspan="6" class="empty-row"><i class="bi bi-award"></i>Chưa có thương hiệu nào.</td></tr><?php endif; ?>
                    <?php foreach ($categories as $c): ?>
                        <tr class="<?= $editId === (int) $c['id'] ? 'table-warning' : '' ?>">
                            <td class="muted"><?= (int) $c['sort_order'] ?></td>
                            <td>
                                <?php if ($c['logo']): ?><img src="<?= e(upload_url($c['logo'])) ?>" alt="" style="height:22px" class="me-2"><?php else: ?><span class="brand-dot" style="background:<?= e($c['color']) ?>"></span><?php endif; ?><strong><?= e($c['name']) ?></strong>
                                <?php if ($c['description']): ?><br><small class="muted"><?= e(excerpt($c['description'], 80)) ?></small><?php endif; ?>
                            </td>
                            <td class="text-end"><a href="<?= admin_url('products.php?brand=' . $c['id']) ?>"><?= (int) $c['product_count'] ?></a></td>
                            <td class="text-end"><?= (int) $c['sold'] ?></td>
                            <td><?= admin_status_pill((bool) $c['status']) ?></td>
                            <td class="actions">
                                <a class="btn btn-icon" href="<?= admin_url('brands.php?edit=' . $c['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                                <?= admin_delete_button(admin_url('brands.php'), (int) $c['id'], 'Xóa thương hiệu “' . $c['name'] . '”?') ?>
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
            <div class="panel-head"><h2><?= $editing ? 'Sửa thương hiệu' : 'Thêm thương hiệu' ?></h2><?php if ($editing): ?><a href="<?= admin_url('brands.php') ?>">Hủy sửa</a><?php endif; ?></div>
            <form method="post" class="panel-body" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="mb-3">
                    <label class="form-label" for="name">Tên thương hiệu</label>
                    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($data['name']) ?>" required>
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="color">Màu nhận diện</label>
                    <input class="form-control form-control-color" type="color" id="color" name="color" value="<?= e($data['color']) ?>">
                    <div class="form-text">Dùng cho viền thẻ thương hiệu ở trang chủ khi chưa có logo.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="logo">Logo <span class="muted fw-normal">(không bắt buộc)</span></label>
                    <?php if (!empty($data['logo'])): ?><div class="mb-2 d-flex align-items-center gap-2"><img src="<?= e(upload_url($data['logo'])) ?>" alt="" style="height:32px"><label class="small text-danger"><input type="checkbox" name="remove_logo" value="1"> Xóa logo</label></div><?php endif; ?>
                    <input class="form-control<?= isset($errors['logo']) ? ' is-invalid' : '' ?>" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
                    <?php if (isset($errors['logo'])): ?><div class="invalid-feedback"><?= e($errors['logo']) ?></div><?php endif; ?>
                    <div class="form-text">Chỉ dùng logo bạn có quyền sử dụng. Để trống thì hiện tên thương hiệu.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">Mô tả</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?= e($data['description']) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sort_order">Thứ tự hiển thị</label>
                    <input class="form-control" type="number" id="sort_order" name="sort_order" value="<?= (int) $data['sort_order'] ?>">
                    <div class="form-text">Số nhỏ hiển thị trước.</div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="status">Hiển thị trên website</label>
                </div>
                <button class="btn btn-primary w-100"><?= $editing ? 'Lưu thay đổi' : 'Thêm thương hiệu' ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
