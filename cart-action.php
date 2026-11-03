<?php
/**
 * XỬ LÝ GIỎ HÀNG: thêm / sửa số lượng / xóa / áp mã giảm giá
 * Hỗ trợ cả AJAX (trả JSON) và form thường (chuyển hướng lại).
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    redirect('cart.php');
}
verify_csrf();

$action = (string) input('action');
$variantId = (int) input('variant_id');
$qty = max(1, (int) input('qty', 1));
$ok = true;
$message = '';
$back = 'cart.php';

/** Lấy biến thể đang bán */
function sellable_variant(int $id): ?array
{
    return db_one('SELECT v.*, p.name, p.slug FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ? AND p.status = 1', [$id]);
}

switch ($action) {
    case 'add':
        $v = sellable_variant($variantId);
        if (!$v) {
            $ok = false;
            $message = 'Sản phẩm không tồn tại hoặc đã ngừng bán.';
            break;
        }
        $inCart = (int) (cart_raw()[$variantId] ?? 0);
        $want = min($inCart + $qty, CART_MAX_PER_LINE);
        if ((int) $v['stock'] <= 0) {
            $ok = false;
            $message = 'Phiên bản này đã hết hàng.';
        } elseif ($want > (int) $v['stock']) {
            cart_set($variantId, (int) $v['stock']);
            $message = 'Chỉ còn ' . (int) $v['stock'] . ' sản phẩm, đã cập nhật số lượng tối đa trong giỏ.';
        } else {
            cart_set($variantId, $want);
            $label = variant_label($v);
            $message = 'Đã thêm “' . $v['name'] . ($label ? ' (' . $label . ')' : '') . '” vào giỏ hàng.';
        }
        if (input('buy_now') !== '' && $ok) {
            redirect('checkout.php');
        }
        $back = safe_redirect_target($_SERVER['HTTP_REFERER'] ?? '', 'cart.php');
        break;

    case 'update':
        $v = sellable_variant($variantId);
        if ($v && isset(cart_raw()[$variantId])) {
            $new = min((int) input('qty'), (int) $v['stock'], CART_MAX_PER_LINE);
            cart_set($variantId, $new);
            $message = $new < (int) input('qty') ? 'Số lượng vượt tồn kho, đã điều chỉnh.' : 'Đã cập nhật số lượng.';
        }
        break;

    case 'remove':
        cart_set($variantId, 0);
        $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';
        break;

    case 'coupon':
        $code = strtoupper(trim((string) input('code')));
        $cart = cart_details();
        [$discount, $err] = coupon_check(find_coupon($code), $cart['subtotal'], current_user());
        if ($code === '' || $err) {
            $ok = false;
            $message = $code === '' ? 'Vui lòng nhập mã giảm giá.' : $err;
        } else {
            $_SESSION['coupon'] = $code;
            $message = 'Áp dụng mã ' . $code . ' thành công, giảm ' . format_price($discount) . '.';
        }
        break;

    case 'remove_coupon':
        unset($_SESSION['coupon']);
        $message = 'Đã bỏ mã giảm giá.';
        break;

    default:
        $ok = false;
        $message = 'Thao tác không hợp lệ.';
}

if (is_ajax()) {
    json_response(['ok' => $ok, 'message' => $message, 'count' => cart_count()], $ok ? 200 : 422);
}
flash($ok ? 'success' : 'danger', $message);
redirect($back);
