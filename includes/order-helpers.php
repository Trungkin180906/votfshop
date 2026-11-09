<?php
/**
 * Hàm dùng chung cho đơn hàng (trang khách và trang quản trị)
 */

/**
 * Hủy đơn: hoàn tồn kho, hoàn suất Flash Sale, hoàn lượt mã giảm giá, ghi lịch sử.
 * Gọi bên trong try/catch; tự mở transaction.
 */
function cancel_order(array $order, string $reason, ?int $byUserId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $fresh = db_one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$order['id']]);
        if (!$fresh || in_array($fresh['status'], ['completed', 'cancelled'], true)) {
            throw new RuntimeException('Đơn hàng không thể hủy ở trạng thái hiện tại.');
        }
        $items = db_all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
        $touched = [];
        foreach ($items as $it) {
            if ($it['variant_id']) {
                db_query('UPDATE product_variants SET stock = stock + ?, sold = GREATEST(sold - ?, 0) WHERE id = ?', [$it['quantity'], $it['quantity'], $it['variant_id']]);
            }
            if ($it['flash_item_id']) {
                db_query('UPDATE flash_sale_items SET sold = GREATEST(sold - ?, 0) WHERE id = ?', [$it['quantity'], $it['flash_item_id']]);
            }
            if ($it['product_id']) {
                $touched[(int) $it['product_id']] = true;
            }
        }
        foreach (array_keys($touched) as $pid) {
            sync_product_summary($pid);
        }
        if ($fresh['coupon_code']) {
            db_query('UPDATE coupons SET used_count = GREATEST(used_count - 1, 0) WHERE code = ?', [$fresh['coupon_code']]);
        }
        db_query("UPDATE orders SET status = 'cancelled', cancel_reason = ? WHERE id = ?", [mb_substr($reason, 0, 255), $order['id']]);
        db_insert('order_histories', ['order_id' => $order['id'], 'status' => 'cancelled', 'note' => mb_substr('Đã hủy: ' . $reason, 0, 255), 'user_id' => $byUserId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->inTransaction() && $pdo->rollBack();
        throw $ex;
    }
}

/** Dòng thời gian trạng thái đơn hàng */
function render_order_timeline(array $order, array $histories): string
{
    $times = [];
    foreach ($histories as $h) {
        $times[$h['status']] = $h['created_at'];
    }
    $cancelled = $order['status'] === 'cancelled';
    $steps = $cancelled ? ['pending', 'cancelled'] : ['pending', 'confirmed', 'shipping', 'completed'];
    $labels = order_statuses();
    $html = '<ol class="timeline' . ($cancelled ? ' is-cancelled' : '') . '" style="grid-template-columns:repeat(' . count($steps) . ',1fr)">';
    foreach ($steps as $st) {
        $done = isset($times[$st]) || $st === 'pending';
        $html .= '<li class="' . ($done ? 'is-done' : '') . '"><span class="t-ico"><i class="bi bi-' . $labels[$st]['icon'] . '"></i></span>'
            . '<strong>' . e($labels[$st]['label']) . '</strong>' . (isset($times[$st]) ? e(format_date($times[$st], 'H:i d/m')) : '') . '</li>';
    }
    return $html . '</ol>';
}
