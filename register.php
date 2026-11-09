<?php
/**
 * ĐĂNG KÝ TÀI KHOẢN KHÁCH HÀNG
 */
require __DIR__ . '/includes/init.php';

$redirectTo = (string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '');
if (is_logged_in()) {
    redirect('');
}

$data = ['full_name' => '', 'email' => '', 'phone' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($data as $k => $v) {
        $data[$k] = trim((string) input($k));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($data['full_name']) < 2) $errors['full_name'] = 'Vui lòng nhập họ tên.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email chưa đúng định dạng.';
    } elseif (db_value('SELECT COUNT(*) FROM users WHERE email = ?', [$data['email']])) {
        $errors['email'] = 'Email này đã được đăng ký.';
    }
    if ($data['phone'] !== '' && !preg_match('/^(0|\+84)[0-9]{9,10}$/', $data['phone'])) $errors['phone'] = 'Số điện thoại chưa đúng.';
    if (strlen($password) < 6) $errors['password'] = 'Mật khẩu cần ít nhất 6 ký tự.';
    if ($password !== $confirm) $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
    if (empty($_POST['agree'])) $errors['agree'] = 'Bạn cần đồng ý với điều khoản sử dụng.';

    if (!$errors) {
        $id = db_insert('users', [
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?: null,
            'password'  => password_hash($password, PASSWORD_DEFAULT), // mã hóa một chiều (bcrypt)
            'role'      => 'customer',
        ]);
        login_user(['id' => $id]);
        flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với VoltShop! Dùng mã CHAOBANMOI để giảm 100.000đ cho đơn đầu tiên.');
        redirect(safe_redirect_target($redirectTo, ''));
    }
}

$pageTitle = 'Đăng ký';
require __DIR__ . '/includes/header.php';
$fields = [
    ['full_name', 'Họ và tên', 'text', 'name'],
    ['email', 'Email', 'email', 'email'],
    ['phone', 'Số điện thoại (không bắt buộc)', 'tel', 'tel'],
];
?>
<div class="container auth-wrap">
    <div class="auth-card">
        <?php require __DIR__ . '/includes/auth-side.php'; ?>
        <div class="auth-form">
            <h1>Tạo tài khoản</h1>
            <p class="lead-sm">Nhận ngay mã giảm 100.000đ cho đơn hàng đầu tiên.</p>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
                <?php foreach ($fields as [$name, $label, $type, $auto]): ?>
                    <div class="mb-3">
                        <label class="form-label" for="<?= $name ?>"><?= e($label) ?></label>
                        <input class="form-control<?= isset($errors[$name]) ? ' is-invalid' : '' ?>" type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e($data[$name]) ?>" autocomplete="<?= $auto ?>" <?= $name !== 'phone' ? 'required' : '' ?>>
                        <?php if (isset($errors[$name])): ?><div class="invalid-feedback"><?= e($errors[$name]) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Mật khẩu</label>
                        <div class="password-field">
                            <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" required autocomplete="new-password" minlength="6">
                            <button class="password-toggle" type="button" aria-label="Hiện mật khẩu"><i class="bi bi-eye"></i></button>
                        </div>
                        <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirm">Nhập lại mật khẩu</label>
                        <input class="form-control<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
                        <?php if (isset($errors['password_confirm'])): ?><div class="invalid-feedback"><?= e($errors['password_confirm']) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input<?= isset($errors['agree']) ? ' is-invalid' : '' ?>" type="checkbox" id="agree" name="agree" value="1" <?= !empty($_POST['agree']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="agree">Tôi đồng ý với điều khoản sử dụng và chính sách bảo mật của VoltShop</label>
                    <?php if (isset($errors['agree'])): ?><div class="invalid-feedback"><?= e($errors['agree']) ?></div><?php endif; ?>
                </div>
                <button class="btn btn-volt btn-lg w-100" type="submit">Đăng ký</button>
            </form>
            <p class="text-center mt-3 mb-0">Đã có tài khoản? <a href="<?= url('login.php' . ($redirectTo ? '?redirect=' . urlencode($redirectTo) : '')) ?>">Đăng nhập</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
