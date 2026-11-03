<?php
/**
 * Các hàm tiện ích dùng chung cho toàn website.
 */

/* ============================== ĐẦU RA AN TOÀN ============================== */

/** Escape HTML để chống XSS - dùng khi in mọi dữ liệu người dùng nhập */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Lọc HTML từ trình soạn thảo: bỏ thẻ nguy hiểm (script, iframe...) và thuộc tính on*, javascript: */
function sanitize_html(?string $html): string
{
    $html = trim((string) $html);
    if ($html === '') {
        return '';
    }
    $allowedTags = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'span', 'div',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr',
        'a', 'img', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'figure', 'figcaption'];
    $allowedAttrs = ['href', 'src', 'alt', 'title', 'width', 'height', 'style', 'class', 'target', 'rel', 'colspan', 'rowspan'];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $xpath = new DOMXPath($doc);
    foreach (iterator_to_array($xpath->query('//*')) as $node) {
        /** @var DOMElement $node */
        if ($node->getAttribute('id') === '__root') {
            continue;
        }
        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowedTags, true)) {
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                $node->parentNode && $node->parentNode->removeChild($node);
            } else {
                // giữ lại nội dung chữ, bỏ thẻ
                while ($node->firstChild) {
                    $node->parentNode->insertBefore($node->firstChild, $node);
                }
                $node->parentNode && $node->parentNode->removeChild($node);
            }
            continue;
        }
        foreach (iterator_to_array($node->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $val = trim($attr->nodeValue);
            if (!in_array($name, $allowedAttrs, true)
                || (in_array($name, ['href', 'src'], true) && preg_match('/^\s*(javascript|vbscript|data:text)/i', $val))
                || ($name === 'style' && preg_match('/expression|url\s*\(/i', $val))) {
                $node->removeAttribute($attr->nodeName);
            }
        }
    }
    $root = $doc->getElementById('__root');
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return $out;
}

/** Cắt ngắn văn bản (bỏ thẻ HTML) */
function excerpt(?string $text, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $space = mb_strrpos($cut, ' ');
    return ($space ? mb_substr($cut, 0, $space) : $cut) . '…';
}

/* ============================== ĐƯỜNG DẪN ============================== */

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $ver = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $ver;
}

/** URL ảnh trong thư mục uploads, có ảnh thay thế khi trống */
function upload_url(?string $path, string $fallback = 'img/no-image.svg'): string
{
    if (!$path) {
        return asset($fallback);
    }
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    return url('uploads/' . ltrim($path, '/'));
}

function redirect(string $to): void
{
    if (!preg_match('#^(https?:)?//#', $to) && strpos($to, BASE_URL) !== 0) {
        $to = url($to);
    }
    header('Location: ' . $to);
    exit;
}

/** Chỉ cho phép chuyển hướng về đường dẫn nội bộ (chống open redirect) */
function safe_redirect_target(?string $target, string $default = ''): string
{
    $target = (string) $target;
    // URL đầy đủ (vd: HTTP_REFERER) chỉ chấp nhận khi cùng tên miền với website
    if (preg_match('#^https?://#i', $target)) {
        $parts = parse_url($target);
        if (($parts['host'] ?? '') !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            return url($default);
        }
        $target = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
    if ($target !== '' && $target[0] === '/' && (strlen($target) < 2 || $target[1] !== '/')) {
        return $target;
    }
    return url($default);
}

function current_url(): string
{
    return $_SERVER['REQUEST_URI'] ?? url();
}

/** Tạo query string mới từ query hiện tại (dùng cho lọc / phân trang) */
function query_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '') {
            unset($q[$k]);
        }
    }
    return $q ? '?' . http_build_query($q) : '?';
}

/* ============================== REQUEST ============================== */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ============================== CSRF ============================== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Kiểm tra token CSRF cho mọi form POST */
function verify_csrf(): void
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        if (is_ajax()) {
            json_response(['ok' => false, 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 419);
        }
        http_response_code(419);
        flash('danger', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
        redirect(safe_redirect_target($_SERVER['HTTP_REFERER'] ?? ''));
    }
}

/* ============================== THÔNG BÁO FLASH ============================== */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ============================== ĐỊNH DẠNG ============================== */

function format_price($amount): string
{
    return number_format((float) $amount, 0, ',', '.') . 'đ';
}

function format_date(?string $datetime, string $format = 'd/m/Y'): string
{
    return $datetime ? date($format, strtotime($datetime)) : '';
}

/** Chuyển tiếng Việt có dấu thành slug: "Điện thoại" -> "dien-thoai" */
function slugify(string $text): string
{
    $map = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ',
    ];
    $text = mb_strtolower($text, 'UTF-8');
    foreach ($map as $ascii => $chars) {
        $text = preg_replace('/[' . $chars . ']/u', $ascii, $text);
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item';
}

/** Tạo slug không trùng trong bảng */
function unique_slug(string $table, string $text, ?int $ignoreId = null): string
{
    $base = slugify($text);
    $slug = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : '');
        $params = $ignoreId ? [$slug, $ignoreId] : [$slug];
        if ((int) db_value($sql, $params) === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/* ============================== PHÂN TRANG ============================== */

function current_page(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

/** Tính thông tin phân trang */
function paginate(int $total, int $perPage, ?int $page = null): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page ?? current_page()), $pages);
    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
        'from'     => $total ? ($page - 1) * $perPage + 1 : 0,
        'to'       => min($total, $page * $perPage),
    ];
}

/** Sinh HTML thanh phân trang Bootstrap, giữ nguyên các tham số lọc hiện tại */
function pagination_links(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $page = $p['page'];
    $pages = $p['pages'];
    $html = '<nav aria-label="Phân trang"><ul class="pagination">';
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e(query_with(['page' => $page - 1])) . '" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a></li>';

    $window = 1;
    $last = 0;
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= $window) {
            if ($last && $i - $last > 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $active = $i === $page;
            $html .= '<li class="page-item' . ($active ? ' active' : '') . '"' . ($active ? ' aria-current="page"' : '') . '><a class="page-link" href="' . e(query_with(['page' => $i])) . '">' . $i . '</a></li>';
            $last = $i;
        }
    }

    $html .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" href="' . e(query_with(['page' => $page + 1])) . '" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a></li>';
    return $html . '</ul></nav>';
}

/* ============================== UPLOAD ẢNH ============================== */

/** Chuẩn hóa mảng $_FILES['x'] của input multiple thành danh sách từng file */
function normalize_files(?array $files): array
{
    if (!$files || !isset($files['name'])) {
        return [];
    }
    if (!is_array($files['name'])) {
        return $files['error'] === UPLOAD_ERR_NO_FILE ? [] : [$files];
    }
    $list = [];
    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $list[] = [
            'name'     => $name,
            'type'     => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error'    => $files['error'][$i],
            'size'     => $files['size'][$i],
        ];
    }
    return $list;
}

/**
 * Lưu 1 ảnh upload vào uploads/{folder}/
 * Kiểm tra: lỗi upload, dung lượng, kiểu MIME thật (finfo), có phải ảnh thật không.
 * @return array [đường dẫn tương đối | null, thông báo lỗi | null]
 */
function upload_image(array $file, string $folder): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Tải ảnh "' . $file['name'] . '" thất bại (mã lỗi ' . $file['error'] . ').'];
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return [null, 'Ảnh "' . $file['name'] . '" vượt quá ' . round(UPLOAD_MAX_SIZE / 1048576) . 'MB.'];
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    // getimagesize() đọc phần đầu file để xác định đúng loại ảnh (không tin đuôi file / dữ liệu trình duyệt gửi lên)
    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    if (class_exists('finfo')) {
        $real = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($real !== $mime) {
            $mime = '';
        }
    }
    if (!isset($allowed[$mime])) {
        return [null, 'File "' . $file['name'] . '" không phải ảnh hợp lệ (chỉ nhận JPG, PNG, WEBP, GIF).'];
    }
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return [null, 'Không tạo được thư mục lưu ảnh.'];
    }
    // Đặt tên ngẫu nhiên để tránh trùng và tránh tên file độc hại
    $name = date('ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Không lưu được ảnh "' . $file['name'] . '".'];
    }
    return [$folder . '/' . $name, null];
}

/** Xóa file ảnh trong uploads (bỏ qua nếu không tồn tại) */
function delete_upload(?string $path): void
{
    if (!$path || preg_match('#^https?://#', $path) || strpos($path, '..') !== false) {
        return;
    }
    $file = UPLOAD_PATH . '/' . ltrim($path, '/');
    if (is_file($file)) {
        @unlink($file);
    }
}

/* ============================== ĐỊNH DẠNG BỔ SUNG ============================== */

/** Giá dạng ngắn: 24.490.000 -> "24,49 triệu" */
function short_price(int $amount): string
{
    if ($amount >= 1000000) {
        $v = $amount / 1000000;
        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . ' triệu';
    }
    return number_format($amount / 1000, 0, ',', '.') . 'K';
}

/** "5 phút trước", "3 ngày trước"... */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Vừa xong';
    if ($diff < 3600) return floor($diff / 60) . ' phút trước';
    if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
    if ($diff < 86400 * 30) return floor($diff / 86400) . ' ngày trước';
    return format_date($datetime);
}

/** Trang 404 dùng chung */
function not_found(string $message = 'Trang bạn tìm không tồn tại hoặc đã bị gỡ.'): void
{
    http_response_code(404);
    $pageTitle = 'Không tìm thấy trang';
    require ROOT_PATH . '/includes/header.php';
    echo '<div class="container"><div class="empty-state my-5"><div class="empty-icon"><i class="bi bi-plug"></i></div>'
        . '<h1>404 – Không tìm thấy</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-volt" href="' . url() . '">Về trang chủ</a> <a class="btn btn-outline-secondary" href="' . url('products.php') . '">Xem sản phẩm</a></div></div>';
    require ROOT_PATH . '/includes/footer.php';
    exit;
}

/* ============================== ĐƠN HÀNG ============================== */

/** Nhãn và màu trạng thái đơn hàng */
function order_statuses(): array
{
    return [
        'pending'   => ['label' => 'Chờ xác nhận', 'icon' => 'hourglass-split'],
        'confirmed' => ['label' => 'Đã xác nhận',  'icon' => 'clipboard-check'],
        'shipping'  => ['label' => 'Đang giao',    'icon' => 'truck'],
        'completed' => ['label' => 'Hoàn thành',   'icon' => 'bag-check'],
        'cancelled' => ['label' => 'Đã hủy',       'icon' => 'x-circle'],
    ];
}

/** Các trạng thái kế tiếp hợp lệ (luồng xử lý đơn) */
function order_next_statuses(string $status): array
{
    $flow = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['shipping', 'cancelled'],
        'shipping'  => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];
    return $flow[$status] ?? [];
}

function order_status_badge(string $status): string
{
    $s = order_statuses()[$status] ?? ['label' => $status];
    return '<span class="status-badge status-' . e($status) . '">' . e($s['label']) . '</span>';
}

function payment_label(string $method): string
{
    return $method === 'bank' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)';
}

function delivery_label(string $method): string
{
    return $method === 'store' ? 'Nhận tại cửa hàng' : 'Giao hàng tận nơi';
}

function shipping_fee_for(int $subtotal, string $delivery = 'ship'): int
{
    if ($delivery === 'store' || $subtotal === 0 || $subtotal >= FREE_SHIP_FROM) {
        return 0;
    }
    return SHIPPING_FEE;
}

/** Hạng thành viên theo tổng chi tiêu */
function member_tier(int $spent): array
{
    $tiers = MEMBER_TIERS;
    $current = $tiers[0];
    $next = null;
    foreach ($tiers as $i => $t) {
        if ($spent >= $t['from']) {
            $current = $t;
            $next = $tiers[$i + 1] ?? null;
        }
    }
    $progress = $next ? (int) min(100, round(($spent - $current['from']) * 100 / max(1, $next['from'] - $current['from']))) : 100;
    return ['current' => $current, 'next' => $next, 'progress' => $progress, 'spent' => $spent];
}
