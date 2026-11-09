<?php
/**
 * Khởi tạo cho mọi trang quản trị: chỉ admin và nhân viên được vào.
 */
require_once __DIR__ . '/../../includes/init.php';

$adminUser = require_role('admin', 'staff');

/** URL trong khu vực admin */
function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

/** Chỉ admin mới được làm (dùng cho các thao tác nhạy cảm) */
function require_admin_only(): void
{
    if (!has_role('admin')) {
        flash('danger', 'Chỉ quản trị viên mới có quyền thực hiện thao tác này.');
        redirect(admin_url());
    }
}

/** Nhãn trạng thái Hiển thị / Ẩn */
function admin_status_pill(bool $on, string $onText = 'Hiển thị', string $offText = 'Đang ẩn'): string
{
    return $on
        ? '<span class="pill pill-on"><i class="bi bi-circle-fill"></i>' . e($onText) . '</span>'
        : '<span class="pill pill-off"><i class="bi bi-circle"></i>' . e($offText) . '</span>';
}

/** Nút xóa có hỏi xác nhận (gửi POST kèm CSRF) */
function admin_delete_button(string $action, int $id, string $confirm, string $label = ''): string
{
    return '<form method="post" action="' . e($action) . '" class="d-inline" data-confirm="' . e($confirm) . '">'
        . csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn btn-icon btn-icon-danger" title="Xóa" aria-label="Xóa"><i class="bi bi-trash3"></i></button>' . e($label) . '</form>';
}
