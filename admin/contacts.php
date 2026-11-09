<?php
/**
 * ADMIN - TIN NHẮN LIÊN HỆ: xem chi tiết (tự đánh dấu đã đọc), xóa
 */
require __DIR__ . '/includes/init.php';

if (is_post()) {
    verify_csrf();
    $id = (int) input('id');
    if (input('action') === 'delete') {
        db_query('DELETE FROM contacts WHERE id = ?', [$id]);
        flash('success', 'Đã xóa tin nhắn.');
    } elseif (input('action') === 'unread') {
        db_query('UPDATE contacts SET is_read = 0 WHERE id = ?', [$id]);
        flash('success', 'Đã đánh dấu chưa đọc.');
    }
    redirect(admin_url('contacts.php'));
}

$view = (int) ($_GET['view'] ?? 0);
$current = $view ? db_one('SELECT * FROM contacts WHERE id = ?', [$view]) : null;
if ($current && !$current['is_read']) {
    db_query('UPDATE contacts SET is_read = 1 WHERE id = ?', [$view]);
}

$filter = (string) ($_GET['filter'] ?? '');
$whereSql = $filter === 'unread' ? 'WHERE is_read = 0' : '';
$total = (int) db_value("SELECT COUNT(*) FROM contacts $whereSql");
$pg = paginate($total, PER_PAGE_ADMIN);
$contacts = db_all("SELECT * FROM contacts $whereSql ORDER BY created_at DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}");
$unread = (int) db_value('SELECT COUNT(*) FROM contacts WHERE is_read = 0');

$pageTitle = 'Liên hệ';
$activeMenu = 'contacts';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 align-items-start">
    <div class="<?= $current ? 'col-xl-7' : 'col-12' ?>">
        <section class="panel">
            <nav class="status-tabs">
                <a class="<?= $filter === '' ? 'active' : '' ?>" href="<?= admin_url('contacts.php') ?>">Tất cả</a>
                <a class="<?= $filter === 'unread' ? 'active' : '' ?>" href="<?= admin_url('contacts.php?filter=unread') ?>">Chưa đọc <span><?= $unread ?></span></a>
            </nav>
            <div class="table-responsive">
                <table class="table table-admin table-hover">
                    <thead><tr><th>Người gửi</th><th>Chủ đề</th><th>Ngày gửi</th><th class="actions"></th></tr></thead>
                    <tbody>
                    <?php if (!$contacts): ?><tr><td colspan="4" class="empty-row"><i class="bi bi-envelope"></i>Không có tin nhắn.</td></tr><?php endif; ?>
                    <?php foreach ($contacts as $c): ?>
                        <tr class="<?= $current && $current['id'] == $c['id'] ? 'table-active' : '' ?>">
                            <td><div class="cell-user"><div><strong class="<?= $c['is_read'] ? 'fw-normal' : '' ?>"><?= e($c['full_name']) ?></strong><small><?= e($c['email']) ?></small></div></div></td>
                            <td><a class="<?= $c['is_read'] ? 'text-body' : 'fw-semibold' ?> text-decoration-none" href="<?= admin_url('contacts.php?view=' . $c['id'] . ($filter ? '&filter=' . $filter : '')) ?>"><?= $c['is_read'] ? '' : '<i class="bi bi-circle-fill text-warning me-1" style="font-size:.5rem;vertical-align:middle"></i>' ?><?= e($c['subject']) ?></a><br><small class="muted"><?= e(excerpt($c['message'], 70)) ?></small></td>
                            <td class="muted text-nowrap"><?= format_date($c['created_at'], 'd/m H:i') ?></td>
                            <td class="actions"><a class="btn btn-sm btn-light" href="<?= admin_url('contacts.php?view=' . $c['id']) ?>">Đọc</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-foot"><span><?= $total ? "$total tin nhắn" : '' ?></span><?= pagination_links($pg) ?></div>
        </section>
    </div>
    <?php if ($current): ?>
        <div class="col-xl-5">
            <section class="panel side-sticky">
                <div class="panel-head"><h2><?= e($current['subject']) ?></h2><a href="<?= admin_url('contacts.php') ?>" aria-label="Đóng"><i class="bi bi-x-lg"></i></a></div>
                <div class="panel-body">
                    <dl class="info-list mb-3">
                        <dt>Người gửi</dt><dd class="fw-semibold"><?= e($current['full_name']) ?></dd>
                        <dt>Email</dt><dd><?= e($current['email']) ?></dd>
                        <dt>Điện thoại</dt><dd><?= e($current['phone'] ?: 'Không có') ?></dd>
                        <dt>Thời gian</dt><dd><?= format_date($current['created_at'], 'H:i d/m/Y') ?></dd>
                    </dl>
                    <div class="message-box"><?= e($current['message']) ?></div>
                </div>
                <div class="panel-body border-top d-flex flex-wrap gap-2">
                    <a class="btn btn-primary" href="mailto:<?= e($current['email']) ?>?subject=<?= rawurlencode('Re: ' . $current['subject']) ?>"><i class="bi bi-reply"></i> Trả lời qua email</a>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unread"><input type="hidden" name="id" value="<?= $current['id'] ?>"><button class="btn btn-light">Đánh dấu chưa đọc</button></form>
                    <form method="post" data-confirm="Xóa tin nhắn này?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $current['id'] ?>"><button class="btn btn-outline-danger">Xóa</button></form>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
