<?php
/**
 * Phần đầu trang cửa hàng: thanh thông báo, header (logo, danh mục, tìm kiếm, giỏ hàng, tài khoản)
 * Biến tùy chọn: $pageTitle, $metaDescription, $bodyClass
 */
$headerUser = current_user();
$headerCats = get_categories();
$pageTitleFull = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' - ' . SITE_SLOGAN;
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitleFull) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? 'VoltShop - điện thoại, laptop, máy tính bảng, đồng hồ, tai nghe, phụ kiện chính hãng. Flash Sale mỗi ngày, trả góp 0%, giao nhanh 2 giờ.') ?>">
    <meta name="theme-color" content="#1844f5">
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('vendor/fonts/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="visually-hidden-focusable skip-link" href="#main">Bỏ qua, tới nội dung chính</a>

<div class="topstrip">
    <div class="container topstrip-row">
        <div class="ticker" aria-label="Ưu đãi">
            <div class="ticker-track">
                <span><i class="bi bi-lightning-charge-fill"></i>Flash Sale mỗi ngày, giảm đến 25%</span>
                <span><i class="bi bi-truck"></i>Miễn phí giao hàng cho đơn từ <?= short_price(FREE_SHIP_FROM) ?></span>
                <span><i class="bi bi-credit-card"></i>Trả góp 0%, duyệt hồ sơ 15 phút</span>
                <span><i class="bi bi-arrow-repeat"></i>Thu cũ đổi mới, trợ giá đến 3 triệu</span>
                <span aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i>Flash Sale mỗi ngày, giảm đến 25%</span>
                <span aria-hidden="true"><i class="bi bi-truck"></i>Miễn phí giao hàng cho đơn từ <?= short_price(FREE_SHIP_FROM) ?></span>
                <span aria-hidden="true"><i class="bi bi-credit-card"></i>Trả góp 0%, duyệt hồ sơ 15 phút</span>
                <span aria-hidden="true"><i class="bi bi-arrow-repeat"></i>Thu cũ đổi mới, trợ giá đến 3 triệu</span>
            </div>
        </div>
        <nav class="topstrip-links" aria-label="Liên kết nhanh">
            <a href="<?= url('contact.php#stores') ?>"><i class="bi bi-geo-alt"></i>Hệ thống cửa hàng</a>
            <a href="<?= url('blog.php') ?>"><i class="bi bi-newspaper"></i>Tin công nghệ</a>
            <a href="<?= url('contact.php') ?>"><i class="bi bi-headset"></i>Hỗ trợ</a>
        </nav>
    </div>
</div>

<header class="site-header">
    <div class="container header-row">
        <button class="hdr-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#catDrawer" aria-controls="catDrawer" aria-label="Mở danh mục">
            <i class="bi bi-list"></i>
        </button>
        <a class="logo" href="<?= url() ?>" aria-label="<?= e(SITE_NAME) ?> - Trang chủ">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="38" height="38">
            <span class="logo-word">Volt<b>Shop</b></span>
        </a>

        <div class="cat-dd d-none d-lg-block">
            <button class="hdr-btn hdr-cat" type="button" aria-expanded="false" aria-controls="megaMenu" data-mega-toggle>
                <i class="bi bi-grid-3x3-gap-fill"></i><span>Danh mục</span><i class="bi bi-chevron-down small"></i>
            </button>
            <div class="mega" id="megaMenu" hidden>
                <?= render_cat_menu($headerCats) ?>
            </div>
        </div>

        <form class="hdr-search" action="<?= url('products.php') ?>" method="get" role="search" data-search>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Bạn muốn tìm điện thoại, laptop, tai nghe…" aria-label="Tìm sản phẩm" autocomplete="off" maxlength="100">
            <button type="submit" class="visually-hidden">Tìm</button>
            <div class="suggest" data-suggest hidden></div>
        </form>

        <a class="hdr-btn d-none d-xl-flex" href="tel:<?= e(str_replace(' ', '', HOTLINE)) ?>">
            <i class="bi bi-telephone"></i><span class="hdr-btn-text">Gọi mua hàng<b><?= e(HOTLINE) ?></b></span>
        </a>
        <a class="hdr-btn d-none d-lg-flex" href="<?= url('orders.php') ?>">
            <i class="bi bi-box-seam"></i><span class="hdr-btn-text">Tra cứu<b>đơn hàng</b></span>
        </a>
        <a class="hdr-btn hdr-cart" href="<?= url('cart.php') ?>" aria-label="Giỏ hàng">
            <span class="cart-ico"><i class="bi bi-bag"></i><b class="cart-badge" data-cart-count<?= cart_count() ? '' : ' hidden' ?>><?= cart_count() ?></b></span>
            <span class="hdr-btn-text d-none d-md-flex">Giỏ<b>hàng</b></span>
        </a>
        <?php if ($headerUser): ?>
            <div class="dropdown">
                <button class="hdr-btn hdr-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản">
                    <?= render_avatar($headerUser, 34) ?>
                    <span class="hdr-btn-text d-none d-xl-flex">Xin chào<b><?= e(excerpt(preg_replace('/^.*\s/u', '', $headerUser['full_name']), 12)) ?></b></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end account-menu">
                    <li class="account-menu-head"><?= render_avatar($headerUser, 40) ?><span><strong><?= e($headerUser['full_name']) ?></strong><small><?= e($headerUser['email']) ?></small></span></li>
                    <?php if (can_access_admin()): ?>
                        <li><a class="dropdown-item" href="<?= url('admin/') ?>"><i class="bi bi-speedometer2"></i>Trang quản trị</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item" href="<?= url('account.php') ?>"><i class="bi bi-person-badge"></i>Tài khoản của tôi</a></li>
                    <li><a class="dropdown-item" href="<?= url('orders.php') ?>"><i class="bi bi-receipt"></i>Đơn hàng</a></li>
                    <li><a class="dropdown-item" href="<?= url('wishlist.php') ?>"><i class="bi bi-heart"></i>Yêu thích</a></li>
                    <li><a class="dropdown-item" href="<?= url('profile.php') ?>"><i class="bi bi-gear"></i>Hồ sơ &amp; mật khẩu</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= url('logout.php?token=' . csrf_token()) ?>"><i class="bi bi-box-arrow-right"></i>Đăng xuất</a></li>
                </ul>
            </div>
        <?php else: ?>
            <a class="hdr-btn hdr-login" href="<?= url('login.php') ?>">
                <i class="bi bi-person-circle"></i><span class="hdr-btn-text d-none d-md-flex">Đăng<b>nhập</b></span>
            </a>
        <?php endif; ?>
    </div>
</header>

<div class="offcanvas offcanvas-start cat-drawer" tabindex="-1" id="catDrawer" aria-labelledby="catDrawerTitle">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title" id="catDrawerTitle">Danh mục sản phẩm</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
    </div>
    <div class="offcanvas-body">
        <a class="drawer-flash" href="<?= url('flash-sale.php') ?>"><i class="bi bi-lightning-charge-fill"></i>Flash Sale hôm nay</a>
        <?php foreach ($headerCats as $hc): ?>
            <details class="drawer-cat">
                <summary><i class="bi bi-<?= e($hc['icon']) ?>"></i><?= e($hc['name']) ?></summary>
                <div class="drawer-brands">
                    <a href="<?= url('products.php?cat=' . $hc['slug']) ?>">Tất cả <?= e(mb_strtolower($hc['name'])) ?></a>
                    <?php foreach (category_brands((int) $hc['id']) as $hb): ?>
                        <a href="<?= url('products.php?cat=' . $hc['slug'] . '&brand=' . $hb['slug']) ?>"><?= e($hb['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
        <div class="drawer-links">
            <a href="<?= url('blog.php') ?>"><i class="bi bi-newspaper"></i>Tin công nghệ</a>
            <a href="<?= url('compare.php') ?>"><i class="bi bi-arrow-left-right"></i>So sánh sản phẩm</a>
            <a href="<?= url('contact.php') ?>"><i class="bi bi-geo-alt"></i>Cửa hàng &amp; liên hệ</a>
            <a href="tel:<?= e(str_replace(' ', '', HOTLINE)) ?>"><i class="bi bi-telephone"></i>Hotline <?= e(HOTLINE) ?></a>
        </div>
    </div>
</div>

<main id="main" class="site-main">
