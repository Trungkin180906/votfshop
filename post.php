<?php
/**
 * CHI TIẾT BÀI VIẾT
 */
require __DIR__ . '/includes/init.php';

$post = db_one("SELECT p.*, u.full_name AS author FROM posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.slug = ? AND p.status = 'published'", [(string) ($_GET['slug'] ?? '')]);
if (!$post) {
    not_found('Bài viết không tồn tại hoặc đã bị gỡ.');
}
if (empty($_SESSION['read'][$post['id']])) {
    db_query('UPDATE posts SET views = views + 1 WHERE id = ?', [$post['id']]);
    $_SESSION['read'][$post['id']] = 1;
}
$latest = db_all("SELECT title, slug, thumbnail FROM posts WHERE status = 'published' AND id <> ? ORDER BY created_at DESC LIMIT 5", [$post['id']]);
$hot = get_products('p.is_hot = 1', [], 'p.sold DESC', 4);

$pageTitle = $post['title'];
$metaDescription = $post['excerpt'];
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([['Tin công nghệ', url('blog.php')], excerpt($post['title'], 60)]) ?>
    <div class="post-wrap">
        <article class="panel post-article">
            <?php if ($post['thumbnail']): ?><img class="post-cover" src="<?= e(upload_url($post['thumbnail'])) ?>" alt="" width="1200" height="675"><?php endif; ?>
            <div class="post-body">
                <a class="news-topic" href="<?= url('blog.php?topic=' . urlencode($post['topic'])) ?>"><?= e($post['topic']) ?></a>
                <h1 class="mt-2"><?= e($post['title']) ?></h1>
                <div class="post-meta"><span><i class="bi bi-person"></i> <?= e($post['author'] ?? 'VoltShop') ?></span><span><i class="bi bi-calendar3"></i> <?= format_date($post['created_at'], 'd/m/Y') ?></span><span><i class="bi bi-eye"></i> <?= number_format($post['views'], 0, ',', '.') ?> lượt xem</span></div>
                <?php if ($post['excerpt']): ?><p class="lead fs-6 fw-semibold"><?= e($post['excerpt']) ?></p><?php endif; ?>
                <div class="prose"><?= $post['content'] ?></div>
            </div>
        </article>
        <aside class="d-grid gap-3">
            <section class="panel panel-pad side-list">
                <h2 class="panel-title"><i class="bi bi-newspaper"></i>Bài viết mới</h2>
                <?php foreach ($latest as $l): ?>
                    <a href="<?= url('post.php?slug=' . urlencode($l['slug'])) ?>"><img src="<?= e(upload_url($l['thumbnail'])) ?>" alt="" loading="lazy"><span><?= e($l['title']) ?></span></a>
                <?php endforeach; ?>
            </section>
            <?php if ($hot): ?>
                <section>
                    <h2 class="panel-title"><i class="bi bi-fire"></i>Sản phẩm đang hot</h2>
                    <div class="grid-products" style="grid-template-columns:repeat(2,minmax(0,1fr))"><?php foreach ($hot as $p): ?><?= render_product_card($p, ['compact' => true]) ?><?php endforeach; ?></div>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
