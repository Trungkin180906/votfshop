<?php
/**
 * ĐĂNG NHẬP (dùng chung cho khách hàng, nhân viên và quản trị viên)
 * Khóa 60 giây sau 5 lần nhập sai để chống dò mật khẩu.
 */
require __DIR__ . '/includes/init.php';

$redirectTo = (string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '');
if (is_logged_in()) {
    redirect(safe_redirect_target($redirectTo, can_access_admin() ? 'admin/' : ''));
}

$email = '';
$error = '';
$lockUntil = $_SESSION['login_lock_until'] ?? 0;

if (is_post()) {
    verify_csrf();
    $email = trim((string) input('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($lockUntil > time()) {
        $error = 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . ($lockUntil - time()) . ' giây.';
    } elseif ($email === '' || $password === '') {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);
        if ($user && password_verify($password, $user['password'])) {
            if ((int) $user['status'] !== 1) {
                $error = 'Tài khoản của bạn đang bị khóa. Vui lòng liên hệ hotline ' . HOTLINE . '.';
            } else {
                unset($_SESSION['login_fail'], $_SESSION['login_lock_until']);
                login_user($user);
                flash('success', 'Xin chào ' . $user['full_name'] . '!');
                $default = in_array($user['role'], ['admin', 'staff'], true) ? 'admin/' : '';
                redirect(safe_redirect_target($redirectTo, $default));
            }
        } else {
            $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
            if ($_SESSION['login_fail'] >= 5) {
                $_SESSION['login_lock_until'] = time() + 60;
                $_SESSION['login_fail'] = 0;
            }
            $error = 'Email hoặc mật khẩu không đúng.';
        }
    }
}

$pageTitle = 'Đăng nhập';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
    <div class="auth-card">
        <?php require __DIR__ . '/includes/auth-side.php'; ?>
        <div class="auth-form">
            <h1>Đăng nhập</h1>
            <p class="lead-sm">Chào mừng bạn quay lại VoltShop.</p>
            <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <div class="password-field">
                        <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
                        <button class="password-toggle" type="button" aria-label="Hiện mật khẩu"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-volt btn-lg w-100" type="submit">Đăng nhập</button>
            </form>
            <p class="text-center mt-3 mb-0">Chưa có tài khoản? <a href="<?= url('register.php' . ($redirectTo ? '?redirect=' . urlencode($redirectTo) : '')) ?>">Đăng ký ngay</a></p>
            <?php if (SHOW_DEMO_ACCOUNTS): ?>
                <div class="demo-accounts">
                    <p>Tài khoản dùng thử (bấm để đăng nhập nhanh)</p>
                    <button type="button" data-demo-email="admin@voltshop.vn" data-demo-pass="admin123"><span>Quản trị viên</span><code>admin@voltshop.vn / admin123</code></button>
                    <button type="button" data-demo-email="nhanvien@voltshop.vn" data-demo-pass="staff123"><span>Nhân viên</span><code>nhanvien@voltshop.vn / staff123</code></button>
                    <button type="button" data-demo-email="khach@voltshop.vn" data-demo-pass="123456"><span>Khách hàng</span><code>khach@voltshop.vn / 123456</code></button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
