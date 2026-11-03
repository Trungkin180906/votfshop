<?php
/**
 * ADMIN - Nhận ảnh được chèn trong trình soạn thảo TinyMCE, trả về JSON { location: url }
 */
require __DIR__ . '/includes/init.php';

if (!is_post()) {
    json_response(['message' => 'Phương thức không hợp lệ.'], 405);
}
verify_csrf();

$files = normalize_files($_FILES['file'] ?? null);
if (!$files) {
    json_response(['message' => 'Không nhận được ảnh.'], 400);
}
[$path, $err] = upload_image($files[0], 'editor');
if ($err) {
    json_response(['message' => $err], 422);
}
json_response(['location' => upload_url($path)]);
