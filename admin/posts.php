<?php
/**
 * ADMIN - QUẢN LÝ BÀI VIẾT (Tin công nghệ)
 */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    verify_csrf();
    $post = db_one('SELECT * FROM posts WHERE id = ?', [(int) input('id')]);
    if ($post && input('action') === 'delete') {
        db_query('DELETE FROM posts WHERE id = ?', [$post['id']]);
        delete_upload($post['thumbnail']);
        flash('success', 'Đã xóa bài viết “' . $post['title'] . '”.');
    }
    redirect(admin_url('posts.php'));
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = 'p.title LIKE ?';
    $params[] = "%$q%";
}
if (in_array($status, ['draft', 'published'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int) db_value("SELECT COUNT(*) FROM posts p $whereSql", $params);
$pg = paginate($total, PER_PAGE_ADMIN);
$posts = db_all("SELECT p.*, u.full_name AS author FROM posts p LEFT JOIN users u ON u.id = p.user_id $whereSql
    ORDER BY p.created_at DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params);

$pageTitle = 'Tin công nghệ';
$activeMenu = 'posts';
$pageActions = '<a class="btn btn-primary" href="' . admin_url('post-form.php') . '"><i class="bi bi-plus-lg"></i> Viết bài mới</a>';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <form class="filters" method="get">
        <input class="form-control grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tiêu đề" aria-label="Tìm bài viết">
        <select class="form-select" name="status" aria-label="Trạng thái">
            <option value="">Mọi trạng thái</option>
            <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Đã xuất bản</option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
        </select>
        <button class="btn btn-primary">Lọc</button>
    </form>
    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead><tr><th>Bài viết</th><th>Chủ đề</th><th>Tác giả</th><th class="text-end">Lượt đọc</th><th>Ngày đăng</th><th>Trạng thái</th><th class="actions">Thao tác</th></tr></thead>
            <tbody>
            <?php if (!$posts): ?><tr><td colspan="7" class="empty-row"><i class="bi bi-journal-text"></i>Chưa có bài viết nào.</td></tr><?php endif; ?>
            <?php foreach ($posts as $p): ?>
                <tr>
                    <td>
                        <div class="cell-book">
                            <img src="<?= e(upload_url($p['thumbnail'])) ?>" alt="" style="width:72px;aspect-ratio:16/9;border-radius:4px">
                            <div><a href="<?= admin_url('post-form.php?id=' . $p['id']) ?>"><?= e($p['title']) ?></a><small><?= e(excerpt($p['excerpt'], 70)) ?></small></div>
                        </div>
                    </td>
                    <td><span class="badge text-bg-light"><?= e($p['topic']) ?></span></td>
                    <td class="muted"><?= e($p['author'] ?? 'Không rõ') ?></td>
                    <td class="text-end"><?= (int) $p['views'] ?></td>
                    <td class="muted text-nowrap"><?= format_date($p['created_at']) ?></td>
                    <td><?= admin_status_pill($p['status'] === 'published', 'Đã xuất bản', 'Bản nháp') ?></td>
                    <td class="actions">
                        <?php if ($p['status'] === 'published'): ?><a class="btn btn-icon" href="<?= url('post.php?slug=' . urlencode($p['slug'])) ?>" target="_blank" title="Xem" aria-label="Xem"><i class="bi bi-eye"></i></a><?php endif; ?>
                        <a class="btn btn-icon" href="<?= admin_url('post-form.php?id=' . $p['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                        <?= admin_delete_button(admin_url('posts.php'), (int) $p['id'], 'Xóa bài viết “' . $p['title'] . '”?') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $total ? "Hiển thị {$pg['from']}-{$pg['to']} / $total bài" : '' ?></span><?= pagination_links($pg) ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
