<?php
/**
 * ADMIN - BANNER TRANG CHỦ (đủ CRUD, upload ảnh): hero = slider lớn, side = cột phải, promo = dải giữa trang
 */
require __DIR__ . '/includes/init.php';

$positions = ['hero' => 'Slider lớn (1380 x 600)', 'side' => 'Cột phải (580 x 200)', 'promo' => 'Dải quảng cáo (1224 x 400)'];
$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? db_one('SELECT * FROM banners WHERE id = ?', [$editId]) : null;
$data = $editing ?: ['title' => '', 'subtitle' => '', 'link' => '', 'position' => 'hero', 'sort_order' => 0, 'status' => 1, 'image' => null];
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete' && ($b = db_one('SELECT * FROM banners WHERE id = ?', [$id]))) {
        db_query('DELETE FROM banners WHERE id = ?', [$id]);
        delete_upload($b['image']);
        flash('success', 'Đã xóa banner “' . $b['title'] . '”.');
        redirect(admin_url('banners.php'));
    }
    if ($action === 'toggle_status' && ($b = db_one('SELECT * FROM banners WHERE id = ?', [$id]))) {
        db_update('banners', ['status' => $b['status'] ? 0 : 1], $id);
        flash('success', ($b['status'] ? 'Đã ẩn' : 'Đã hiện') . ' banner “' . $b['title'] . '”.');
        redirect(admin_url('banners.php'));
    }
    if ($action === 'save') {
        foreach (['title', 'subtitle', 'link', 'position'] as $f) {
            $data[$f] = trim((string) input($f));
        }
        $data['sort_order'] = (int) input('sort_order');
        $data['status'] = input('status') ? 1 : 0;
        if (mb_strlen($data['title']) < 2) $errors['title'] = 'Vui lòng nhập tiêu đề.';
        if (!isset($positions[$data['position']])) $errors['position'] = 'Chọn vị trí.';
        if ($data['link'] !== '' && preg_match('#^\s*(javascript|data):#i', $data['link'])) $errors['link'] = 'Liên kết không hợp lệ.';
        $files = normalize_files($_FILES['image'] ?? null);
        $newImage = null;
        if (!$files && !$editing) $errors['image'] = 'Vui lòng chọn ảnh banner.';
        if (!$errors && $files) {
            [$newImage, $err] = upload_image($files[0], 'banners');
            if ($err) $errors['image'] = $err;
        }
        if (!$errors) {
            $row = ['title' => $data['title'], 'subtitle' => $data['subtitle'] ?: null, 'link' => $data['link'] ?: null,
                'position' => $data['position'], 'sort_order' => $data['sort_order'], 'status' => $data['status']];
            if ($newImage) {
                $row['image'] = $newImage;
                if ($editing) delete_upload($editing['image']);
            }
            if ($editing) {
                db_update('banners', $row, $editId);
                flash('success', 'Đã cập nhật banner.');
            } else {
                db_insert('banners', $row);
                flash('success', 'Đã thêm banner.');
            }
            redirect(admin_url('banners.php'));
        }
    }
}

$banners = db_all("SELECT * FROM banners ORDER BY FIELD(position, 'hero', 'side', 'promo'), sort_order, id");
$pageTitle = 'Banner trang chủ';
$activeMenu = 'banners';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 align-items-start">
    <div class="col-xl-8">
        <section class="panel">
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Ảnh</th><th>Tiêu đề</th><th>Vị trí</th><th class="text-end">Thứ tự</th><th>Hiển thị</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php if (!$banners): ?><tr><td colspan="6" class="empty-row"><i class="bi bi-images"></i>Chưa có banner.</td></tr><?php endif; ?>
                    <?php foreach ($banners as $b): ?>
                        <tr class="<?= $editId === (int) $b['id'] ? 'table-warning' : '' ?>">
                            <td><img class="banner-thumb <?= e($b['position']) ?>" src="<?= e(upload_url($b['image'])) ?>" alt=""></td>
                            <td><strong><?= e($b['title']) ?></strong><br><small class="muted"><?= e($b['subtitle']) ?></small><?php if ($b['link']): ?><br><small class="muted"><i class="bi bi-link-45deg"></i><?= e(excerpt($b['link'], 40)) ?></small><?php endif; ?></td>
                            <td class="small"><?= e(explode(' (', $positions[$b['position']])[0]) ?></td>
                            <td class="text-end"><?= (int) $b['sort_order'] ?></td>
                            <td>
                                <form method="post" class="js-toggle form-check form-switch m-0">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $b['id'] ?>">
                                    <input class="form-check-input" type="checkbox" role="switch" aria-label="Hiện / ẩn" <?= $b['status'] ? 'checked' : '' ?>>
                                </form>
                            </td>
                            <td class="actions">
                                <a class="btn btn-icon" href="<?= admin_url('banners.php?edit=' . $b['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                                <?= admin_delete_button(admin_url('banners.php'), (int) $b['id'], 'Xóa banner “' . $b['title'] . '”?') ?>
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
            <div class="panel-head"><h2><?= $editing ? 'Sửa banner' : 'Thêm banner' ?></h2><?php if ($editing): ?><a href="<?= admin_url('banners.php') ?>">Hủy sửa</a><?php endif; ?></div>
            <form method="post" class="panel-body" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="mb-3"><label class="form-label" for="title">Tiêu đề</label><input class="form-control<?= isset($errors['title']) ? ' is-invalid' : '' ?>" id="title" name="title" value="<?= e($data['title']) ?>"><?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?><div class="form-text">Hiện ở thanh chọn bên dưới slider và làm chữ thay thế cho ảnh.</div></div>
                <div class="mb-3"><label class="form-label" for="subtitle">Dòng phụ</label><input class="form-control" id="subtitle" name="subtitle" value="<?= e($data['subtitle']) ?>"></div>
                <div class="mb-3"><label class="form-label" for="link">Liên kết khi bấm</label><input class="form-control<?= isset($errors['link']) ? ' is-invalid' : '' ?>" id="link" name="link" value="<?= e($data['link']) ?>" placeholder="vd: product.php?slug=iphone-17-pro-max"><?php if (isset($errors['link'])): ?><div class="invalid-feedback"><?= e($errors['link']) ?></div><?php endif; ?></div>
                <div class="row g-2 mb-3">
                    <div class="col-8"><label class="form-label" for="position">Vị trí</label><select class="form-select" id="position" name="position"><?php foreach ($positions as $k => $l): ?><option value="<?= $k ?>" <?= $data['position'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                    <div class="col-4"><label class="form-label" for="sort_order">Thứ tự</label><input class="form-control" type="number" id="sort_order" name="sort_order" value="<?= (int) $data['sort_order'] ?>"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="image">Ảnh banner</label>
                    <?php if (!empty($data['image'])): ?><img class="thumb-wide mb-2" src="<?= e(upload_url($data['image'])) ?>" alt=""><?php endif; ?>
                    <input class="form-control<?= isset($errors['image']) ? ' is-invalid' : '' ?>" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#bannerPreview">
                    <?php if (isset($errors['image'])): ?><div class="invalid-feedback"><?= e($errors['image']) ?></div><?php endif; ?>
                    <div class="preview-grid wide" id="bannerPreview"></div>
                </div>
                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?>><label class="form-check-label" for="status">Hiển thị</label></div>
                <button class="btn btn-primary w-100"><?= $editing ? 'Lưu thay đổi' : 'Thêm banner' ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
