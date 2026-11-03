<?php
/**
 * ADMIN - THÊM / SỬA TÀI KHOẢN, PHÂN QUYỀN (chỉ Quản trị viên)
 */
require __DIR__ . '/includes/init.php';
require_admin_only();

$id = (int) ($_GET['id'] ?? 0);
$target = $id ? db_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && !$target) {
    flash('danger', 'Không tìm thấy tài khoản.');
    redirect(admin_url('users.php'));
}
$isEdit = (bool) $target;
$isSelf = $isEdit && $id === (int) $adminUser['id'];
$data = $target ?: ['full_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'role' => 'customer', 'status' => 1];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach (['full_name', 'email', 'phone', 'address', 'role'] as $f) {
        $data[$f] = trim((string) input($f));
    }
    $data['status'] = input('status') ? 1 : 0;
    $password = (string) ($_POST['password'] ?? '');

    if ($isSelf) { // không tự hạ quyền / tự khóa mình
        $data['role'] = 'admin';
        $data['status'] = 1;
    }
    if (mb_strlen($data['full_name']) < 2) $errors['full_name'] = 'Vui lòng nhập họ tên.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email chưa đúng định dạng.';
    } elseif (db_value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$data['email'], $id])) {
        $errors['email'] = 'Email đã được dùng cho tài khoản khác.';
    }
    if (!isset(role_labels()[$data['role']])) $errors['role'] = 'Vai trò không hợp lệ.';
    if (!$isEdit && strlen($password) < 6) $errors['password'] = 'Mật khẩu cần ít nhất 6 ký tự.';
    if ($isEdit && $password !== '' && strlen($password) < 6) $errors['password'] = 'Mật khẩu mới cần ít nhất 6 ký tự.';

    if (!$errors) {
        $row = [
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?: null,
            'address'   => $data['address'] ?: null,
            'role'      => $data['role'],
            'status'    => $data['status'],
        ];
        if ($password !== '') {
            $row['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($isEdit) {
            db_update('users', $row, $id);
            flash('success', 'Đã cập nhật tài khoản ' . $row['email'] . '.');
        } else {
            db_insert('users', $row);
            flash('success', 'Đã tạo tài khoản ' . $row['email'] . '.');
        }
        redirect(admin_url('users.php'));
    }
}

$pageTitle = $isEdit ? 'Sửa tài khoản' : 'Thêm tài khoản';
$activeMenu = 'users';
$breadcrumb = [['Tài khoản', admin_url('users.php')]];
require __DIR__ . '/includes/header.php';
$roleHelp = [
    'admin'    => 'Toàn quyền, bao gồm quản lý tài khoản và phân quyền.',
    'staff'    => 'Quản lý sản phẩm, đơn hàng, khuyến mãi, bài viết. Không quản lý tài khoản.',
    'customer' => 'Chỉ mua hàng và quản lý đơn của mình.',
];
?>
<form method="post" class="panel" style="max-width:760px" novalidate>
    <?= csrf_field() ?>
    <div class="panel-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="full_name">Họ và tên</label>
                <input class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($data['full_name']) ?>" required>
                <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">Email đăng nhập</label>
                <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= e($data['email']) ?>" required>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Số điện thoại</label>
                <input class="form-control" id="phone" name="phone" value="<?= e($data['phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password"><?= $isEdit ? 'Đặt lại mật khẩu' : 'Mật khẩu' ?></label>
                <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password" <?= $isEdit ? 'placeholder="Để trống nếu giữ nguyên"' : 'required' ?>>
                <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Địa chỉ</label>
                <input class="form-control" id="address" name="address" value="<?= e($data['address']) ?>">
            </div>
            <div class="col-12">
                <fieldset>
                    <legend class="form-label fs-6">Vai trò (phân quyền)</legend>
                    <?php foreach (role_labels() as $k => $l): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="role" id="role-<?= $k ?>" value="<?= $k ?>" <?= $data['role'] === $k ? 'checked' : '' ?> <?= $isSelf && $k !== 'admin' ? 'disabled' : '' ?>>
                            <label class="form-check-label" for="role-<?= $k ?>"><strong><?= e($l) ?></strong> <span class="muted small d-block"><?= e($roleHelp[$k]) ?></span></label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" <?= $data['status'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                    <label class="form-check-label" for="status">Cho phép đăng nhập (bỏ chọn để khóa tài khoản)</label>
                </div>
                <?php if ($isSelf): ?><div class="form-text">Bạn không thể tự đổi vai trò hoặc khóa tài khoản đang đăng nhập.</div><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo tài khoản' ?></button>
        <a class="btn btn-light" href="<?= admin_url('users.php') ?>">Hủy</a>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
