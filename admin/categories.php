<?php
/**
 * ADMIN - QUẢN LÝ DANH MỤC (đủ CRUD trên một trang: danh sách bên trái, form thêm/sửa bên phải)
 */
require __DIR__ . '/includes/init.php';

$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? db_one('SELECT * FROM categories WHERE id = ?', [$editId]) : null;
$data = $editing ?: ['name' => '', 'icon' => 'grid', 'description' => '', 'sort_order' => 0, 'status' => 1];
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'delete') {
        $id = (int) input('id');
        $count = (int) db_value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
        if ($count > 0) {
            flash('danger', "Không thể xóa: danh mục đang có $count sản phẩm. Hãy chuyển sản phẩm sang danh mục khác trước.");
        } else {
            db_query('DELETE FROM categories WHERE id = ?', [$id]);
            flash('success', 'Đã xóa danh mục.');
        }
        redirect(admin_url('categories.php'));
    }

    if ($action === 'save') {
        $data['name'] = trim((string) input('name'));
        $data['description'] = trim((string) input('description'));
        $data['icon'] = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string) input('icon')))) ?: 'grid';
        $data['sort_order'] = (int) input('sort_order');
        $data['status'] = input('status') ? 1 : 0;
        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = 'Vui lòng nhập tên danh mục.';
        } elseif (db_value('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?', [$data['name'], $editId])) {
            $errors['name'] = 'Tên danh mục đã tồn tại.';
        }
        if (!$errors) {
            $row = [
                'name' => $data['name'],
                'slug' => unique_slug('categories', $data['name'], $editing ? $editId : null),
                'icon' => $data['icon'],
                'description' => $data['description'] ?: null,
                'sort_order' => $data['sort_order'],
                'status' => $data['status'],
            ];
            if ($editing) {
                db_update('categories', $row, $editId);
                flash('success', 'Đã cập nhật danh mục “' . $row['name'] . '”.');
            } else {
                db_insert('categories', $row);
                flash('success', 'Đã thêm danh mục “' . $row['name'] . '”.');
            }
            redirect(admin_url('categories.php'));
        }
    }
}

$categories = db_all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count,
    (SELECT COALESCE(SUM(p.sold), 0) FROM products p WHERE p.category_id = c.id) AS sold
    FROM categories c ORDER BY c.sort_order, c.name');

$pageTitle = 'Danh mục';
$activeMenu = 'categories';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <section class="panel">
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Thứ tự</th><th>Tên danh mục</th><th class="text-end">Sản phẩm</th><th class="text-end">Đã bán</th><th>Trạng thái</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php if (!$categories): ?><tr><td colspan="6" class="empty-row"><i class="bi bi-tags"></i>Chưa có danh mục nào.</td></tr><?php endif; ?>
                    <?php foreach ($categories as $c): ?>
                        <tr class="<?= $editId === (int) $c['id'] ? 'table-warning' : '' ?>">
                            <td class="muted"><?= (int) $c['sort_order'] ?></td>
                            <td>
                                <i class="bi bi-<?= e($c['icon']) ?> text-primary me-2"></i><strong><?= e($c['name']) ?></strong>
                                <?php if ($c['description']): ?><br><small class="muted"><?= e(excerpt($c['description'], 80)) ?></small><?php endif; ?>
                            </td>
                            <td class="text-end"><a href="<?= admin_url('products.php?category=' . $c['id']) ?>"><?= (int) $c['product_count'] ?></a></td>
                            <td class="text-end"><?= (int) $c['sold'] ?></td>
                            <td><?= admin_status_pill((bool) $c['status']) ?></td>
                            <td class="actions">
                                <a class="btn btn-icon" href="<?= admin_url('categories.php?edit=' . $c['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                                <?= admin_delete_button(admin_url('categories.php'), (int) $c['id'], 'Xóa danh mục “' . $c['name'] . '”?') ?>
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
            <div class="panel-head"><h2><?= $editing ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2><?php if ($editing): ?><a href="<?= admin_url('categories.php') ?>">Hủy sửa</a><?php endif; ?></div>
            <form method="post" class="panel-body" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="mb-3">
                    <label class="form-label" for="name">Tên danh mục</label>
                    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= e($data['name']) ?>" required>
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="icon">Biểu tượng <span class="muted fw-normal">(tên icon Bootstrap Icons)</span></label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-<?= e($data['icon']) ?>"></i></span><input class="form-control" id="icon" name="icon" value="<?= e($data['icon']) ?>" list="iconList"></div>
                    <datalist id="iconList"><?php foreach (['phone', 'laptop', 'tablet', 'smartwatch', 'headphones', 'speaker', 'display', 'plug', 'camera', 'controller', 'printer', 'keyboard', 'mouse', 'router', 'tv', 'watch', 'earbuds', 'pc-display', 'hdd', 'usb-drive'] as $ic): ?><option value="<?= $ic ?>"><?php endforeach; ?></datalist>
                    <div class="form-text">Ví dụ: phone, laptop, headphones. Xem thêm tại icons.getbootstrap.com</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">Mô tả</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?= e($data['description']) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sort_order">Thứ tự hiển thị</label>
                    <input class="form-control" type="number" id="sort_order" name="sort_order" value="<?= (int) $data['sort_order'] ?>">
                    <div class="form-text">Số nhỏ hiển thị trước trên menu.</div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="status">Hiển thị trên website</label>
                </div>
                <button class="btn btn-primary w-100"><?= $editing ? 'Lưu thay đổi' : 'Thêm danh mục' ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
