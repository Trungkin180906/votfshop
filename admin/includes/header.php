<?php
/**
 * Bố cục trang quản trị: sidebar + thanh trên cùng.
 * Biến: $pageTitle, $activeMenu, $pageActions (HTML nút bên phải tiêu đề)
 */
$pendingOrders = (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$unreadContacts = (int) db_value('SELECT COUNT(*) FROM contacts WHERE is_read = 0');
$lowStock = (int) db_value('SELECT COUNT(*) FROM products WHERE status = 1 AND stock <= 5');
$hiddenReviews = (int) db_value('SELECT COUNT(*) FROM reviews WHERE status = 0');
$menu = [
    'Tổng quan' => [
        ['dashboard', 'index.php', 'speedometer2', 'Bảng điều khiển', 0],
    ],
    'Bán hàng' => [
        ['orders', 'orders.php', 'receipt', 'Đơn hàng', $pendingOrders],
        ['products', 'products.php', 'phone', 'Sản phẩm', $lowStock],
        ['categories', 'categories.php', 'grid', 'Danh mục', 0],
        ['brands', 'brands.php', 'award', 'Thương hiệu', 0],
        ['reviews', 'reviews.php', 'star', 'Đánh giá', $hiddenReviews],
    ],
    'Khuyến mãi' => [
        ['flash', 'flash-sales.php', 'lightning-charge', 'Flash Sale', 0],
        ['coupons', 'coupons.php', 'ticket-perforated', 'Mã giảm giá', 0],
        ['banners', 'banners.php', 'images', 'Banner', 0],
    ],
    'Nội dung' => [
        ['posts', 'posts.php', 'newspaper', 'Tin công nghệ', 0],
        ['contacts', 'contacts.php', 'envelope', 'Liên hệ', $unreadContacts],
    ],
];
if (has_role('admin')) {
    $menu['Hệ thống'] = [['users', 'users.php', 'people', 'Tài khoản', 0]];
}
$activeMenu = $activeMenu ?? '';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Quản trị') . ' | Quản trị ' . SITE_NAME) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin">
<a class="visually-hidden-focusable skip-link" href="#adminMain">Bỏ qua, tới nội dung chính</a>

<aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-label="Menu quản trị">
    <div class="sidebar-brand">
        <a href="<?= admin_url() ?>"><img src="<?= asset('img/logo.svg') ?>" alt="" width="34" height="34"><span>Volt<b>Shop</b></span></a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Đóng"></button>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($menu as $menuGroup => $menuItems): ?>
            <p class="sidebar-group"><?= e($menuGroup) ?></p>
            <?php foreach ($menuItems as [$menuKey, $menuHref, $menuIcon, $menuLabel, $menuBadge]): ?>
                <a class="<?= $activeMenu === $menuKey ? 'active' : '' ?>" href="<?= admin_url($menuHref) ?>" <?= $activeMenu === $menuKey ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $menuIcon ?>"></i><span><?= e($menuLabel) ?></span>
                    <?php if ($menuBadge): ?><span class="sidebar-badge"><?= $menuBadge ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
        <a href="<?= url() ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>Xem website</span></a>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Mở menu"><i class="bi bi-list fs-4"></i></button>
        <form class="topbar-search d-none d-md-flex" action="<?= admin_url('orders.php') ?>" method="get" role="search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" placeholder="Tìm đơn theo mã, tên, SĐT…" aria-label="Tìm đơn hàng">
        </form>
        <div class="dropdown ms-auto">
            <button class="topbar-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?= render_avatar($adminUser, 34) ?>
                <span class="d-none d-sm-block text-start">
                    <strong><?= e($adminUser['full_name']) ?></strong>
                    <small><?= e(role_labels()[$adminUser['role']]) ?></small>
                </span>
                <i class="bi bi-chevron-down small"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-person"></i> Hồ sơ của tôi</a></li>
                <li><a class="dropdown-item" href="<?= url() ?>"><i class="bi bi-shop"></i> Về trang cửa hàng</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= url('logout.php?token=' . csrf_token()) ?>"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
            </ul>
        </div>
    </header>

    <main class="admin-content" id="adminMain">
        <div class="admin-page-head">
            <div>
                <?php if (!empty($breadcrumb)): ?>
                    <nav aria-label="breadcrumb"><ol class="breadcrumb">
                        <?php foreach ($breadcrumb as [$crumbLabel, $crumbHref]): ?>
                            <li class="breadcrumb-item"><a href="<?= e($crumbHref) ?>"><?= e($crumbLabel) ?></a></li>
                        <?php endforeach; ?>
                        <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
                    </ol></nav>
                <?php endif; ?>
                <h1><?= e($pageTitle ?? '') ?></h1>
            </div>
            <?php if (!empty($pageActions)): ?><div class="d-flex flex-wrap gap-2"><?= $pageActions ?></div><?php endif; ?>
        </div>
