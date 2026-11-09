<?php
/**
 * ADMIN - THÊM / SỬA SẢN PHẨM (Create + Update)
 *  - Biến thể: phiên bản x màu sắc, mỗi biến thể có giá, giá khuyến mãi, tồn kho riêng
 *  - Thông số kỹ thuật theo nhóm (dùng cho trang chi tiết và trang so sánh)
 *  - Upload NHIỀU ảnh cùng lúc (kéo thả, xem trước), chọn ảnh chính, xóa ảnh
 *  - Mô tả chi tiết dùng trình soạn thảo TinyMCE
 */
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$product = $id ? db_one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$product) {
    flash('danger', 'Không tìm thấy sản phẩm.');
    redirect(admin_url('products.php'));
}
$isEdit = (bool) $product;

$data = $product ?: [
    'name' => '', 'category_id' => '', 'brand_id' => '', 'short_description' => '', 'promotions' => '', 'warranty' => '12 tháng chính hãng',
    'description' => '', 'is_featured' => 0, 'is_new' => 1, 'is_hot' => 0, 'installment' => 1, 'status' => 1,
];
$variants = $isEdit ? db_all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order, id', [$id])
    : [['id' => '', 'version' => '', 'color' => '', 'color_hex' => '#cccccc', 'price' => '', 'sale_price' => '', 'stock' => 10]];
$specs = $isEdit ? db_all('SELECT * FROM product_specs WHERE product_id = ? ORDER BY sort_order, id', [$id])
    : [['spec_group' => 'Thông số', 'name' => '', 'value' => '']];
$images = $isEdit ? db_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$id]) : [];
$categories = db_all('SELECT id, name FROM categories ORDER BY sort_order, name');
$brands = db_all('SELECT id, name FROM brands ORDER BY sort_order, name');
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach (['name', 'category_id', 'brand_id', 'short_description', 'promotions', 'warranty'] as $f) {
        $data[$f] = trim((string) input($f));
    }
    $data['description'] = sanitize_html($_POST['description'] ?? '');
    foreach (['status', 'is_featured', 'is_new', 'is_hot', 'installment'] as $f) {
        $data[$f] = input($f) ? 1 : 0;
    }

    // ---- Biến thể ----
    $num = function ($v) { return str_replace(['.', ',', ' ', 'đ'], '', trim((string) $v)); };
    $variants = [];
    $combo = [];
    foreach ((array) ($_POST['variants'] ?? []) as $row) {
        $v = [
            'id'        => (int) ($row['id'] ?? 0),
            'version'   => mb_substr(trim((string) ($row['version'] ?? '')), 0, 80),
            'color'     => mb_substr(trim((string) ($row['color'] ?? '')), 0, 60),
            'color_hex' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($row['color_hex'] ?? '')) ? $row['color_hex'] : null,
            'price'     => $num($row['price'] ?? ''),
            'sale_price' => $num($row['sale_price'] ?? ''),
            'stock'     => $num($row['stock'] ?? '0'),
        ];
        if ($v['version'] === '' && $v['color'] === '' && $v['price'] === '') {
            continue; // dòng trống
        }
        if (!ctype_digit($v['price']) || (int) $v['price'] <= 0) {
            $errors['variants'] = 'Mỗi biến thể cần giá bán là số nguyên dương.';
        } elseif ($v['sale_price'] !== '' && (!ctype_digit($v['sale_price']) || (int) $v['sale_price'] >= (int) $v['price'])) {
            $errors['variants'] = 'Giá khuyến mãi phải nhỏ hơn giá gốc (biến thể ' . variant_label($v) . ').';
        } elseif (!ctype_digit($v['stock'])) {
            $errors['variants'] = 'Tồn kho phải là số nguyên ≥ 0.';
        }
        $key = mb_strtolower($v['version'] . '|' . $v['color']);
        if (isset($combo[$key])) {
            $errors['variants'] = 'Có biến thể bị trùng: ' . (variant_label($v) ?: 'mặc định') . '.';
        }
        $combo[$key] = true;
        $variants[] = $v;
    }
    if (!$variants) {
        $errors['variants'] = 'Sản phẩm cần ít nhất 1 biến thể (phiên bản / màu) có giá bán.';
    }

    // ---- Thông số ----
    $specs = [];
    foreach ((array) ($_POST['specs'] ?? []) as $row) {
        $s = ['spec_group' => mb_substr(trim((string) ($row['spec_group'] ?? '')), 0, 80) ?: 'Thông số',
            'name' => mb_substr(trim((string) ($row['name'] ?? '')), 0, 100), 'value' => mb_substr(trim((string) ($row['value'] ?? '')), 0, 255)];
        if ($s['name'] !== '' && $s['value'] !== '') {
            $specs[] = $s;
        }
    }

    if (mb_strlen($data['name']) < 2) $errors['name'] = 'Vui lòng nhập tên sản phẩm.';
    if (!in_array((int) $data['category_id'], array_map('intval', array_column($categories, 'id')), true)) $errors['category_id'] = 'Chọn danh mục.';
    if (!in_array((int) $data['brand_id'], array_map('intval', array_column($brands, 'id')), true)) $errors['brand_id'] = 'Chọn thương hiệu.';

    $newFiles = normalize_files($_FILES['images'] ?? null);
    $deleteIds = array_map('intval', (array) ($_POST['delete_images'] ?? []));
    $remaining = count($images) - count(array_intersect($deleteIds, array_column($images, 'id')));
    if (count($newFiles) > UPLOAD_MAX_FILES) $errors['images'] = 'Chỉ được tải tối đa ' . UPLOAD_MAX_FILES . ' ảnh mỗi lần.';
    if ($remaining + count($newFiles) === 0) $errors['images'] = 'Sản phẩm cần ít nhất 1 ảnh.';

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $row = [
                'category_id'       => (int) $data['category_id'],
                'brand_id'          => (int) $data['brand_id'],
                'name'              => $data['name'],
                'slug'              => unique_slug('products', $data['name'], $isEdit ? $id : null),
                'short_description' => mb_substr($data['short_description'], 0, 2000) ?: null,
                'promotions'        => mb_substr($data['promotions'], 0, 2000) ?: null,
                'warranty'          => mb_substr($data['warranty'], 0, 100) ?: null,
                'description'       => $data['description'],
                'is_featured'       => $data['is_featured'],
                'is_new'            => $data['is_new'],
                'is_hot'            => $data['is_hot'],
                'installment'       => $data['installment'],
                'status'            => $data['status'],
            ];
            if ($isEdit) {
                db_update('products', $row, $id);
            } else {
                $id = db_insert('products', $row);
            }

            // Biến thể: cập nhật dòng cũ, thêm dòng mới, xóa dòng bị bỏ
            $oldIds = array_map('intval', array_column(db_all('SELECT id FROM product_variants WHERE product_id = ?', [$id]), 'id'));
            $keep = [];
            foreach ($variants as $i => $v) {
                $vrow = ['product_id' => $id, 'version' => $v['version'], 'color' => $v['color'], 'color_hex' => $v['color_hex'],
                    'price' => (int) $v['price'], 'sale_price' => $v['sale_price'] !== '' ? (int) $v['sale_price'] : null,
                    'stock' => (int) $v['stock'], 'sort_order' => $i];
                if ($v['id'] && in_array($v['id'], $oldIds, true)) {
                    db_update('product_variants', $vrow, $v['id']);
                    $keep[] = $v['id'];
                } else {
                    $keep[] = db_insert('product_variants', $vrow);
                }
            }
            foreach (array_diff($oldIds, $keep) as $gone) {
                db_query('DELETE FROM product_variants WHERE id = ?', [$gone]);
            }
            sync_product_summary($id);

            // Thông số: ghi lại toàn bộ
            db_query('DELETE FROM product_specs WHERE product_id = ?', [$id]);
            foreach ($specs as $i => $s) {
                db_insert('product_specs', $s + ['product_id' => $id, 'sort_order' => $i + 1]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        // Ảnh: xóa ảnh được đánh dấu, lưu ảnh mới, chọn ảnh chính
        foreach ($images as $img) {
            if (in_array((int) $img['id'], $deleteIds, true)) {
                db_query('DELETE FROM product_images WHERE id = ?', [$img['id']]);
                delete_upload($img['image']);
            }
        }
        $uploadErrors = [];
        $sort = (int) db_value('SELECT COALESCE(MAX(sort_order), 0) FROM product_images WHERE product_id = ?', [$id]);
        foreach ($newFiles as $file) {
            [$path, $err] = upload_image($file, 'products');
            if ($err) {
                $uploadErrors[] = $err;
                continue;
            }
            db_insert('product_images', ['product_id' => $id, 'image' => $path, 'sort_order' => ++$sort]);
        }
        $primary = (int) input('primary_image');
        if (!$primary || in_array($primary, $deleteIds, true) || !db_value('SELECT COUNT(*) FROM product_images WHERE id = ? AND product_id = ?', [$primary, $id])) {
            $primary = (int) db_value('SELECT id FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id LIMIT 1', [$id]);
        }
        db_query('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?', [$primary, $id]);

        foreach ($uploadErrors as $ue) {
            flash('warning', $ue);
        }
        flash('success', $isEdit ? 'Đã cập nhật sản phẩm “' . $row['name'] . '”.' : 'Đã thêm sản phẩm “' . $row['name'] . '”.');
        redirect(admin_url(input('save_and_new') ? 'product-form.php' : 'products.php'));
    }
}

function fe(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
}
function iv(array $errors, string $k): string
{
    return isset($errors[$k]) ? ' is-invalid' : '';
}
function variant_row_html($i, array $v): string
{
    $sale = $v['sale_price'] ?? '';
    return '<div class="repeater-row variant-row" data-row>'
        . '<input type="hidden" name="variants[' . $i . '][id]" value="' . e($v['id'] ?? '') . '">'
        . '<input class="form-control" name="variants[' . $i . '][version]" value="' . e($v['version'] ?? '') . '" placeholder="vd: 256GB" aria-label="Phiên bản">'
        . '<input class="form-control" name="variants[' . $i . '][color]" value="' . e($v['color'] ?? '') . '" placeholder="vd: Titan Xanh" aria-label="Màu sắc">'
        . '<input class="form-control form-control-color" type="color" name="variants[' . $i . '][color_hex]" value="' . e($v['color_hex'] ?: '#cccccc') . '" aria-label="Mã màu">'
        . '<input class="form-control" name="variants[' . $i . '][price]" value="' . e($v['price'] ?? '') . '" inputmode="numeric" placeholder="Giá gốc" aria-label="Giá gốc">'
        . '<input class="form-control" name="variants[' . $i . '][sale_price]" value="' . e($sale ?? '') . '" inputmode="numeric" placeholder="Giá KM" aria-label="Giá khuyến mãi">'
        . '<input class="form-control" name="variants[' . $i . '][stock]" value="' . e($v['stock'] ?? 0) . '" inputmode="numeric" aria-label="Tồn kho">'
        . '<button type="button" class="btn btn-icon btn-icon-danger" data-remove-row aria-label="Xóa biến thể"><i class="bi bi-x-lg"></i></button></div>';
}
function spec_row_html($i, array $s): string
{
    return '<div class="repeater-row spec-row" data-row>'
        . '<input class="form-control" name="specs[' . $i . '][spec_group]" value="' . e($s['spec_group'] ?? '') . '" placeholder="Nhóm (vd: Màn hình)" aria-label="Nhóm thông số" list="specGroups">'
        . '<input class="form-control" name="specs[' . $i . '][name]" value="' . e($s['name'] ?? '') . '" placeholder="Tên (vd: Kích thước)" aria-label="Tên thông số">'
        . '<input class="form-control" name="specs[' . $i . '][value]" value="' . e($s['value'] ?? '') . '" placeholder="Giá trị (vd: 6.9 inch)" aria-label="Giá trị">'
        . '<button type="button" class="btn btn-icon btn-icon-danger" data-remove-row aria-label="Xóa thông số"><i class="bi bi-x-lg"></i></button></div>';
}

$pageTitle = $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới';
$activeMenu = 'products';
$useEditor = true;
$breadcrumb = [['Sản phẩm', admin_url('products.php')]];
$pageActions = $isEdit ? '<a class="btn btn-light" href="' . url('product.php?slug=' . urlencode($product['slug'])) . '" target="_blank"><i class="bi bi-eye"></i> Xem trên web</a>' : '';
require __DIR__ . '/includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger">Vui lòng kiểm tra lại các ô được đánh dấu đỏ.</div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-grid" novalidate>
    <?= csrf_field() ?>
    <div>
        <section class="panel">
            <div class="panel-head"><h2>Thông tin sản phẩm</h2></div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label" for="name">Tên sản phẩm</label>
                    <input class="form-control form-control-lg<?= iv($errors, 'name') ?>" id="name" name="name" value="<?= e($data['name']) ?>" required placeholder="vd: iPhone 17 Pro Max">
                    <?= fe($errors, 'name') ?>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="category_id">Danh mục</label>
                        <select class="form-select<?= iv($errors, 'category_id') ?>" id="category_id" name="category_id" required>
                            <option value="">Chọn danh mục</option>
                            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $data['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe($errors, 'category_id') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="brand_id">Thương hiệu</label>
                        <select class="form-select<?= iv($errors, 'brand_id') ?>" id="brand_id" name="brand_id" required>
                            <option value="">Chọn thương hiệu</option>
                            <?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= (int) $data['brand_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe($errors, 'brand_id') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="short_description">Đặc điểm nổi bật</label>
                        <textarea class="form-control" id="short_description" name="short_description" rows="4" placeholder="Mỗi dòng một ý"><?= e($data['short_description']) ?></textarea>
                        <div class="form-text">Hiện trong khung “Đặc điểm nổi bật”, mỗi dòng một ý.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="promotions">Khuyến mãi kèm theo</label>
                        <textarea class="form-control" id="promotions" name="promotions" rows="4" placeholder="Mỗi dòng một ưu đãi"><?= e($data['promotions']) ?></textarea>
                        <div class="form-text">Hiện trong khung “Khuyến mãi” cạnh giá.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Bài giới thiệu chi tiết</label>
                        <textarea class="form-control js-editor" id="description" name="description"><?= e($data['description']) ?></textarea>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Phiên bản &amp; màu sắc</h2><span class="muted small">Mỗi dòng là một biến thể có giá và tồn kho riêng</span></div>
            <div class="panel-body">
                <div class="repeater-head variant-row"><span>Phiên bản</span><span>Màu sắc</span><span>Màu</span><span>Giá gốc (đ)</span><span>Giá KM (đ)</span><span>Tồn kho</span><span></span></div>
                <div class="repeater" data-repeater="variants">
                    <?php foreach ($variants as $i => $v): ?><?= variant_row_html($i, $v) ?><?php endforeach; ?>
                </div>
                <template data-template="variants"><?= variant_row_html('__i__', ['color_hex' => '#cccccc', 'stock' => 0]) ?></template>
                <?= fe($errors, 'variants') ?>
                <button type="button" class="btn btn-light btn-sm mt-2" data-add-row="variants"><i class="bi bi-plus-lg"></i> Thêm biến thể</button>
                <p class="form-text mb-0 mt-2">Phụ kiện không có phiên bản / màu: để trống hai ô đầu và chỉ nhập giá. Giá hiển thị ngoài danh sách là giá thấp nhất của các biến thể còn hàng.</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Thông số kỹ thuật</h2><span class="muted small">Dùng cho trang chi tiết và trang so sánh</span></div>
            <div class="panel-body">
                <datalist id="specGroups"><?php foreach (['Màn hình', 'Camera', 'Hiệu năng', 'Pin & Sạc', 'Thiết kế & Kết nối', 'Cấu hình', 'Thông số'] as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist>
                <div class="repeater-head spec-row"><span>Nhóm</span><span>Tên thông số</span><span>Giá trị</span><span></span></div>
                <div class="repeater" data-repeater="specs">
                    <?php foreach ($specs as $i => $s): ?><?= spec_row_html($i, $s) ?><?php endforeach; ?>
                </div>
                <template data-template="specs"><?= spec_row_html('__i__', []) ?></template>
                <button type="button" class="btn btn-light btn-sm mt-2" data-add-row="specs"><i class="bi bi-plus-lg"></i> Thêm thông số</button>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Ảnh sản phẩm</h2><span class="muted small">Ảnh có viền vàng là ảnh chính</span></div>
            <div class="panel-body">
                <?php if ($images): ?>
                    <div class="image-grid mb-3">
                        <?php foreach ($images as $img): ?>
                            <div class="image-tile<?= $img['is_primary'] ? ' is-primary' : '' ?>">
                                <img src="<?= e(upload_url($img['image'])) ?>" alt="">
                                <label><input type="radio" name="primary_image" value="<?= $img['id'] ?>" <?= $img['is_primary'] ? 'checked' : '' ?>> Ảnh chính</label>
                                <label class="text-danger"><input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>"> Xóa</label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="drop-zone">
                    <i class="bi bi-images"></i>
                    <p class="mb-1 mt-2"><strong data-count="Kéo thả hoặc bấm để chọn nhiều ảnh">Kéo thả hoặc bấm để chọn nhiều ảnh</strong></p>
                    <p class="small mb-0">JPG, PNG, WEBP. Tối đa <?= UPLOAD_MAX_FILES ?> ảnh, mỗi ảnh ≤ <?= round(UPLOAD_MAX_SIZE / 1048576) ?>MB. Nên dùng ảnh vuông nền trắng.</p>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-preview="#newPreview" aria-label="Chọn ảnh sản phẩm">
                </div>
                <div class="preview-grid" id="newPreview"></div>
                <?= fe($errors, 'images') ?>
            </div>
        </section>
    </div>

    <div class="side-sticky">
        <section class="panel">
            <div class="panel-head"><h2>Hiển thị &amp; nhãn</h2></div>
            <div class="panel-body">
                <?php foreach (['status' => 'Đang bán (hiện trên website)', 'is_featured' => 'Nổi bật (ưu tiên ở trang chủ)', 'is_new' => 'Hàng mới về', 'is_hot' => 'Đang hot (gợi ý ở tin tức)', 'installment' => 'Hỗ trợ trả góp 0%'] as $key => $label): ?>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="<?= $key ?>" name="<?= $key ?>" value="1" <?= $data[$key] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="<?= $key ?>"><?= e($label) ?></label>
                    </div>
                <?php endforeach; ?>
                <label class="form-label mt-2" for="warranty">Bảo hành</label>
                <input class="form-control" id="warranty" name="warranty" value="<?= e($data['warranty']) ?>" placeholder="vd: 12 tháng chính hãng">
                <?php if ($isEdit): ?>
                    <hr>
                    <dl class="info-list small">
                        <dt>Giá từ</dt><dd><?= format_price(base_price($product)) ?></dd>
                        <dt>Tồn kho</dt><dd><?= (int) $product['stock'] ?></dd>
                        <dt>Đã bán</dt><dd><?= (int) $product['sold'] ?></dd>
                        <dt>Lượt xem</dt><dd><?= (int) $product['views'] ?></dd>
                        <dt>Ngày thêm</dt><dd><?= format_date($product['created_at'], 'd/m/Y H:i') ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
            <div class="panel-body border-top d-grid gap-2">
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
                <?php if (!$isEdit): ?><button class="btn btn-light" type="submit" name="save_and_new" value="1">Lưu và thêm sản phẩm khác</button><?php endif; ?>
                <a class="btn btn-link" href="<?= admin_url('products.php') ?>">Hủy</a>
            </div>
        </section>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
