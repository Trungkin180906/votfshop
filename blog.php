<?php
/**
 * TIN CÔNG NGHỆ: danh sách bài viết, lọc theo chủ đề, tìm kiếm, phân trang
 */
require __DIR__ . '/includes/init.php';

$q = trim((string) ($_GET['q'] ?? ''));
$topic = trim((string) ($_GET['topic'] ?? ''));
$topics = array_column(db_all("SELECT topic, COUNT(*) AS n FROM posts WHERE status = 'published' GROUP BY topic ORDER BY n DESC"), 'n', 'topic');

$where = "p.status = 'published'";
$params = [];
if ($q !== '') {
    $where .= ' AND (p.title LIKE ? OR p.excerpt LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($topic !== '' && isset($topics[$topic])) {
    $where .= ' AND p.topic = ?';
    $params[] = $topic;
}
$pg = paginate((int) db_value("SELECT COUNT(*) FROM posts p WHERE $where", $params), PER_PAGE_BLOG);
$posts = db_all("SELECT p.*, u.full_name AS author FROM posts p LEFT JOIN users u ON u.id = p.user_id WHERE $where
    ORDER BY p.created_at DESC LIMIT " . PER_PAGE_BLOG . " OFFSET {$pg['offset']}", $params);

$pageTitle = 'Tin công nghệ';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb(['Tin công nghệ']) ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <h1 class="page-title">Tin công nghệ</h1>
        <form class="d-flex gap-2" method="get" role="search">
            <?php if ($topic): ?><input type="hidden" name="topic" value="<?= e($topic) ?>"><?php endif; ?>
            <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm bài viết…" aria-label="Tìm bài viết">
            <button class="btn btn-volt" type="submit">Tìm</button>
        </form>
    </div>
    <nav class="topic-tabs" aria-label="Chủ đề">
        <a class="<?= $topic === '' ? 'is-active' : '' ?>" href="<?= e(query_with(['topic' => null, 'page' => null])) ?>">Tất cả</a>
        <?php foreach ($topics as $t => $n): ?>
            <a class="<?= $topic === $t ? 'is-active' : '' ?>" href="<?= e(query_with(['topic' => $t, 'page' => null])) ?>"><?= e($t) ?> (<?= (int) $n ?>)</a>
        <?php endforeach; ?>
    </nav>
    <?php if ($posts): ?>
        <div class="blog-grid">
            <?php foreach ($posts as $post): ?>
                <a class="blog-card" href="<?= url('post.php?slug=' . urlencode($post['slug'])) ?>">
                    <img src="<?= e(upload_url($post['thumbnail'])) ?>" alt="" loading="lazy" width="1200" height="675">
                    <div>
                        <span><span class="news-topic"><?= e($post['topic']) ?></span></span>
                        <h2><?= e($post['title']) ?></h2>
                        <p><?= e($post['excerpt'] ?: excerpt($post['content'], 160)) ?></p>
                        <small><?= e($post['author'] ?? 'VoltShop') ?> · <?= format_date($post['created_at']) ?> · <?= number_format($post['views'], 0, ',', '.') ?> lượt xem</small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?= pagination_links($pg) ?>
    <?php else: ?>
        <?= render_empty('newspaper', 'Không tìm thấy bài viết', 'Thử từ khóa khác hoặc xem tất cả bài viết.', '<a class="btn btn-volt" href="' . url('blog.php') . '">Xem tất cả</a>') ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
