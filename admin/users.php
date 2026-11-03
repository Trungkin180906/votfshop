<?php
/**
 * ADMIN - QUẢN LÝ TÀI KHOẢN & PHÂN QUYỀN (chỉ Quản trị viên)
 */
require __DIR__ . '/includes/init.php';
require_admin_only();

if (is_post()) {
    verify_csrf();
    $id = (int) input('id');
    $target = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$target) {
        flash('danger', 'Không tìm thấy tài khoản.');
    } elseif ($id === (int) $adminUser['id']) {
        flash('danger', 'Bạn không thể xóa hoặc khóa chính tài khoản đang đăng nhập.');
    } elseif (input('action') === 'delete') {
        db_query('DELETE FROM users WHERE id = ?', [$id]); // đơn hàng cũ vẫn giữ (user_id -> NULL)
        delete_upload($target['avatar']);
        flash('success', 'Đã xóa tài khoản ' . $target['email'] . '.');
    } elseif (input('action') === 'toggle_status') {
        db_update('users', ['status' => $target['status'] ? 0 : 1], $id);
        flash('success', ($target['status'] ? 'Đã khóa' : 'Đã mở khóa') . ' tài khoản ' . $target['email'] . '.');
    }
    redirect(safe_redirect_target($_SERVER['HTTP_REFERER'] ?? '', 'admin/users.php'));
}

$q = trim((string) ($_GET['q'] ?? ''));
$role = (string) ($_GET['role'] ?? '');
$roles = role_labels();
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if (isset($roles[$role])) {
    $where[] = 'u.role = ?';
    $params[] = $role;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int) db_value("SELECT COUNT(*) FROM users u $whereSql", $params);
$pg = paginate($total, PER_PAGE_ADMIN);
$users = db_all("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
    (SELECT COALESCE(SUM(total), 0) FROM orders o WHERE o.user_id = u.id AND o.status = 'completed') AS spent
    FROM users u $whereSql ORDER BY FIELD(u.role, 'admin', 'staff', 'customer'), u.id DESC LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params);
$roleCounts = array_column(db_all('SELECT role, COUNT(*) AS n FROM users GROUP BY role'), 'n', 'role');

$pageTitle = 'Tài khoản';
$activeMenu = 'users';
$pageActions = '<a class="btn btn-primary" href="' . admin_url('user-form.php') . '"><i class="bi bi-person-plus"></i> Thêm tài khoản</a>';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <nav class="status-tabs">
        <a class="<?= $role === '' ? 'active' : '' ?>" href="<?= e(query_with(['role' => null, 'page' => null])) ?>">Tất cả <span><?= array_sum($roleCounts) ?></span></a>
        <?php foreach ($roles as $k => $l): ?>
            <a class="<?= $role === $k ? 'active' : '' ?>" href="<?= e(query_with(['role' => $k, 'page' => null])) ?>"><?= e($l) ?> <span><?= (int) ($roleCounts[$k] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form class="filters" method="get">
        <?php if ($role): ?><input type="hidden" name="role" value="<?= e($role) ?>"><?php endif; ?>
        <input class="form-control grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên, email, số điện thoại" aria-label="Tìm tài khoản">
        <button class="btn btn-primary">Tìm</button>
    </form>
    <div class="table-responsive">
        <table class="table table-admin table-hover">
            <thead><tr><th>Người dùng</th><th>Điện thoại</th><th>Vai trò</th><th class="text-end">Đơn hàng</th><th class="text-end">Đã chi</th><th>Ngày tạo</th><th>Trạng thái</th><th class="actions">Thao tác</th></tr></thead>
            <tbody>
            <?php if (!$users): ?><tr><td colspan="8" class="empty-row"><i class="bi bi-people"></i>Không có tài khoản phù hợp.</td></tr><?php endif; ?>
            <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $adminUser['id']; ?>
                <tr>
                    <td><div class="cell-user"><?= render_avatar($u, 36) ?><div><strong><?= e($u['full_name']) ?><?= $self ? ' <span class="muted fw-normal">(bạn)</span>' : '' ?></strong><small><?= e($u['email']) ?></small></div></div></td>
                    <td class="muted"><?= e($u['phone'] ?: '') ?></td>
                    <td><span class="role-badge role-<?= e($u['role']) ?>"><?= e($roles[$u['role']]) ?></span></td>
                    <td class="text-end"><?= (int) $u['order_count'] ?></td>
                    <td class="text-end"><?= $u['spent'] ? format_price($u['spent']) : '<span class="muted">0đ</span>' ?></td>
                    <td class="muted"><?= format_date($u['created_at']) ?></td>
                    <td>
                        <?php if ($self): ?>
                            <?= admin_status_pill(true, 'Hoạt động') ?>
                        <?php else: ?>
                            <form method="post" class="js-toggle form-check form-switch m-0">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <input class="form-check-input" type="checkbox" role="switch" id="us<?= $u['id'] ?>" <?= $u['status'] ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="us<?= $u['id'] ?>"><?= $u['status'] ? 'Hoạt động' : 'Đã khóa' ?></label>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn-icon" href="<?= admin_url('user-form.php?id=' . $u['id']) ?>" title="Sửa" aria-label="Sửa"><i class="bi bi-pencil-square"></i></a>
                        <?php if (!$self): ?><?= admin_delete_button(admin_url('users.php'), (int) $u['id'], 'Xóa tài khoản ' . $u['email'] . '? Đơn hàng cũ của tài khoản vẫn được giữ lại.') ?><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $total ? "Hiển thị {$pg['from']}-{$pg['to']} / $total tài khoản" : '' ?></span><?= pagination_links($pg) ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
