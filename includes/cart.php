<?php
/**
 * GIỎ HÀNG lưu trong SESSION: $_SESSION['cart'] = [variant_id => số lượng]
 * Mã giảm giá đang áp dụng: $_SESSION['coupon'] = 'CODE'
 */

const CART_MAX_PER_LINE = 10;

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return (int) array_sum(cart_raw());
}

function cart_set(int $variantId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$variantId]);
    } else {
        $_SESSION['cart'][$variantId] = min($qty, CART_MAX_PER_LINE);
    }
}

function cart_add(int $variantId, int $qty = 1): void
{
    cart_set($variantId, (cart_raw()[$variantId] ?? 0) + $qty);
}

function cart_clear(): void
{
    unset($_SESSION['cart'], $_SESSION['coupon']);
}

/**
 * Chi tiết giỏ hàng tính lại từ CSDL (KHÔNG tin giá từ trình duyệt):
 *  - bỏ sản phẩm đã ẩn / biến thể đã xóa, giảm số lượng nếu vượt tồn kho
 *  - áp giá Flash Sale khi còn đủ suất
 *  - áp mã giảm giá, tính phí giao hàng
 */
function cart_details(string $delivery = 'ship'): array
{
    $raw = cart_raw();
    $res = ['items' => [], 'subtotal' => 0, 'original_total' => 0, 'discount' => 0, 'shipping' => 0, 'total' => 0, 'count' => 0,
        'coupon' => null, 'coupon_error' => null, 'adjusted' => false];
    if ($raw) {
        $ids = array_map('intval', array_keys($raw));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = db_all("SELECT v.*, p.id AS product_id, p.name, p.slug, p.status AS product_status, c.slug AS category_slug,
                (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order, pi.id LIMIT 1) AS image
            FROM product_variants v JOIN products p ON p.id = v.product_id JOIN categories c ON c.id = p.category_id
            WHERE v.id IN ($in)", $ids);
        $found = [];
        foreach ($rows as $v) {
            $vid = (int) $v['id'];
            $found[$vid] = true;
            if ((int) $v['product_status'] !== 1) {
                cart_set($vid, 0);
                $res['adjusted'] = true;
                continue;
            }
            $qty = (int) $raw[$vid];
            if ($qty > (int) $v['stock']) {
                $qty = max(0, (int) $v['stock']);
                cart_set($vid, $qty);
                $res['adjusted'] = true;
                if ($qty === 0) {
                    continue;
                }
            }
            $flash = flash_item((int) $v['product_id']);
            $flashLost = false;
            if ($flash && $flash['remaining'] < $qty) {
                $flash = null;          // không đủ suất Flash Sale cho số lượng này -> tính giá thường
                $flashLost = true;
            }
            $pr = pricing($v, $flash);
            $res['items'][] = $v + [
                'variant_id' => $vid, 'qty' => $qty, 'label' => variant_label($v), 'unit_price' => $pr['price'],
                'original' => $pr['original'], 'line_total' => $pr['price'] * $qty, 'flash' => $flash, 'flash_lost' => $flashLost,
            ];
            $res['subtotal'] += $pr['price'] * $qty;
            $res['original_total'] += $pr['original'] * $qty;
            $res['count'] += $qty;
        }
        foreach ($ids as $id) {
            if (!isset($found[$id])) {
                cart_set($id, 0);
                $res['adjusted'] = true;
            }
        }
    }

    if (!empty($_SESSION['coupon']) && $res['items']) {
        $coupon = find_coupon($_SESSION['coupon']);
        [$discount, $err] = coupon_check($coupon, $res['subtotal'], current_user());
        if ($err) {
            $res['coupon_error'] = $err;
        } else {
            $res['coupon'] = $coupon;
            $res['discount'] = $discount;
        }
    }
    $res['shipping'] = shipping_fee_for($res['subtotal'], $delivery);
    $res['total'] = max(0, $res['subtotal'] - $res['discount']) + $res['shipping'];
    return $res;
}
