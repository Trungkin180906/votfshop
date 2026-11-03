<?php
/**
 * ADMIN - KIỂM DUYỆT ĐÁNH GIÁ: ẩn/hiện, xóa
 */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    verify_csrf();
    $r = db_one('SELECT * FROM reviews WHERE id = ?', [(int) input('id')]);
    if ($r) {
        if (input('action') === 'delete') {
            db_query('DELETE FROM reviews WHERE id = ?', [$r['id']]);
            flash('success', 'Đã xóa đánh giá.');
        } elseif (input('action') === 'toggle_status') {
            db_update('reviews', ['status' => $r['status'] ? 0 : 1], (int) $r['id']);
            flash('success', $r['status'] ? 'Đã ẩn đánh giá.' : 'Đã hiện đánh giá.');
        }
    }
    redirect(safe_redirect_target($_SERVER['HTTP_REFERER'] ?? '', 'admin/reviews.php'));
}

$rating = (int) ($_GET['rating'] ?? 0);
$status = (string) ($_GET['status'] ?? '');
$where = [];
$params = [];
if ($rating >= 1 && $rating <= 5) {
    $where[] = 'r.rating = ?';
    $params[] = $rating;
}
if ($status === '1' || $status === '0') {
    $where[] = 'r.status = ?';
    $params[] = (int) $status;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int) db_value("SELECT COUNT(*) FROM reviews r $whereSql", $params);
$pg = paginate($total, PER_PAGE_ADMIN);
$reviews = db_all("SELECT r.*, u.full_name, u.email, u.avatar, p.name AS product_name, p.slug,
    (SELECT image FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id LIMIT 1) AS image
    FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id $whereSql
    ORDER BY r.created_at DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params);
$avg = db_value('SELECT ROUND(AVG(rating), 2) FROM reviews WHERE status = 1');

$pageTitle = 'Đánh giá';
$activeMenu = 'reviews';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <form class="filters" method="get">
        <select class="form-select" name="rating" aria-label="Số sao">
            <option value="">Mọi số sao</option>
            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> sao</option><?php endfor; ?>
        </select>
        <select class="form-select" name="status" aria-label="Trạng thái">
            <option value="">Mọi trạng thái</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Đang hiện</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Đang ẩn</option>
        </select>
        <button class="btn btn-primary">Lọc</button>
        <span class="ms-auto align-self-center muted small">Điểm trung bình toàn cửa hàng: <strong class="text-body"><?= $avg ?: 0 ?>/5</strong></span>
    </form>
    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead><tr><th>Sản phẩm</th><th>Khách hàng</th><th>Đánh giá</th><th>Ngày</th><th>Hiển thị</th><th class="actions"></th></tr></thead>
            <tbody>
            <?php if (!$reviews): ?><tr><td colspan="6" class="empty-row"><i class="bi bi-star"></i>Chưa có đánh giá nào.</td></tr><?php endif; ?>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><div class="cell-book"><img src="<?= e(upload_url($r['image'])) ?>" alt=""><div><a href="<?= url('product.php?slug=' . urlencode($r['slug'])) ?>#reviews" target="_blank"><?= e($r['product_name']) ?></a></div></div></td>
                    <td><div class="cell-user"><?= render_avatar($r, 30) ?><div><strong><?= e($r['full_name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td>
                    <td style="min-width:260px"><span class="text-warning"><?= str_repeat('★', (int) $r['rating']) ?><span class="text-body-tertiary"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span><br><small><?= e(excerpt($r['comment'], 140)) ?></small></td>
                    <td class="muted text-nowrap"><?= format_date($r['created_at']) ?></td>
                    <td>
                        <form method="post" class="js-toggle form-check form-switch m-0">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Hiển thị đánh giá" <?= $r['status'] ? 'checked' : '' ?>>
                        </form>
                    </td>
                    <td class="actions"><?= admin_delete_button(admin_url('reviews.php'), (int) $r['id'], 'Xóa đánh giá này?') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $total ? "Hiển thị {$pg['from']}-{$pg['to']} / $total đánh giá" : '' ?></span><?= pagination_links($pg) ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
