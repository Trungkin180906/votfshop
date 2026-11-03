<?php
/**
 * HỒ SƠ CÁ NHÂN: sửa thông tin, đổi ảnh đại diện (upload), đổi mật khẩu
 */
require __DIR__ . '/includes/init.php';

$user = require_login();
$data = ['full_name' => $user['full_name'], 'phone' => $user['phone'] ?? '', 'address' => $user['address'] ?? ''];
$errors = [];
$pwErrors = [];

if (is_post()) {
    verify_csrf();
    if (input('action') === 'profile') {
        foreach ($data as $k => $v) {
            $data[$k] = trim((string) input($k));
        }
        if (mb_strlen($data['full_name']) < 2) $errors['full_name'] = 'Vui lòng nhập họ tên.';
        if ($data['phone'] !== '' && !preg_match('/^(0|\+84)[0-9]{9,10}$/', $data['phone'])) $errors['phone'] = 'Số điện thoại chưa đúng.';
        $avatar = null;
        $files = normalize_files($_FILES['avatar'] ?? null);
        if (!$errors && $files) {
            [$avatar, $err] = upload_image($files[0], 'avatars');
            if ($err) $errors['avatar'] = $err;
        }
        if (!$errors) {
            $row = ['full_name' => $data['full_name'], 'phone' => $data['phone'] ?: null, 'address' => $data['address'] ?: null];
            if ($avatar) {
                delete_upload($user['avatar']);
                $row['avatar'] = $avatar;
            }
            db_update('users', $row, (int) $user['id']);
            flash('success', 'Đã cập nhật hồ sơ.');
            redirect('profile.php');
        }
    } elseif (input('action') === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $hash = db_value('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify($current, $hash)) $pwErrors['current_password'] = 'Mật khẩu hiện tại không đúng.';
        if (strlen($new) < 6) $pwErrors['new_password'] = 'Mật khẩu mới cần ít nhất 6 ký tự.';
        if ($new !== $confirm) $pwErrors['confirm_password'] = 'Mật khẩu nhập lại không khớp.';
        if (!$pwErrors) {
            db_update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], (int) $user['id']);
            session_regenerate_id(true);
            flash('success', 'Đã đổi mật khẩu.');
            redirect('profile.php');
        }
    }
}

function pf_err(array $errs, string $k): string
{
    return isset($errs[$k]) ? '<div class="invalid-feedback d-block">' . e($errs[$k]) . '</div>' : '';
}

$pageTitle = 'Hồ sơ & mật khẩu';
$accountActive = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([['Tài khoản', url('account.php')], 'Hồ sơ']) ?>
    <div class="account-layout">
        <?php require __DIR__ . '/includes/account-nav.php'; ?>
        <div class="d-grid gap-3">
            <form class="panel panel-pad" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <h1 class="panel-title fs-5"><i class="bi bi-person"></i>Thông tin cá nhân</h1>
                <div class="avatar-upload mb-3">
                    <span data-avatar-preview><?= render_avatar($user, 72) ?></span>
                    <div>
                        <label class="btn btn-outline-volt btn-sm" for="avatar"><i class="bi bi-camera me-1"></i>Đổi ảnh đại diện</label>
                        <input class="visually-hidden" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input>
                        <div class="form-text">JPG, PNG, WEBP tối đa <?= round(UPLOAD_MAX_SIZE / 1048576) ?>MB.</div>
                        <?= pf_err($errors, 'avatar') ?>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="full_name">Họ và tên</label><input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($data['full_name']) ?>" required><?= pf_err($errors, 'full_name') ?></div>
                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= e($user['email']) ?>" disabled></div>
                    <div class="col-md-6"><label class="form-label" for="phone">Số điện thoại</label><input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($data['phone']) ?>" inputmode="tel"><?= pf_err($errors, 'phone') ?></div>
                    <div class="col-12"><label class="form-label" for="address">Địa chỉ giao hàng mặc định</label><input class="form-control" id="address" name="address" value="<?= e($data['address']) ?>"></div>
                </div>
                <button class="btn btn-volt mt-3" type="submit">Lưu thay đổi</button>
            </form>
            <form class="panel panel-pad" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <h2 class="panel-title fs-5"><i class="bi bi-shield-lock"></i>Đổi mật khẩu</h2>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label" for="current_password">Mật khẩu hiện tại</label><input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password"><?= pf_err($pwErrors, 'current_password') ?></div>
                    <div class="col-md-4"><label class="form-label" for="new_password">Mật khẩu mới</label><input class="form-control" type="password" id="new_password" name="new_password" autocomplete="new-password"><?= pf_err($pwErrors, 'new_password') ?></div>
                    <div class="col-md-4"><label class="form-label" for="confirm_password">Nhập lại mật khẩu mới</label><input class="form-control" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"><?= pf_err($pwErrors, 'confirm_password') ?></div>
                </div>
                <button class="btn btn-volt mt-3" type="submit">Đổi mật khẩu</button>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
