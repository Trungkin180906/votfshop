<?php
/**
 * Xác thực & phân quyền.
 *  - admin    : toàn quyền, kể cả quản lý tài khoản
 *  - staff    : nhân viên, quản lý sản phẩm / đơn hàng / bài viết, KHÔNG quản lý tài khoản
 *  - customer : khách hàng, chỉ dùng trang người dùng
 */

function role_labels(): array
{
    return [
        'admin'    => 'Quản trị viên',
        'staff'    => 'Nhân viên',
        'customer' => 'Khách hàng',
    ];
}

/** Người dùng đang đăng nhập (lấy lại từ CSDL để luôn cập nhật quyền / trạng thái) */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = db_one('SELECT id, full_name, email, phone, address, avatar, role, status, created_at FROM users WHERE id = ?', [$_SESSION['user_id']]);
            if (!$user || (int) $user['status'] !== 1) {
                // tài khoản bị xóa hoặc bị khóa -> đăng xuất
                unset($_SESSION['user_id']);
                $user = null;
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], $roles, true);
}

function can_access_admin(): bool
{
    return has_role('admin', 'staff');
}

function login_user(array $user): void
{
    session_regenerate_id(true); // chống tấn công session fixation
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}

/** Bắt buộc đăng nhập, nếu chưa thì chuyển tới trang đăng nhập rồi quay lại */
function require_login(): array
{
    if (!is_logged_in()) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php?redirect=' . urlencode(current_url()));
    }
    return current_user();
}

/** Bắt buộc có một trong các quyền được liệt kê */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $title = 'Không có quyền truy cập';
        echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>403 - ' . e($title) . '</title><link rel="stylesheet" href="' . asset('vendor/bootstrap/css/bootstrap.min.css') . '"></head>'
            . '<body class="d-flex align-items-center justify-content-center" style="min-height:100vh"><div class="text-center p-4">'
            . '<p class="display-4 fw-bold mb-2">403</p><h1 class="h4">' . e($title) . '</h1>'
            . '<p class="text-secondary">Tài khoản của bạn không được phép mở trang này.</p>'
            . '<a class="btn btn-dark" href="' . url() . '">Về trang chủ</a></div></body></html>';
        exit;
    }
    return $user;
}
