<?php
/** Phần cuối trang cửa hàng */
$compareProducts = get_products_by_ids(compare_ids());
?>
</main>

<section class="trust-bar" aria-label="Cam kết của VoltShop">
    <div class="container trust-grid">
        <div><i class="bi bi-patch-check-fill"></i><span><strong>Chính hãng 100%</strong>Nhập khẩu, bảo hành chính hãng</span></div>
        <div><i class="bi bi-truck"></i><span><strong>Giao nhanh 2 giờ</strong>Miễn phí cho đơn từ <?= short_price(FREE_SHIP_FROM) ?></span></div>
        <div><i class="bi bi-arrow-repeat"></i><span><strong>1 đổi 1 trong 30 ngày</strong>Nếu lỗi do nhà sản xuất</span></div>
        <div><i class="bi bi-credit-card-2-front"></i><span><strong>Trả góp 0%</strong>Duyệt hồ sơ chỉ 15 phút</span></div>
    </div>
</section>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="logo logo-footer" href="<?= url() ?>"><img src="<?= asset('img/logo.svg') ?>" alt="" width="36" height="36"><span class="logo-word">Volt<b>Shop</b></span></a>
                <p><?= e(SITE_SLOGAN) ?>. Hệ thống bán lẻ điện thoại, laptop, thiết bị công nghệ chính hãng.</p>
                <ul class="footer-contact">
                    <li><i class="bi bi-telephone"></i>Mua hàng: <a href="tel:<?= e(str_replace(' ', '', HOTLINE)) ?>"><?= e(HOTLINE) ?></a> (8:00 – 22:00)</li>
                    <li><i class="bi bi-tools"></i>Kỹ thuật: <a href="tel:<?= e(str_replace(' ', '', HOTLINE_TECH)) ?>"><?= e(HOTLINE_TECH) ?></a></li>
                    <li><i class="bi bi-envelope"></i><a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></li>
                </ul>
            </div>
            <div>
                <h2>Danh mục</h2>
                <ul>
                    <?php foreach (array_slice(get_categories(), 0, 8) as $fc): ?>
                        <li><a href="<?= url('products.php?cat=' . $fc['slug']) ?>"><?= e($fc['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h2>Chính sách</h2>
                <ul>
                    <li><a href="<?= url('contact.php#policy') ?>">Bảo hành &amp; đổi trả</a></li>
                    <li><a href="<?= url('post.php?slug=huong-dan-mua-tra-gop-0-tai-voltshop-chi-voi-3-buoc') ?>">Hướng dẫn trả góp 0%</a></li>
                    <li><a href="<?= url('contact.php#policy') ?>">Giao hàng &amp; lắp đặt</a></li>
                    <li><a href="<?= url('contact.php#policy') ?>">Bảo mật thông tin</a></li>
                    <li><a href="<?= url('flash-sale.php') ?>">Flash Sale hôm nay</a></li>
                </ul>
            </div>
            <div>
                <h2>Nhận tin khuyến mãi</h2>
                <p>Đăng ký để nhận mã giảm giá và lịch Flash Sale sớm nhất.</p>
                <form class="newsletter" method="post" action="<?= url('contact.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="subscribe">
                    <label class="visually-hidden" for="nlEmail">Email của bạn</label>
                    <input id="nlEmail" type="email" name="email" placeholder="Email của bạn" required>
                    <button type="submit">Đăng ký</button>
                </form>
                <div class="pay-methods" aria-label="Phương thức thanh toán">
                    <span>COD</span><span>Chuyển khoản</span><span>Thẻ ATM</span><span>Visa / Master</span><span>Trả góp</span>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Bài tập nhóm môn Lập trình Web – dữ liệu sản phẩm chỉ dùng minh họa.</span>
            <span>Hình ảnh sản phẩm là hình minh họa.</span>
        </div>
    </div>
</footer>

<div class="compare-bar" data-compare-bar<?= $compareProducts ? '' : ' hidden' ?>>
    <?= render_compare_bar($compareProducts) ?>
</div>

<nav class="mobile-nav d-lg-none" aria-label="Điều hướng nhanh">
    <a href="<?= url() ?>"><i class="bi bi-house"></i>Trang chủ</a>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#catDrawer"><i class="bi bi-grid"></i>Danh mục</button>
    <a href="<?= url('flash-sale.php') ?>" class="is-flash"><i class="bi bi-lightning-charge-fill"></i>Flash Sale</a>
    <a href="<?= url('cart.php') ?>"><i class="bi bi-bag"></i>Giỏ hàng</a>
    <a href="<?= url(is_logged_in() ? 'account.php' : 'login.php') ?>"><i class="bi bi-person"></i>Tài khoản</a>
</nav>

<button class="to-top" type="button" data-to-top aria-label="Lên đầu trang" hidden><i class="bi bi-arrow-up"></i></button>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body p-4 text-center">
                <div class="confirm-ico"><i class="bi bi-question-lg"></i></div>
                <p class="mb-0" data-confirm-text>Bạn chắc chắn?</p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Không</button>
                <button type="button" class="btn btn-volt" data-confirm-ok>Đồng ý</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastArea" aria-live="polite">
    <?php foreach (get_flashes() as $f): ?>
        <div class="toast align-items-center toast-<?= e($f['type']) ?> border-0" role="status" data-flash>
            <div class="d-flex">
                <div class="toast-body"><?= e($f['message']) ?></div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>window.APP = { base: <?= json_encode(BASE_URL) ?>, csrf: <?= json_encode(csrf_token()) ?>, loggedIn: <?= is_logged_in() ? 'true' : 'false' ?> };</script>
<script src="<?= asset('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
