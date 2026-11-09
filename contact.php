<?php
/**
 * LIÊN HỆ, HỆ THỐNG CỬA HÀNG, CHÍNH SÁCH + đăng ký nhận tin (form ở chân trang)
 */
require __DIR__ . '/includes/init.php';

$user = current_user();
$data = ['full_name' => $user['full_name'] ?? '', 'email' => $user['email'] ?? '', 'phone' => $user['phone'] ?? '', 'subject' => '', 'message' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    if (input('action') === 'subscribe') {
        $email = trim((string) input('email'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (!db_value("SELECT COUNT(*) FROM contacts WHERE email = ? AND subject = 'Đăng ký nhận tin khuyến mãi'", [$email])) {
                db_insert('contacts', ['full_name' => 'Khách đăng ký nhận tin', 'email' => $email, 'subject' => 'Đăng ký nhận tin khuyến mãi', 'message' => 'Đăng ký nhận tin từ chân trang website.']);
            }
            flash('success', 'Đăng ký nhận tin thành công! Mã giảm giá sẽ được gửi tới ' . $email . '.');
        } else {
            flash('danger', 'Email chưa đúng định dạng.');
        }
        redirect(safe_redirect_target($_SERVER['HTTP_REFERER'] ?? ''));
    }
    foreach ($data as $k => $v) {
        $data[$k] = trim((string) input($k));
    }
    if (mb_strlen($data['full_name']) < 2) $errors['full_name'] = 'Vui lòng nhập họ tên.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email chưa đúng định dạng.';
    if ($data['phone'] !== '' && !preg_match('/^(0|\+84)[0-9]{9,10}$/', $data['phone'])) $errors['phone'] = 'Số điện thoại chưa đúng.';
    if (mb_strlen($data['subject']) < 3) $errors['subject'] = 'Vui lòng nhập tiêu đề.';
    if (mb_strlen($data['message']) < 10) $errors['message'] = 'Nội dung cần ít nhất 10 ký tự.';
    if (!$errors) {
        db_insert('contacts', [
            'full_name' => mb_substr($data['full_name'], 0, 100), 'email' => $data['email'], 'phone' => $data['phone'] ?: null,
            'subject' => mb_substr($data['subject'], 0, 200), 'message' => mb_substr($data['message'], 0, 3000),
        ]);
        flash('success', 'Đã gửi liên hệ. VoltShop sẽ phản hồi trong vòng 24 giờ.');
        redirect('contact.php');
    }
}

$pageTitle = 'Liên hệ & cửa hàng';
require __DIR__ . '/includes/header.php';
$fields = [['full_name', 'Họ và tên', 'text', 6], ['email', 'Email', 'email', 6], ['phone', 'Số điện thoại (không bắt buộc)', 'tel', 6], ['subject', 'Tiêu đề', 'text', 6]];
?>
<div class="container">
    <?= render_breadcrumb(['Liên hệ']) ?>
    <h1 class="page-title">Liên hệ VoltShop</h1>
    <div class="row g-3">
        <div class="col-lg-7">
            <form class="panel panel-pad" method="post" novalidate>
                <?= csrf_field() ?>
                <h2 class="panel-title"><i class="bi bi-chat-dots"></i>Gửi câu hỏi cho chúng tôi</h2>
                <div class="row g-3">
                    <?php foreach ($fields as [$name, $label, $type, $col]): ?>
                        <div class="col-md-<?= $col ?>">
                            <label class="form-label" for="<?= $name ?>"><?= e($label) ?></label>
                            <input class="form-control<?= isset($errors[$name]) ? ' is-invalid' : '' ?>" type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= e($data[$name]) ?>">
                            <?php if (isset($errors[$name])): ?><div class="invalid-feedback"><?= e($errors[$name]) ?></div><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-12">
                        <label class="form-label" for="message">Nội dung</label>
                        <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message" rows="5"><?= e($data['message']) ?></textarea>
                        <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= e($errors['message']) ?></div><?php endif; ?>
                    </div>
                </div>
                <button class="btn btn-volt mt-3" type="submit">Gửi liên hệ</button>
            </form>
        </div>
        <div class="col-lg-5 d-grid gap-3 align-content-start">
            <section class="panel panel-pad" id="stores">
                <h2 class="panel-title"><i class="bi bi-shop"></i>Hệ thống cửa hàng</h2>
                <div class="d-grid gap-2">
                    <?php foreach (STORES as $st): [$sName, $sAddr] = array_pad(explode(' - ', $st, 2), 2, ''); ?>
                        <div class="store-card"><i class="bi bi-geo-alt-fill"></i><div><strong><?= e($sName) ?></strong><br><span class="small text-secondary"><?= e($sAddr) ?> · Mở cửa 8:00 – 22:00</span></div></div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-headset"></i>Tổng đài</h2>
                <p class="mb-1">Mua hàng: <a href="tel:<?= e(str_replace(' ', '', HOTLINE)) ?>"><strong><?= e(HOTLINE) ?></strong></a> (miễn phí)</p>
                <p class="mb-1">Kỹ thuật, bảo hành: <a href="tel:<?= e(str_replace(' ', '', HOTLINE_TECH)) ?>"><strong><?= e(HOTLINE_TECH) ?></strong></a></p>
                <p class="mb-0">Email: <a href="mailto:<?= e(SUPPORT_EMAIL) ?>"><?= e(SUPPORT_EMAIL) ?></a></p>
            </section>
        </div>
    </div>
    <section class="mt-4" id="policy">
        <h2 class="page-title fs-4">Chính sách mua hàng</h2>
        <div class="policy-list">
            <details open><summary>Bảo hành &amp; đổi trả</summary><p>Sản phẩm lỗi do nhà sản xuất được 1 đổi 1 trong 30 ngày đầu. Bảo hành chính hãng theo thời gian ghi trên từng sản phẩm tại trung tâm bảo hành ủy quyền hoặc mang tới bất kỳ cửa hàng VoltShop nào.</p></details>
            <details><summary>Giao hàng &amp; lắp đặt</summary><p>Miễn phí giao hàng cho đơn từ <?= format_price(FREE_SHIP_FROM) ?>; đơn nhỏ hơn phí <?= format_price(SHIPPING_FEE) ?>. Giao nhanh 2 giờ nội thành TP.HCM, Hà Nội, Đà Nẵng; các tỉnh khác 1 – 3 ngày. Có thể chọn nhận tại cửa hàng.</p></details>
            <details><summary>Trả góp 0%</summary><p>Áp dụng cho sản phẩm từ 3 triệu đồng, kỳ hạn 3 – 12 tháng qua thẻ tín dụng hoặc công ty tài chính. Dùng bảng tính trả góp trên trang sản phẩm để biết số tiền mỗi tháng.</p></details>
            <details><summary>Bảo mật thông tin</summary><p>Thông tin cá nhân chỉ dùng để xử lý đơn hàng và chăm sóc khách hàng, không chia sẻ cho bên thứ ba. Mật khẩu được mã hóa một chiều.</p></details>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
