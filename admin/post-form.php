<?php
/**
 * ADMIN - VIẾT / SỬA BÀI VIẾT (trình soạn thảo TinyMCE + ảnh đại diện)
 */
require __DIR__ . '/includes/init.php';

$id = (int) ($_GET['id'] ?? 0);
$post = $id ? db_one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
if ($id && !$post) {
    flash('danger', 'Không tìm thấy bài viết.');
    redirect(admin_url('posts.php'));
}
$isEdit = (bool) $post;
$data = $post ?: ['title' => '', 'topic' => 'Tin mới', 'excerpt' => '', 'content' => '', 'status' => 'published', 'thumbnail' => null];
$topics = array_unique(array_merge(['Tin mới', 'Đánh giá', 'So sánh', 'Tư vấn', 'Thủ thuật', 'Hướng dẫn', 'Khuyến mãi'], array_column(db_all('SELECT DISTINCT topic FROM posts'), 'topic')));
$errors = [];

if (is_post()) {
    verify_csrf();
    $data['title'] = trim((string) input('title'));
    $data['excerpt'] = trim((string) input('excerpt'));
    $data['topic'] = mb_substr(trim((string) input('topic')), 0, 50) ?: 'Tin mới';
    $data['content'] = sanitize_html($_POST['content'] ?? '');
    $data['status'] = input('status') === 'draft' ? 'draft' : 'published';

    if (mb_strlen($data['title']) < 5) $errors['title'] = 'Tiêu đề cần ít nhất 5 ký tự.';
    if (mb_strlen(trim(strip_tags($data['content']))) < 20) $errors['content'] = 'Nội dung bài viết còn quá ngắn.';

    $thumb = $data['thumbnail'];
    $files = normalize_files($_FILES['thumbnail'] ?? null);
    if ($files && !$errors) {
        [$path, $err] = upload_image($files[0], 'posts');
        if ($err) {
            $errors['thumbnail'] = $err;
        } else {
            delete_upload($thumb);
            $thumb = $path;
        }
    }

    if (!$errors) {
        $row = [
            'title'     => $data['title'],
            'slug'      => unique_slug('posts', $data['title'], $isEdit ? $id : null),
            'topic'     => $data['topic'],
            'excerpt'   => mb_substr($data['excerpt'] ?: excerpt($data['content'], 200), 0, 500),
            'content'   => $data['content'],
            'status'    => $data['status'],
            'thumbnail' => $thumb,
        ];
        if ($isEdit) {
            db_update('posts', $row, $id);
            flash('success', 'Đã cập nhật bài viết.');
        } else {
            db_insert('posts', $row + ['user_id' => $adminUser['id']]);
            flash('success', $row['status'] === 'draft' ? 'Đã lưu bản nháp.' : 'Đã đăng bài viết.');
        }
        redirect(admin_url('posts.php'));
    }
}

$pageTitle = $isEdit ? 'Sửa bài viết' : 'Viết bài mới';
$activeMenu = 'posts';
$useEditor = true;
$breadcrumb = [['Tin công nghệ', admin_url('posts.php')]];
require __DIR__ . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data" class="form-grid" novalidate>
    <?= csrf_field() ?>
    <section class="panel">
        <div class="panel-body">
            <div class="mb-3">
                <label class="form-label" for="title">Tiêu đề</label>
                <input class="form-control form-control-lg<?= isset($errors['title']) ? ' is-invalid' : '' ?>" id="title" name="title" value="<?= e($data['title']) ?>" required>
                <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="topic">Chủ đề</label>
                <input class="form-control" id="topic" name="topic" value="<?= e($data['topic']) ?>" list="topicList">
                <datalist id="topicList"><?php foreach ($topics as $tp): ?><option value="<?= e($tp) ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="mb-3">
                <label class="form-label" for="excerpt">Tóm tắt</label>
                <textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="500"><?= e($data['excerpt']) ?></textarea>
                <div class="form-text">Để trống thì hệ thống tự lấy đoạn đầu bài viết.</div>
            </div>
            <label class="form-label" for="content">Nội dung</label>
            <textarea class="form-control js-editor" id="content" name="content"><?= e($data['content']) ?></textarea>
            <?php if (isset($errors['content'])): ?><div class="invalid-feedback d-block"><?= e($errors['content']) ?></div><?php endif; ?>
        </div>
    </section>
    <div class="side-sticky">
        <section class="panel">
            <div class="panel-head"><h2>Ảnh đại diện</h2></div>
            <div class="panel-body">
                <?php if ($data['thumbnail']): ?><img class="thumb-wide mb-3" src="<?= e(upload_url($data['thumbnail'])) ?>" alt=""><?php endif; ?>
                <input class="form-control" type="file" name="thumbnail" accept="image/*" data-preview="#thumbPreview" aria-label="Chọn ảnh đại diện">
                <div class="form-text">Tỉ lệ 16:9 hiển thị đẹp nhất.</div>
                <div class="preview-grid wide" id="thumbPreview"></div>
                <?php if (isset($errors['thumbnail'])): ?><div class="invalid-feedback d-block"><?= e($errors['thumbnail']) ?></div><?php endif; ?>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Xuất bản</h2></div>
            <div class="panel-body">
                <div class="form-check mb-2"><input class="form-check-input" type="radio" name="status" id="st-pub" value="published" <?= $data['status'] === 'published' ? 'checked' : '' ?>><label class="form-check-label" for="st-pub">Đăng ngay</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="status" id="st-draft" value="draft" <?= $data['status'] === 'draft' ? 'checked' : '' ?>><label class="form-check-label" for="st-draft">Lưu bản nháp</label></div>
            </div>
            <div class="panel-body border-top d-grid gap-2">
                <button class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Lưu bài viết' ?></button>
                <a class="btn btn-link" href="<?= admin_url('posts.php') ?>">Hủy</a>
            </div>
        </section>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
