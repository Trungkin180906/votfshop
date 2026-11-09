<?php
/** Menu khu vực tài khoản. Biến: $accountActive */
$navUser = current_user();
$accountActive = $accountActive ?? '';
$navItems = [
    'overview' => ['account.php', 'person-badge', 'Tổng quan'],
    'orders'   => ['orders.php', 'receipt', 'Đơn hàng'],
    'wishlist' => ['wishlist.php', 'heart', 'Yêu thích'],
    'profile'  => ['profile.php', 'gear', 'Hồ sơ & mật khẩu'],
];
?>
<nav class="panel account-nav" aria-label="Tài khoản">
    <div class="account-nav-user"><?= render_avatar($navUser, 46) ?><span><strong><?= e($navUser['full_name']) ?></strong><small><?= e($navUser['email']) ?></small></span></div>
    <?php foreach ($navItems as $key => [$href, $icon, $label]): ?>
        <a class="<?= $accountActive === $key ? 'is-active' : '' ?>" href="<?= url($href) ?>" <?= $accountActive === $key ? 'aria-current="page"' : '' ?>><i class="bi bi-<?= $icon ?>"></i><?= e($label) ?></a>
    <?php endforeach; ?>
    <?php if (can_access_admin()): ?><a href="<?= url('admin/') ?>"><i class="bi bi-speedometer2"></i>Trang quản trị</a><?php endif; ?>
    <a href="<?= url('logout.php?token=' . csrf_token()) ?>"><i class="bi bi-box-arrow-right"></i>Đăng xuất</a>
</nav>
