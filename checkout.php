<?php
/**
 * THANH TOÁN / ĐẶT HÀNG
 * Dùng TRANSACTION + khóa dòng (SELECT ... FOR UPDATE) cho biến thể, suất Flash Sale và mã giảm giá
 * để không bán vượt tồn kho / vượt số suất khi nhiều người đặt cùng lúc.
 */
require __DIR__ . '/includes/init.php';

$user = require_login();
$cart = cart_details();
if (!$cart['items']) {
    flash('warning', 'Giỏ hàng đang trống.');
    redirect('cart.php');
}

$data = [
    'full_name'       => $user['full_name'],
    'phone'           => $user['phone'] ?? '',
    'email'           => $user['email'],
    'address'         => $user['address'] ?? '',
    'note'            => '',
    'delivery_method' => 'ship',
    'store_name'      => STORES[0],
    'payment_method'  => 'cod',
];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($data as $k => $v) {
        $data[$k] = trim((string) input($k));
    }
    if (mb_strlen($data['full_name']) < 2) $errors['full_name'] = 'Vui lòng nhập họ tên người nhận.';
    if (!preg_match('/^(0|\+84)[0-9]{9,10}$/', str_replace([' ', '.', '-'], '', $data['phone']))) $errors['phone'] = 'Số điện thoại chưa đúng (vd: 0912345678).';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email chưa đúng định dạng.';
    if (!in_array($data['delivery_method'], ['ship', 'store'], true)) $errors['delivery_method'] = 'Chọn hình thức nhận hàng.';
    if ($data['delivery_method'] === 'ship' && mb_strlen($data['address']) < 10) $errors['address'] = 'Vui lòng nhập địa chỉ đầy đủ (số nhà, đường, phường/xã, tỉnh/thành).';
    if ($data['delivery_method'] === 'store' && !in_array($data['store_name'], STORES, true)) $errors['store_name'] = 'Chọn cửa hàng nhận hàng.';
    if (!in_array($data['payment_method'], ['cod', 'bank'], true)) $errors['payment_method'] = 'Chọn phương thức thanh toán.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $subtotal = 0;
            $lines = [];
            foreach ($cart['items'] as $it) {
                // Khóa dòng biến thể để kiểm tra tồn kho chính xác
                $v = db_one('SELECT v.*, p.name, p.status AS product_status FROM product_variants v JOIN products p ON p.id = v.product_id
                    WHERE v.id = ? FOR UPDATE', [$it['variant_id']]);
                if (!$v || (int) $v['product_status'] !== 1 || (int) $v['stock'] < $it['qty']) {
                    throw new RuntimeException('“' . $it['name'] . '” không còn đủ số lượng. Vui lòng kiểm tra lại giỏ hàng.');
                }
                $flashRow = null;
                if ($it['flash']) {
                    $flashRow = db_one('SELECT * FROM flash_sale_items WHERE id = ? FOR UPDATE', [$it['flash']['id']]);
                    if (!$flashRow || (int) $flashRow['sold'] + $it['qty'] > (int) $flashRow['quantity']) {
                        throw new RuntimeException('Suất Flash Sale của “' . $it['name'] . '” vừa hết. Giá trong giỏ đã được cập nhật, vui lòng kiểm tra lại.');
                    }
                }
                $pr = pricing($v, $flashRow);
                $subtotal += $pr['price'] * $it['qty'];
                $lines[] = [
                    'product_id' => (int) $v['product_id'], 'variant_id' => (int) $v['id'], 'flash_item_id' => $flashRow ? (int) $flashRow['id'] : null,
                    'product_name' => $v['name'], 'variant_label' => variant_label($v) ?: null, 'image' => $it['image'],
                    'price' => $pr['price'], 'original_price' => $pr['original'], 'quantity' => $it['qty'],
                ];
            }

            // Mã giảm giá (khóa dòng để không vượt số lượt)
            $discount = 0;
            $couponCode = null;
            if (!empty($_SESSION['coupon'])) {
                $coupon = db_one('SELECT * FROM coupons WHERE code = ? FOR UPDATE', [$_SESSION['coupon']]);
                [$discount, $err] = coupon_check($coupon, $subtotal, $user);
                if ($err) {
                    unset($_SESSION['coupon']);
                    throw new RuntimeException($err . ' Mã đã được gỡ khỏi giỏ hàng.');
                }
                $couponCode = $coupon['code'];
                db_query('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$coupon['id']]);
            }
            $shipping = shipping_fee_for($subtotal, $data['delivery_method']);

            do {
                $code = 'VS' . random_int(100000, 999999);
            } while (db_value('SELECT COUNT(*) FROM orders WHERE code = ?', [$code]));

            $orderId = db_insert('orders', [
                'code'            => $code,
                'user_id'         => $user['id'],
                'full_name'       => $data['full_name'],
                'phone'           => $data['phone'],
                'email'           => $data['email'],
                'address'         => $data['delivery_method'] === 'store' ? 'Nhận tại: ' . $data['store_name'] : $data['address'],
                'delivery_method' => $data['delivery_method'],
                'store_name'      => $data['delivery_method'] === 'store' ? $data['store_name'] : null,
                'note'            => mb_substr($data['note'], 0, 500) ?: null,
                'subtotal'        => $subtotal,
                'discount'        => $discount,
                'coupon_code'     => $couponCode,
                'shipping_fee'    => $shipping,
                'total'           => $subtotal - $discount + $shipping,
                'payment_method'  => $data['payment_method'],
            ]);
            $touched = [];
            foreach ($lines as $line) {
                db_insert('order_items', $line + ['order_id' => $orderId]);
                db_query('UPDATE product_variants SET stock = stock - ?, sold = sold + ? WHERE id = ?', [$line['quantity'], $line['quantity'], $line['variant_id']]);
                if ($line['flash_item_id']) {
                    db_query('UPDATE flash_sale_items SET sold = sold + ? WHERE id = ?', [$line['quantity'], $line['flash_item_id']]);
                }
                $touched[$line['product_id']] = true;
            }
            foreach (array_keys($touched) as $tp) {
                sync_product_summary($tp);
            }
            db_insert('order_histories', ['order_id' => $orderId, 'status' => 'pending', 'note' => 'Đặt hàng thành công', 'user_id' => $user['id']]);

            // Lưu SĐT / địa chỉ cho lần sau nếu hồ sơ còn trống
            if (empty($user['phone']) || (empty($user['address']) && $data['delivery_method'] === 'ship')) {
                db_query("UPDATE users SET phone = COALESCE(NULLIF(phone, ''), ?), address = COALESCE(NULLIF(address, ''), ?) WHERE id = ?",
                    [$data['phone'], $data['delivery_method'] === 'ship' ? $data['address'] : null, $user['id']]);
            }
            $pdo->commit();
            cart_clear();
            redirect('order.php?code=' . $code . '&new=1');
        } catch (RuntimeException $ex) {
            $pdo->inTransaction() && $pdo->rollBack();
            flash('danger', $ex->getMessage());
            redirect('cart.php');
        } catch (Throwable $ex) {
            $pdo->inTransaction() && $pdo->rollBack();
            $errors['general'] = 'Có lỗi khi tạo đơn hàng, vui lòng thử lại.';
        }
    }
}

$shipFeeIfShip = shipping_fee_for($cart['subtotal'], 'ship');
$baseTotal = max(0, $cart['subtotal'] - $cart['discount']);

function fe(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}
function iv(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}

$pageTitle = 'Thông tin đặt hàng';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?= render_breadcrumb([['Giỏ hàng', url('cart.php')], 'Đặt hàng']) ?>
    <h1 class="page-title">Thông tin đặt hàng</h1>
    <ol class="steps" aria-label="Các bước mua hàng">
        <li class="is-done"><b><i class="bi bi-check"></i></b>Giỏ hàng</li>
        <li class="is-current"><b>2</b>Thông tin đặt hàng</li>
        <li><b>3</b>Hoàn tất</li>
    </ol>
    <?php if (isset($errors['general'])): ?><div class="alert alert-danger"><?= e($errors['general']) ?></div><?php endif; ?>

    <form method="post" class="cart-layout" novalidate data-checkout data-fee="<?= $shipFeeIfShip ?>" data-base="<?= $baseTotal ?>">
        <?= csrf_field() ?>
        <div class="d-grid gap-3">
            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-person"></i>Người nhận</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="full_name">Họ và tên</label>
                        <input class="form-control<?= iv($errors, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($data['full_name']) ?>" required autocomplete="name">
                        <?= fe($errors, 'full_name') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Số điện thoại</label>
                        <input class="form-control<?= iv($errors, 'phone') ?>" id="phone" name="phone" value="<?= e($data['phone']) ?>" required autocomplete="tel" inputmode="tel">
                        <?= fe($errors, 'phone') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="email">Email nhận thông báo đơn hàng</label>
                        <input class="form-control<?= iv($errors, 'email') ?>" type="email" id="email" name="email" value="<?= e($data['email']) ?>" required autocomplete="email">
                        <?= fe($errors, 'email') ?>
                    </div>
                </div>
            </section>

            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-truck"></i>Hình thức nhận hàng</h2>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="choice"><input class="form-check-input" type="radio" name="delivery_method" value="ship" <?= $data['delivery_method'] === 'ship' ? 'checked' : '' ?>>
                            <span><strong>Giao hàng tận nơi</strong><small><?= $shipFeeIfShip ? 'Phí ' . format_price($shipFeeIfShip) : 'Miễn phí giao hàng' ?>, nhận trong 2 giờ – 3 ngày</small></span><i class="bi bi-house-door"></i></label>
                    </div>
                    <div class="col-sm-6">
                        <label class="choice"><input class="form-check-input" type="radio" name="delivery_method" value="store" <?= $data['delivery_method'] === 'store' ? 'checked' : '' ?>>
                            <span><strong>Nhận tại cửa hàng</strong><small>Miễn phí, giữ hàng 24 giờ</small></span><i class="bi bi-shop"></i></label>
                    </div>
                </div>
                <div data-ship-fields>
                    <label class="form-label" for="address">Địa chỉ giao hàng</label>
                    <input class="form-control<?= iv($errors, 'address') ?>" id="address" name="address" value="<?= e($data['address']) ?>" autocomplete="street-address" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành">
                    <?= fe($errors, 'address') ?>
                </div>
                <div data-store-fields hidden>
                    <label class="form-label" for="store_name">Chọn cửa hàng</label>
                    <select class="form-select<?= iv($errors, 'store_name') ?>" id="store_name" name="store_name">
                        <?php foreach (STORES as $st): ?><option <?= $data['store_name'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
                    </select>
                    <?= fe($errors, 'store_name') ?>
                </div>
                <label class="form-label mt-3" for="note">Ghi chú <span class="text-secondary fw-normal">(không bắt buộc)</span></label>
                <textarea class="form-control" id="note" name="note" rows="2" maxlength="500" placeholder="Ví dụ: giao giờ hành chính, xuất hóa đơn công ty"><?= e($data['note']) ?></textarea>
            </section>

            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-wallet2"></i>Phương thức thanh toán</h2>
                <div class="d-grid gap-2">
                    <label class="choice"><input class="form-check-input" type="radio" name="payment_method" value="cod" <?= $data['payment_method'] === 'cod' ? 'checked' : '' ?>>
                        <span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Trả tiền mặt hoặc quẹt thẻ khi nhận hàng.</small></span><i class="bi bi-cash-coin"></i></label>
                    <label class="choice"><input class="form-check-input" type="radio" name="payment_method" value="bank" <?= $data['payment_method'] === 'bank' ? 'checked' : '' ?>>
                        <span><strong>Chuyển khoản ngân hàng</strong><small><?= e(BANK_INFO) ?>. Nội dung: mã đơn hàng.</small></span><i class="bi bi-bank"></i></label>
                </div>
            </section>
        </div>

        <aside class="summary">
            <section class="panel panel-pad">
                <h2 class="panel-title"><i class="bi bi-bag-check"></i>Đơn hàng (<?= $cart['count'] ?> sản phẩm)</h2>
                <ul class="summary-items">
                    <?php foreach ($cart['items'] as $it): ?>
                        <li>
                            <img src="<?= e(upload_url($it['image'])) ?>" alt="">
                            <span><?= e($it['name']) ?><small><?= e($it['label']) ?> · SL: <?= (int) $it['qty'] ?></small></span>
                            <strong class="fw-display"><?= format_price($it['line_total']) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="summary-row"><span>Tạm tính</span><span><?= format_price($cart['subtotal']) ?></span></div>
                <?php if ($cart['discount']): ?><div class="summary-row is-discount"><span>Mã <?= e($cart['coupon']['code']) ?></span><span>-<?= format_price($cart['discount']) ?></span></div><?php endif; ?>
                <div class="summary-row"><span>Phí giao hàng</span><span data-ship-fee><?= $shipFeeIfShip ? format_price($shipFeeIfShip) : 'Miễn phí' ?></span></div>
                <div class="summary-row total"><span>Tổng cộng</span><span data-grand-total><?= format_price($baseTotal + $shipFeeIfShip) ?></span></div>
                <button class="btn btn-spark btn-lg w-100 mt-3" type="submit">Đặt hàng</button>
                <p class="small text-secondary text-center mt-2 mb-0">Bấm “Đặt hàng” là bạn đồng ý với điều khoản mua hàng của VoltShop.</p>
            </section>
        </aside>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
