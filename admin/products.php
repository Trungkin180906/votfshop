<?php
/**
 * ADMIN - QUẢN LÝ SẢN PHẨM (Read + Delete + bật/tắt nhanh). Thêm/Sửa ở product-form.php
 */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    verify_csrf();
    $id = (int) input('id');
    $product = db_one('SELECT * FROM products WHERE id = ?', [$id]);
    if (!$product) {
        flash('danger', 'Không tìm thấy sản phẩm.');
        redirect(admin_url('products.php'));
    }
    switch (input('action')) {
        case 'delete':
            $images = db_all('SELECT image FROM product_images WHERE product_id = ?', [$id]);
            db_query('DELETE FROM products WHERE id = ?', [$id]); // ảnh, biến thể, thông số, đánh giá xóa theo (ON DELETE CASCADE); đơn cũ vẫn giữ tên + giá
            foreach ($images as $img) {
                delete_upload($img['image']); // xóa file ảnh trên ổ đĩa
            }
            flash('success', 'Đã xóa sản phẩm “' . $product['name'] . '”.');
            break;
        case 'toggle_status':
            db_update('products', ['status' => $product['status'] ? 0 : 1], $id);
            flash('success', ($product['status'] ? 'Đã ẩn' : 'Đã hiển thị') . ' “' . $product['name'] . '”.');
            break;
        case 'toggle_featured':
            db_update('products', ['is_featured' => $product['is_featured'] ? 0 : 1], $id);
            flash('success', ($product['is_featured'] ? 'Đã bỏ nổi bật' : 'Đã đặt nổi bật') . ' “' . $product['name'] . '”.');
            break;
    }
    redirect(safe_redirect_target($_SERVER['HTTP_REFERER'] ?? '', 'admin/products.php'));
}

// ---- Lọc + tìm kiếm ----
$q = trim((string) ($_GET['q'] ?? ''));
$cat = (int) ($_GET['category'] ?? 0);
$brand = (int) ($_GET['brand'] ?? 0);
$status = (string) ($_GET['status'] ?? '');
$stock = (string) ($_GET['stock'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$sorts = ['newest' => 'p.id DESC', 'sold' => 'p.sold DESC', 'stock' => 'p.stock ASC', 'price' => 'p.price DESC', 'name' => 'p.name ASC'];

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR b.name LIKE ? OR EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.version LIKE ?))';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($cat) {
    $where[] = 'p.category_id = ?';
    $params[] = $cat;
}
if ($brand) {
    $where[] = 'p.brand_id = ?';
    $params[] = $brand;
}
if ($status === '1' || $status === '0') {
    $where[] = 'p.status = ?';
    $params[] = (int) $status;
}
if ($stock === 'low') {
    $where[] = 'p.stock <= 5';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) db_value('SELECT COUNT(*) FROM products p JOIN brands b ON b.id = p.brand_id' . $whereSql, $params);
$pg = paginate($total, PER_PAGE_ADMIN);
$products = db_all(product_select_sql() . $whereSql . ' ORDER BY ' . ($sorts[$sort] ?? $sorts['newest']) . " LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params);
$categories = db_all('SELECT id, name FROM categories ORDER BY sort_order, name');
$brands = db_all('SELECT id, name FROM brands ORDER BY sort_order, name');
$variantCounts = array_column(db_all('SELECT product_id, COUNT(*) AS n FROM product_variants GROUP BY product_id'), 'n', 'product_id');

$pageTitle = 'Sản phẩm';
$activeMenu = 'products';
$pageActions = '<a class="btn btn-primary" href="' . admin_url('product-form.php') . '"><i class="bi bi-plus-lg"></i> Thêm sản phẩm</a>';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <form class="filters" method="get">
        <input class="form-control grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, hãng, phiên bản (vd 256GB)" aria-label="Tìm sản phẩm">
        <select class="form-select" name="category" aria-label="Danh mục">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <select class="form-select" name="brand" aria-label="Thương hiệu">
            <option value="">Tất cả hãng</option>
            <?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= $brand === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
        </select>
        <select class="form-select" name="status" aria-label="Trạng thái">
            <option value="">Mọi trạng thái</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Đang bán</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Đang ẩn</option>
        </select>
        <select class="form-select" name="sort" aria-label="Sắp xếp">
            <?php foreach (['newest' => 'Mới thêm', 'sold' => 'Bán chạy', 'stock' => 'Tồn kho ít', 'price' => 'Giá cao', 'name' => 'Tên A-Z'] as $k => $l): ?>
                <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($stock): ?><input type="hidden" name="stock" value="<?= e($stock) ?>"><?php endif; ?>
        <button class="btn btn-primary">Lọc</button>
        <?php if ($q || $cat || $brand || $status !== '' || $stock): ?><a class="btn btn-light" href="<?= admin_url('products.php') ?>">Bỏ lọc</a><?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead>
            <tr><th>Sản phẩm</th><th>Danh mục</th><th class="text-end">Giá bán</th><th class="text-end">Biến thể</th><th class="text-end">Tồn kho</th><th class="text-end">Đã bán</th><th>Nổi bật</th><th>Trạng thái</th><th class="actions">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="9" class="empty-row"><i class="bi bi-phone"></i>Không có sản phẩm nào khớp bộ lọc.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="cell-book">
                            <img src="<?= e(upload_url($p['image'])) ?>" alt="">
                            <div><a href="<?= admin_url('product-form.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a><small><?= e($p['brand_name']) ?><?= $p['is_new'] ? ' · <span class="text-primary">Mới</span>' : '' ?><?= $p['is_hot'] ? ' · <span class="text-danger">Hot</span>' : '' ?></small></div>
                        </div>
                    </td>
                    <td class="muted"><?= e($p['category_name']) ?></td>
                    <td class="text-end">
                        <small class="muted">từ</small> <strong><?= format_price(base_price($p)) ?></strong>
                        <?php if (base_price($p) < (int) $p['price']): ?><br><del class="muted small"><?= format_price($p['price']) ?></del><?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int) ($variantCounts[$p['id']] ?? 0) ?></td>
                    <td class="text-end <?= $p['stock'] <= 5 ? 'stock-low' : '' ?>"><?= (int) $p['stock'] ?></td>
                    <td class="text-end"><?= (int) $p['sold'] ?></td>
                    <td>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_featured"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn btn-icon" title="<?= $p['is_featured'] ? 'Bỏ nổi bật' : 'Đặt nổi bật' ?>" aria-label="<?= $p['is_featured'] ? 'Bỏ nổi bật' : 'Đặt nổi bật' ?>">
                                <i class="bi bi-star<?= $p['is_featured'] ? '-fill text-warning' : '' ?>"></i>
                            </button>
                        </form>
                    </td>
                    <td>
                        <form method="post" class="js-toggle form-check form-switch m-0">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input class="form-check-input" type="checkbox" role="switch" id="st<?= $p['id'] ?>" <?= $p['status'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="st<?= $p['id'] ?>"><?= $p['status'] ? 'Đang bán' : 'Đang ẩn' ?></label>
                        </form>
                    </td>
                    <td class="actions">
                        <a class="btn btn-icon" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" target="_blank" title="Xem trên web" aria-label="Xem trên web"><i class="bi bi-eye"></i></a>
                        <a class="btn btn-icon" href="<?= admin_url('product-form.php?id=' . $p['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                        <?= admin_delete_button(admin_url('products.php'), (int) $p['id'], 'Xóa sản phẩm “' . $p['name'] . '”? Ảnh, biến thể, đánh giá sẽ bị xóa; đơn hàng cũ vẫn giữ thông tin.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot">
        <span><?= $total ? "Hiển thị {$pg['from']}-{$pg['to']} / $total sản phẩm" : '' ?></span>
        <?= pagination_links($pg) ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
