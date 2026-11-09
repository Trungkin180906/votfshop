"""
KIỂM THỬ TỰ ĐỘNG WEBSITE VOLTSHOP
---------------------------------
Mở trình duyệt thật (Chromium) và thao tác như người dùng: chọn biến thể, thêm giỏ, mã giảm giá,
Flash Sale, đặt hàng, hủy đơn (hoàn kho), đánh giá, yêu thích, so sánh, phân quyền,
CRUD trong trang quản trị (biến thể, thông số, upload nhiều ảnh, TinyMCE, Flash Sale, mã giảm giá, banner)
và thử tấn công SQL Injection / XSS / CSRF / upload file giả ảnh / dò mật khẩu.

Cài đặt (một lần):
    pip install playwright pymysql
    python -m playwright install chromium

Chạy (XAMPP đang bật Apache + MySQL, đã import database/voltshop.sql):
    python tests/e2e_test.py

Tùy chỉnh bằng biến môi trường nếu khác mặc định:
    BASE_URL=http://localhost/voltshop/  DB_HOST=localhost  DB_USER=root  DB_PASS=  DB_NAME=voltshop

LƯU Ý: bài kiểm thử có thêm / sửa / xóa dữ liệu. Chạy xong hãy import lại database/voltshop.sql
để đưa dữ liệu về trạng thái ban đầu trước khi demo.
"""
import os
import re
import tempfile
import time
from pathlib import Path

import pymysql
from PIL import Image
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
B = os.environ.get('BASE_URL', 'http://localhost/voltshop/').rstrip('/') + '/'
results = []
_conn = pymysql.connect(host=os.environ.get('DB_HOST', 'localhost'), user=os.environ.get('DB_USER', 'root'),
                        password=os.environ.get('DB_PASS', ''), database=os.environ.get('DB_NAME', 'voltshop'),
                        charset='utf8mb4', autocommit=True)
with _conn.cursor() as _c:
    _c.execute("SET time_zone = '+07:00'")


def sql(q, args=None):
    """Chạy SQL, trả về chuỗi (dòng nối bằng xuống dòng, cột nối bằng tab)."""
    with _conn.cursor() as cur:
        cur.execute(q, args)
        rows = cur.fetchall()
    return '\n'.join('\t'.join('' if v is None else str(v) for v in r) for r in rows).strip()


def num(q, args=None):
    v = sql(q, args)
    return int(float(v)) if v else 0


def check(name, cond, extra=''):
    results.append((name, bool(cond)))
    print(('PASS ' if cond else 'FAIL ') + name + ('' if cond or not extra else ' | ' + str(extra)[:200]))


def money(text):
    return int(re.sub(r'\D', '', text or '0') or 0)


tmp = Path(tempfile.mkdtemp())


def make_img(name, color=(24, 68, 245), size=(600, 600)):
    path = tmp / name
    Image.new('RGB', size, color).save(path, 'JPEG')
    return str(path)


IMG1, IMG2, IMG3 = make_img('a.jpg'), make_img('b.jpg', (255, 214, 10)), make_img('c.jpg', (232, 25, 44))
FAKE = tmp / 'shell.jpg'
FAKE.write_text('<?php echo "hacked"; ?>')


def flash_price(base, pct):
    return int(base * (100 - pct) / 100 / 1000) * 1000


with sync_playwright() as p:
    br = p.chromium.launch()
    js_errors = []

    def new_page(w=1366):
        ctx = br.new_context(viewport={'width': w, 'height': 900})
        pg = ctx.new_page()
        pg.on('pageerror', lambda e: js_errors.append(str(e)))
        return ctx, pg

    def login(pg, email, pw):
        pg.goto(B + 'login.php')
        pg.fill('#email', email)
        pg.fill('#password', pw)
        pg.click('.auth-form form button[type=submit]')
        pg.wait_for_load_state('networkidle')

    def post(pg, path, data, with_token=True):
        """Gửi POST (kèm CSRF token lấy từ trang hiện tại) bằng phiên đăng nhập của trình duyệt."""
        if with_token:
            pg.wait_for_load_state('networkidle')
            pg.wait_for_function('window.APP && window.APP.csrf')
            data = dict(data, _token=pg.evaluate('window.APP.csrf'))
        return pg.request.post(B + path, form=data, max_redirects=0)

    def toast(pg):
        pg.wait_for_timeout(400)
        return pg.locator('#toastArea').inner_text()

    def reset_flash_now():
        """Đảm bảo có 1 phiên Flash Sale đang diễn ra lúc chạy test (khung giờ trùng giờ hiện tại)."""
        now = time.strftime('%H:%M:%S')
        sql("UPDATE flash_sales SET daily_start = '00:00:00', daily_end = '23:59:59' WHERE id = 2")
        sql("UPDATE flash_sales SET daily_start = '23:59:58', daily_end = '23:59:59' WHERE id <> 2")
        return now

    # ================================================================ TRANG CHỦ & DANH SÁCH
    ctx, pg = new_page()
    reset_flash_now()
    pg.goto(B)
    check('Trang chủ: slider có đủ banner hero', pg.locator('.hero-slide').count() == num("SELECT COUNT(*) FROM banners WHERE position='hero' AND status=1"))
    check('Trang chủ: khối Flash Sale có đồng hồ đếm ngược', pg.locator('.flash .countdown').count() == 1)
    check('Trang chủ: có thẻ sản phẩm Flash Sale (thanh suất)', pg.locator('.flash .pcard-meter').count() > 0)
    check('Trang chủ: hiện mã giảm giá', pg.locator('.voucher').count() >= 3)
    check('Trang chủ: mỗi danh mục có khối sản phẩm', pg.locator('section.shelf .grid-products').count() >= 8)

    pg.fill('.hdr-search input[name=q]', 'iphone 17')
    pg.wait_for_selector('.suggest a', timeout=5000)
    check('Gợi ý tìm kiếm AJAX trả về sản phẩm', pg.locator('.suggest a').count() >= 3 and 'iPhone 17' in pg.locator('.suggest').inner_text())

    pg.goto(B + 'products.php?cat=dien-thoai&brand=apple')
    names = pg.locator('.pcard-name').all_inner_texts()
    check('Lọc theo hãng: chỉ ra sản phẩm Apple', names and all('iPhone' in n for n in names), names[:3])
    check('Lọc theo hãng: số lượng khớp CSDL', len(names) == num("SELECT COUNT(*) FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id WHERE b.slug='apple' AND c.slug='dien-thoai' AND p.status=1"))
    pg.goto(B + 'products.php?cat=dien-thoai&brand=apple,samsung')
    check('Lọc nhiều hãng cùng lúc', pg.locator('.brand-chip.is-active').count() == 2)
    pg.goto(B + 'products.php?cat=laptop&min=20000000&max=30000000')
    expected = num("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE c.slug='laptop' AND p.status=1 AND (CASE WHEN p.sale_price IS NOT NULL AND p.sale_price < p.price THEN p.sale_price ELSE p.price END) BETWEEN 20000000 AND 30000000")
    check('Lọc khoảng giá 20–30 triệu', pg.locator('.pcard').count() == expected, f'{pg.locator(".pcard").count()} vs {expected}')
    pg.goto(B + 'products.php?sort=price_asc')
    first = pg.locator('.pcard-name').first.inner_text()
    cheapest = sql("SELECT name FROM products WHERE status=1 ORDER BY (CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN sale_price ELSE price END), id DESC LIMIT 1")
    check('Sắp xếp giá thấp → cao', first == cheapest, f'{first} / {cheapest}')
    pg.goto(B + 'products.php?page=2')
    check('Phân trang: trang 2 có sản phẩm, nút trang 2 được chọn', pg.locator('.pcard').count() > 0 and pg.locator('.pagination .active').inner_text().strip() == '2')
    r = pg.goto(B + 'products.php?q=' + "%27%20OR%201%3D1%20--%20")
    check('SQL Injection ở ô tìm kiếm không gây lỗi', r.status == 200 and 'Fatal' not in pg.content() and pg.locator('.pcard').count() == 0)
    r = pg.goto(B + "products.php?cat=%27%20OR%20%271%27%3D%271")
    check('SQL Injection ở tham số danh mục trả về 404', r.status == 404)
    r = pg.goto(B + 'product.php?slug=khong-ton-tai')
    check('Sản phẩm không tồn tại trả về 404', r.status == 404)

    # ================================================================ CHI TIẾT + GIỎ HÀNG
    pg.goto(B + 'product.php?slug=samsung-galaxy-s25-ultra')
    pg.click('[data-version="12GB - 1TB"]')
    pg.click('[data-color="Titan Xanh"]')
    vid = int(pg.input_value('[name=variant_id]'))
    v_row = sql("SELECT price, sale_price, version, color FROM product_variants WHERE id=%s", (vid,)).split('\t')
    fs = sql("SELECT discount_percent FROM flash_sale_items fi JOIN products p ON p.id=fi.product_id WHERE fi.flash_sale_id=2 AND p.slug='samsung-galaxy-s25-ultra' AND fi.sold < fi.quantity")
    exp = flash_price(int(v_row[1] or v_row[0]), int(fs)) if fs else int(v_row[1] or v_row[0])
    check('Chọn phiên bản + màu: đúng biến thể', v_row[2] == '12GB - 1TB' and v_row[3] == 'Titan Xanh')
    check('Giá đổi theo biến thể (kể cả giá Flash Sale)', money(pg.locator('.buybox [data-price-now]').inner_text()) == exp, pg.locator('.buybox [data-price-now]').inner_text())
    pg.click('.btn-addcart')
    pg.wait_for_timeout(700)
    check('Thêm giỏ bằng AJAX cập nhật số trên biểu tượng giỏ', pg.locator('.site-header [data-cart-count]').inner_text() == '1')
    check('Toast báo đã thêm vào giỏ', 'Đã thêm' in toast(pg))

    # vượt tồn kho
    go_color = sql("SELECT color FROM product_variants WHERE product_id = (SELECT id FROM products WHERE slug='jbl-go-4') AND stock >= 5 ORDER BY stock DESC LIMIT 1")
    pg.goto(B + 'product.php?slug=jbl-go-4')
    pg.click(f'[data-color="{go_color}"]')
    # người khác vừa mua gần hết trong lúc khách đang xem trang
    sql("UPDATE product_variants SET stock = 2 WHERE product_id = (SELECT id FROM products WHERE slug='jbl-go-4') AND color=%s", (go_color,))
    pg.fill('[name=qty]', '5')
    pg.click('.btn-addcart')
    pg.wait_for_timeout(700)
    check('Không cho thêm vượt tồn kho (giới hạn về 2)', 'Chỉ còn 2' in toast(pg) and pg.locator('.site-header [data-cart-count]').inner_text() == '3')

    pg.goto(B + 'checkout.php')
    check('Khách chưa đăng nhập bị chuyển tới đăng nhập khi thanh toán', 'login.php' in pg.url)
    login(pg, 'khach@voltshop.vn', '123456')
    pg.goto(B + 'cart.php')
    check('Giỏ hàng giữ nguyên sau khi đăng nhập', pg.locator('.cart-item').count() == 2)

    # mã giảm giá
    pg.fill('#couponCode', 'KHONGCO')
    pg.click('.coupon-form button')
    pg.wait_for_load_state('networkidle')
    check('Mã giảm giá không tồn tại bị từ chối', 'không tồn tại' in toast(pg))
    pg.fill('#couponCode', 'blackfriday')
    pg.click('.coupon-form button')
    check('Mã hết hạn bị từ chối', 'hết hạn' in toast(pg))
    pg.fill('#couponCode', 'flash100')
    pg.click('.coupon-form button')
    check('Mã hết lượt bị từ chối', 'hết lượt' in toast(pg))
    pg.fill('#couponCode', 'tech10')
    pg.click('.coupon-form button')
    pg.wait_for_load_state('networkidle')
    subtotal = money(pg.locator('.summary-row').first.locator('span').last.inner_text())
    disc_text = pg.locator('.summary-row.is-discount span').last.inner_text()
    check('Áp mã TECH10: giảm 10% tối đa 300.000đ', money(disc_text) == min(300000, subtotal // 10 // 1000 * 1000), f'{disc_text} / {subtotal}')

    # đặt hàng
    stock_before = num("SELECT stock FROM product_variants WHERE id=%s", (vid,))
    flash_before = num("SELECT fi.sold FROM flash_sale_items fi JOIN products p ON p.id=fi.product_id WHERE fi.flash_sale_id=2 AND p.slug='samsung-galaxy-s25-ultra'")
    used_before = num("SELECT used_count FROM coupons WHERE code='TECH10'")
    pg.goto(B + 'checkout.php')
    pg.check('[name=delivery_method][value=ship]')
    pg.fill('#address', '1 Đường Thử Nghiệm, Phường 1, Quận 1, TP.HCM')
    pg.click('form[data-checkout] button[type=submit]')
    pg.wait_for_load_state('networkidle')
    code = re.search(r'code=(VS\d+)', pg.url)
    code = code.group(1) if code else ''
    check('Đặt hàng thành công, chuyển tới trang đơn hàng', bool(code) and 'Đặt hàng thành công' in pg.content(), pg.url)
    order = sql("SELECT subtotal, discount, shipping_fee, total, coupon_code, status FROM orders WHERE code=%s", (code,)).split('\t')
    check('Đơn lưu đúng tạm tính / giảm giá / tổng tiền', len(order) == 6 and int(order[0]) == subtotal and int(order[3]) == int(order[0]) - int(order[1]) + int(order[2]) and order[4] == 'TECH10', order)
    check('Trừ tồn kho đúng biến thể', num("SELECT stock FROM product_variants WHERE id=%s", (vid,)) == stock_before - 1)
    check('Tăng số suất Flash Sale đã bán', num("SELECT fi.sold FROM flash_sale_items fi JOIN products p ON p.id=fi.product_id WHERE fi.flash_sale_id=2 AND p.slug='samsung-galaxy-s25-ultra'") == flash_before + 1)
    check('Dòng đơn hàng ghi nhận giá Flash Sale', num("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.code=%s AND oi.flash_item_id IS NOT NULL AND oi.price=%s", (code, exp)) == 1)
    check('Tăng lượt dùng mã giảm giá', num("SELECT used_count FROM coupons WHERE code='TECH10'") == used_before + 1)
    check('Ghi lịch sử trạng thái đơn', num("SELECT COUNT(*) FROM order_histories h JOIN orders o ON o.id=h.order_id WHERE o.code=%s", (code,)) == 1)
    check('Giỏ hàng được làm trống sau khi đặt', pg.locator('.site-header [data-cart-count]').is_hidden())

    # dùng lại mã đã dùng
    pg.goto(B + 'product.php?slug=jbl-flip-7')
    pg.click('.btn-addcart:not([disabled])')
    pg.wait_for_timeout(500)
    pg.goto(B + 'cart.php')
    pg.fill('#couponCode', 'TECH10')
    pg.click('.coupon-form button')
    check('Mỗi khách chỉ dùng một mã một lần', 'đã sử dụng' in toast(pg))

    # hủy đơn -> hoàn kho, hoàn suất, hoàn lượt mã
    pg.goto(B + 'order.php?code=' + code)
    pg.click('form[data-confirm] button[type=submit]')
    pg.wait_for_selector('#confirmModal.show')
    pg.click('[data-confirm-ok]')
    pg.wait_for_load_state('networkidle')
    check('Khách tự hủy đơn khi còn chờ xác nhận', sql("SELECT status FROM orders WHERE code=%s", (code,)) == 'cancelled')
    check('Hủy đơn hoàn lại tồn kho', num("SELECT stock FROM product_variants WHERE id=%s", (vid,)) == stock_before)
    check('Hủy đơn hoàn lại suất Flash Sale', num("SELECT fi.sold FROM flash_sale_items fi JOIN products p ON p.id=fi.product_id WHERE fi.flash_sale_id=2 AND p.slug='samsung-galaxy-s25-ultra'") == flash_before)
    check('Hủy đơn hoàn lại lượt dùng mã', num("SELECT used_count FROM coupons WHERE code='TECH10'") == used_before)
    check('Trang đơn hiện dòng thời gian trạng thái Đã hủy', pg.locator('.timeline.is-cancelled').count() == 1)

    # nhận tại cửa hàng + chuyển khoản
    pg.goto(B + 'checkout.php')
    pg.check('[name=delivery_method][value=store]')
    check('Chọn nhận tại cửa hàng: phí giao hàng 0đ', pg.locator('span[data-ship-fee]').inner_text() == 'Miễn phí')
    pg.check('[name=payment_method][value=bank]')
    pg.click('form[data-checkout] button[type=submit]')
    pg.wait_for_load_state('networkidle')
    code2 = re.search(r'code=(VS\d+)', pg.url).group(1)
    check('Đơn nhận tại cửa hàng lưu đúng hình thức + thông tin chuyển khoản', sql("SELECT delivery_method, payment_method FROM orders WHERE code=%s", (code2,)) == 'store\tbank' and 'Chuyển khoản' in pg.content())

    # yêu thích + so sánh
    pg.goto(B + 'products.php?cat=dien-thoai')
    pid = int(pg.locator('.pcard .js-wish').first.get_attribute('data-id'))
    was = num("SELECT COUNT(*) FROM wishlists WHERE user_id=3 AND product_id=%s", (pid,))
    pg.locator('.pcard .js-wish').first.click()
    pg.wait_for_timeout(600)
    check('Bấm tim lưu/bỏ yêu thích (AJAX)', num("SELECT COUNT(*) FROM wishlists WHERE user_id=3 AND product_id=%s", (pid,)) == 1 - was)
    pg.locator('.pcard .js-compare').nth(0).click()
    pg.wait_for_timeout(500)
    pg.locator('.pcard .js-compare').nth(1).click()
    pg.wait_for_timeout(500)
    check('Thanh so sánh hiện 2 sản phẩm', pg.locator('[data-compare-bar] .compare-slot:not(.is-empty)').count() == 2)
    pg.goto(B + 'products.php?cat=laptop')
    pg.locator('.pcard .js-compare').first.click()
    check('Không cho so sánh khác danh mục', 'cùng danh mục' in toast(pg))
    pg.goto(B + 'compare.php')
    check('Trang so sánh hiện bảng thông số, tô sáng điểm khác', pg.locator('.compare-table tbody tr').count() > 10 and pg.locator('td.is-diff').count() > 0)

    # đánh giá + XSS
    pg.goto(B + 'product.php?slug=xiaomi-pad-7')
    pg.click('label[for=star5]')
    pg.fill('textarea[name=comment]', '<script>window.__xss=1</script> Máy tốt, pin trâu, màn đẹp')
    pg.click('#reviews form button[type=submit]')
    pg.wait_for_load_state('networkidle')
    check('Gửi đánh giá thành công', num("SELECT COUNT(*) FROM reviews r JOIN products p ON p.id=r.product_id WHERE p.slug='xiaomi-pad-7' AND r.user_id=3") == 1)
    check('Nội dung đánh giá chứa <script> bị vô hiệu (chống XSS)', pg.evaluate('window.__xss') is None and '&lt;script&gt;' in pg.content())
    ctx.close()

    # theo dõi đơn khi chưa đăng nhập
    ctx, pg = new_page()
    phone = sql("SELECT phone FROM orders WHERE code=%s", (code2,))
    pg.goto(B + 'orders.php')
    pg.fill('#code', code2)
    pg.fill('#phone', '0000000000')
    pg.click('main form button[type=submit]')
    check('Tra cứu đơn sai số điện thoại bị từ chối', 'Không tìm thấy' in pg.content())
    pg.fill('#code', code2)
    pg.fill('#phone', phone)
    pg.click('main form button[type=submit]')
    pg.wait_for_load_state('networkidle')
    check('Tra cứu đơn bằng mã + SĐT thành công', 'order.php' in pg.url and code2 in pg.content())
    r = pg.goto(B + 'order.php?code=' + sql("SELECT code FROM orders WHERE user_id=4 LIMIT 1"))
    check('Không xem được đơn của người khác', r.status == 404)

    # đăng ký
    pg.goto(B + 'register.php')
    pg.fill('#full_name', 'Người Dùng Mới')
    pg.fill('#email', 'sai-email')
    pg.fill('#password', '123')
    pg.fill('#password_confirm', '456')
    pg.click('.auth-form form button[type=submit]')
    check('Đăng ký: báo lỗi email sai, mật khẩu ngắn, không khớp', pg.locator('.invalid-feedback').count() >= 3)
    email = f'test{int(time.time())}@gmail.com'
    pg.fill('#email', email)
    pg.fill('#password', 'matkhau1')
    pg.fill('#password_confirm', 'matkhau1')
    pg.check('#agree')
    pg.click('.auth-form form button[type=submit]')
    pg.wait_for_load_state('networkidle')
    check('Đăng ký thành công và tự đăng nhập', 'Tạo tài khoản thành công' in toast(pg) and sql("SELECT role FROM users WHERE email=%s", (email,)) == 'customer')
    check('Mật khẩu được mã hóa bcrypt', sql("SELECT password FROM users WHERE email=%s", (email,)).startswith('$2y$'))

    # hồ sơ: ảnh đại diện + đổi mật khẩu
    pg.goto(B + 'profile.php')
    pg.set_input_files('#avatar', str(FAKE))
    pg.click('form[enctype] button[type=submit]')
    check('Upload file giả ảnh (.jpg chứa PHP) bị từ chối', 'không phải ảnh' in pg.content())
    pg.set_input_files('#avatar', IMG1)
    pg.fill('#phone', '0909123456')
    pg.click('form[enctype] button[type=submit]')
    pg.wait_for_load_state('networkidle')
    av = sql("SELECT avatar FROM users WHERE email=%s", (email,))
    check('Cập nhật hồ sơ + ảnh đại diện', av.startswith('avatars/') and (ROOT / 'uploads' / av).exists())
    pg.fill('#current_password', 'sai')
    pg.fill('#new_password', 'matkhau2')
    pg.fill('#confirm_password', 'matkhau2')
    pg.click('input[value=password] ~ button, form:has(input[value=password]) button[type=submit]')
    check('Đổi mật khẩu sai mật khẩu cũ bị từ chối', 'không đúng' in pg.content())
    r = pg.goto(B + 'admin/')
    check('Khách hàng vào trang quản trị bị chặn (403)', r.status == 403)
    ctx.close()

    # liên hệ + đăng ký nhận tin
    ctx, pg = new_page()
    pg.goto(B + 'contact.php')
    pg.click('main form button[type=submit]')
    check('Form liên hệ kiểm tra dữ liệu', pg.locator('.invalid-feedback').count() >= 3)
    pg.fill('#full_name', 'Khách Test')
    pg.fill('#email', 'khachtest@gmail.com')
    pg.fill('#subject', 'Hỏi hàng')
    pg.fill('#message', 'Cho mình hỏi còn hàng iPhone 17 màu tím không?')
    pg.click('main form button[type=submit]')
    check('Gửi liên hệ lưu vào CSDL', num("SELECT COUNT(*) FROM contacts WHERE email='khachtest@gmail.com'") == 1)
    pg.fill('#nlEmail', 'nhan-tin@gmail.com')
    pg.click('.newsletter button')
    pg.wait_for_load_state('networkidle')
    check('Đăng ký nhận tin ở chân trang', num("SELECT COUNT(*) FROM contacts WHERE email='nhan-tin@gmail.com'") == 1)
    views = num("SELECT views FROM posts WHERE id=1")
    pg.goto(B + 'blog.php?topic=' + 'So%20s%C3%A1nh')
    check('Lọc bài viết theo chủ đề', pg.locator('.blog-card').count() == num("SELECT COUNT(*) FROM posts WHERE topic='So sánh' AND status='published'"))
    pg.locator('.blog-card').first.click()
    pg.wait_for_load_state('networkidle')
    check('Mở bài viết tăng lượt xem', num("SELECT views FROM posts WHERE id=1") == views + 1)
    r = pg.goto(B + 'admin/')
    check('Khách chưa đăng nhập vào /admin bị chuyển tới đăng nhập', 'login.php' in pg.url)
    login(pg, 'admin@voltshop.vn', 'sai1')
    for _ in range(4):
        login(pg, 'admin@voltshop.vn', 'sai')
    login(pg, 'admin@voltshop.vn', 'admin123')
    check('Khóa đăng nhập sau 5 lần sai mật khẩu', 'thử lại sau' in pg.content())
    ctx.close()

    ctx, pg = new_page()
    login(pg, sql("SELECT email FROM users WHERE status=0 LIMIT 1"), '123456')
    check('Tài khoản bị khóa không đăng nhập được', 'đang bị khóa' in pg.content())
    pg.goto(B + 'login.php?redirect=https://evil.example.com/')
    pg.fill('#email', 'khach@voltshop.vn')
    pg.fill('#password', '123456')
    pg.click('.auth-form form button[type=submit]')
    pg.wait_for_load_state('networkidle')
    check('Chống chuyển hướng ra ngoài sau đăng nhập', pg.url.startswith(B))
    before = pg.evaluate('document.querySelector("[data-cart-count]").textContent')
    r = pg.request.post(B + 'cart-action.php', form={'action': 'add', 'variant_id': '1'}, headers={'X-Requested-With': 'XMLHttpRequest'})
    pg.reload()
    check('POST không có CSRF token bị từ chối (419), giỏ không đổi', r.status == 419 and pg.evaluate('document.querySelector("[data-cart-count]").textContent') == before)
    ctx.close()

    # ================================================================ NHÂN VIÊN
    ctx, pg = new_page()
    login(pg, 'nhanvien@voltshop.vn', 'staff123')
    check('Nhân viên đăng nhập vào trang quản trị', '/admin/' in pg.url)
    pg.goto(B + 'admin/users.php')
    check('Nhân viên không vào được trang Tài khoản', 'users.php' not in pg.url)
    oid = sql("SELECT id FROM orders WHERE status='cancelled' LIMIT 1")
    pg.goto(B + 'admin/order-view.php?id=' + oid)
    post(pg, 'admin/order-view.php', {'id': oid, 'action': 'delete'})
    check('Nhân viên không xóa được đơn hàng', num("SELECT COUNT(*) FROM orders WHERE id=%s", (oid,)) == 1)
    ctx.close()

    # ================================================================ QUẢN TRỊ VIÊN
    ctx, pg = new_page(1440)
    login(pg, 'admin@voltshop.vn', 'admin123')
    pg.goto(B + 'admin/')
    check('Bảng điều khiển vẽ biểu đồ doanh thu', pg.locator('#revenueChart').count() == 1 and pg.evaluate('!!window.Chart'))

    # danh mục
    pg.goto(B + 'admin/categories.php')
    pg.fill('#name', 'Máy ảnh Test')
    pg.fill('#icon', 'camera')
    pg.click('form:has(input[value=save]) button')
    cid = sql("SELECT id FROM categories WHERE name='Máy ảnh Test'")
    check('Thêm danh mục', bool(cid) and sql("SELECT icon FROM categories WHERE id=%s", (cid,)) == 'camera')
    pg.goto(B + f'admin/categories.php?edit={cid}')
    pg.fill('#name', 'Máy ảnh')
    pg.click('form:has(input[value=save]) button')
    check('Sửa danh mục', sql("SELECT name FROM categories WHERE id=%s", (cid,)) == 'Máy ảnh')
    post(pg, 'admin/categories.php', {'action': 'delete', 'id': '1'})
    check('Không xóa được danh mục còn sản phẩm', num("SELECT COUNT(*) FROM categories WHERE id=1") == 1)

    # thương hiệu
    pg.goto(B + 'admin/brands.php')
    pg.fill('#name', 'Nova Test')
    pg.set_input_files('#logo', IMG2)
    pg.click('form:has(input[value=save]) button')
    bid = sql("SELECT id FROM brands WHERE name='Nova Test'")
    check('Thêm thương hiệu + upload logo', bool(bid) and sql("SELECT logo FROM brands WHERE id=%s", (bid,)).startswith('brands/'))

    # sản phẩm: biến thể + thông số + nhiều ảnh + TinyMCE
    pg.goto(B + 'admin/product-form.php')
    pg.wait_for_function('window.tinymce && tinymce.activeEditor && tinymce.activeEditor.initialized')
    pg.fill('#name', 'Máy ảnh Nova X1')
    pg.select_option('#category_id', cid)
    pg.select_option('#brand_id', bid)
    pg.fill('#short_description', 'Cảm biến 1 inch\nQuay 4K')
    pg.evaluate("tinymce.activeEditor.setContent('<h3>Giới thiệu</h3><p>Máy ảnh nhỏ gọn <strong>Nova X1</strong>.</p><script>alert(1)</script>')")
    rows = pg.locator('[data-repeater=variants] [data-row]')
    rows.nth(0).locator('[name$="[version]"]').fill('64GB')
    rows.nth(0).locator('[name$="[color]"]').fill('Đen')
    rows.nth(0).locator('[name$="[price]"]').fill('12.990.000')
    rows.nth(0).locator('[name$="[sale_price]"]').fill('11990000')
    rows.nth(0).locator('[name$="[stock]"]').fill('5')
    pg.click('[data-add-row=variants]')
    rows.nth(1).locator('[name$="[version]"]').fill('128GB')
    rows.nth(1).locator('[name$="[color]"]').fill('Bạc')
    rows.nth(1).locator('[name$="[price]"]').fill('14990000')
    rows.nth(1).locator('[name$="[stock]"]').fill('3')
    specs = pg.locator('[data-repeater=specs] [data-row]')
    specs.nth(0).locator('[name$="[spec_group]"]').fill('Camera')
    specs.nth(0).locator('[name$="[name]"]').fill('Cảm biến')
    specs.nth(0).locator('[name$="[value]"]').fill('1 inch')
    pg.set_input_files('input[name="images[]"]', [IMG1, IMG2, IMG3])
    check('Xem trước nhiều ảnh trước khi tải lên', pg.locator('#newPreview img').count() == 3)
    pg.click('.side-sticky button[type=submit].btn-primary')
    pg.wait_for_load_state('networkidle')
    npid = sql("SELECT id FROM products WHERE name='Máy ảnh Nova X1'")
    check('Thêm sản phẩm mới', bool(npid))
    check('Lưu 2 biến thể với giá / tồn kho riêng', sql("SELECT GROUP_CONCAT(CONCAT(version,'|',price,'|',IFNULL(sale_price,''),'|',stock) ORDER BY sort_order) FROM product_variants WHERE product_id=%s", (npid,)) == '64GB|12990000|11990000|5,128GB|14990000||3')
    check('Giá & tồn kho tổng hợp từ biến thể', sql("SELECT CONCAT(price,'|',sale_price,'|',stock) FROM products WHERE id=%s", (npid,)) == '12990000|11990000|8')
    check('Upload 3 ảnh cùng lúc, có 1 ảnh chính', num("SELECT COUNT(*) FROM product_images WHERE product_id=%s", (npid,)) == 3 and num("SELECT SUM(is_primary) FROM product_images WHERE product_id=%s", (npid,)) == 1)
    desc = sql("SELECT description FROM products WHERE id=%s", (npid,))
    check('Nội dung TinyMCE được lưu và lọc thẻ <script>', '<strong>Nova X1</strong>' in desc and '<script' not in desc)
    check('Lưu thông số kỹ thuật', sql("SELECT value FROM product_specs WHERE product_id=%s AND name='Cảm biến'", (npid,)) == '1 inch')
    pg.goto(B + 'product.php?slug=may-anh-nova-x1')
    check('Sản phẩm mới hiện ngoài website với 2 phiên bản', pg.locator('[data-version]').count() == 2 and pg.locator('.gallery-thumbs button').count() == 3)

    pg.goto(B + f'admin/product-form.php?id={npid}')
    pg.wait_for_function('window.tinymce && tinymce.activeEditor && tinymce.activeEditor.initialized')
    rows = pg.locator('[data-repeater=variants] [data-row]')
    rows.nth(1).locator('[data-remove-row]').click()
    rows.nth(0).locator('[name$="[sale_price]"]').fill('13990000')
    pg.click('.side-sticky button[type=submit].btn-primary')
    check('Báo lỗi khi giá khuyến mãi ≥ giá gốc', 'Giá khuyến mãi phải nhỏ hơn' in pg.content())
    pg.locator('[data-repeater=variants] [data-row]').nth(0).locator('[name$="[sale_price]"]').fill('10990000')
    last_img = pg.locator('input[name=primary_image]').last.get_attribute('value')
    pg.locator('input[name=primary_image]').last.check()
    first_del = pg.locator('input[name="delete_images[]"]').first.get_attribute('value')
    first_path = sql("SELECT image FROM product_images WHERE id=%s", (first_del,))
    pg.locator('input[name="delete_images[]"]').first.check()
    pg.click('.side-sticky button[type=submit].btn-primary')
    pg.wait_for_load_state('networkidle')
    check('Sửa sản phẩm: xóa biến thể, đổi giá', num("SELECT COUNT(*) FROM product_variants WHERE product_id=%s", (npid,)) == 1 and num("SELECT sale_price FROM products WHERE id=%s", (npid,)) == 10990000)
    check('Sửa sản phẩm: đổi ảnh chính, xóa 1 ảnh (xóa cả file)', sql("SELECT is_primary FROM product_images WHERE id=%s", (last_img,)) == '1' and num("SELECT COUNT(*) FROM product_images WHERE product_id=%s", (npid,)) == 2 and not (ROOT / 'uploads' / first_path).exists())

    # flash sale
    pg.goto(B + 'admin/flash-sale-form.php')
    pg.fill('#name', 'Flash Test')
    pg.check('#use_daily')
    pg.fill('#daily_start', '00:00')
    pg.fill('#daily_end', '23:59')
    pg.select_option('[data-repeater=items] select', npid)
    pg.locator('[data-repeater=items] [name$="[discount_percent]"]').fill('20')
    pg.locator('[data-repeater=items] [name$="[quantity]"]').fill('3')
    pg.click('.side-sticky button[type=submit]')
    fid = sql("SELECT id FROM flash_sales WHERE name='Flash Test'")
    check('Tạo chương trình Flash Sale có sản phẩm', bool(fid) and num("SELECT COUNT(*) FROM flash_sale_items WHERE flash_sale_id=%s", (fid,)) == 1)
    pg.goto(B + 'product.php?slug=may-anh-nova-x1')
    check('Sản phẩm hiện giá Flash Sale (giảm 20%)', money(pg.locator('.buybox [data-price-now]').inner_text()) == flash_price(10990000, 20) and pg.locator('.price-box.is-flash').count() == 1)

    # mã giảm giá
    pg.goto(B + 'admin/coupons.php')
    pg.fill('#code', 'testcode')
    pg.fill('#description', 'Mã kiểm thử')
    pg.select_option('#type', 'percent')
    pg.fill('#value', '15')
    pg.fill('#max_discount', '200000')
    pg.click('form:has(input[value=save]) button.btn-primary')
    check('Tạo mã giảm giá (tự viết hoa)', sql("SELECT CONCAT(type,'|',value,'|',max_discount) FROM coupons WHERE code='TESTCODE'") == 'percent|15|200000')
    pg.fill('#code', 'VOLT50K')
    pg.fill('#value', '1000')
    pg.click('form:has(input[value=save]) button.btn-primary')
    check('Không cho tạo mã trùng', 'đã tồn tại' in pg.content())

    # banner
    pg.goto(B + 'admin/banners.php')
    pg.fill('#title', 'Banner Test')
    pg.select_option('#position', 'side')
    pg.set_input_files('#image', IMG3)
    pg.click('form:has(input[value=save]) button.btn-primary')
    bnid = sql("SELECT id FROM banners WHERE title='Banner Test'")
    check('Thêm banner có ảnh', bool(bnid))
    bimg = sql("SELECT image FROM banners WHERE id=%s", (bnid,))
    post(pg, 'admin/banners.php', {'action': 'delete', 'id': bnid})
    check('Xóa banner (xóa cả file ảnh)', num("SELECT COUNT(*) FROM banners WHERE id=%s", (bnid,)) == 0 and not (ROOT / 'uploads' / bimg).exists())

    # xử lý đơn hàng
    poid = sql("SELECT id FROM orders WHERE status='pending' ORDER BY id LIMIT 1")
    pg.goto(B + f'admin/order-view.php?id={poid}')
    post(pg, 'admin/order-view.php', {'id': poid, 'action': 'status', 'status': 'completed'})
    check('Không cho nhảy cóc trạng thái (chờ xác nhận → hoàn thành)', sql("SELECT status FROM orders WHERE id=%s", (poid,)) == 'pending')
    for st in ('confirmed', 'shipping', 'completed'):
        pg.goto(B + f'admin/order-view.php?id={poid}')
        pg.locator(f'form:has(input[name=status][value={st}]) button').click()
        pg.wait_for_load_state('networkidle')
    check('Xử lý đơn theo luồng: xác nhận → giao → hoàn thành', sql("SELECT CONCAT(status,'|',payment_status) FROM orders WHERE id=%s", (poid,)) == 'completed|paid')
    check('Mỗi bước được ghi lịch sử', num("SELECT COUNT(DISTINCT status) FROM order_histories WHERE order_id=%s", (poid,)) >= 4)

    # bài viết
    pg.goto(B + 'admin/post-form.php')
    pg.wait_for_function('window.tinymce && tinymce.activeEditor && tinymce.activeEditor.initialized')
    pg.fill('#title', 'Bài viết kiểm thử tự động')
    pg.fill('#topic', 'Đánh giá')
    pg.evaluate("tinymce.activeEditor.setContent('<p>Nội dung bài viết kiểm thử đủ dài để lưu lại.</p>')")
    pg.check('#st-draft')
    pg.click('.side-sticky button.btn-primary')
    pg.wait_for_load_state('networkidle')
    slug = sql("SELECT slug FROM posts WHERE title='Bài viết kiểm thử tự động'")
    r = pg.goto(B + 'post.php?slug=' + slug)
    check('Bài viết nháp không hiện ngoài website', bool(slug) and r.status == 404)

    # đánh giá: ẩn
    rid = sql("SELECT id FROM reviews WHERE status=1 AND user_id=3 LIMIT 1")
    pg.goto(B + 'admin/reviews.php')
    post(pg, 'admin/reviews.php', {'action': 'toggle_status', 'id': rid})
    check('Ẩn đánh giá', sql("SELECT status FROM reviews WHERE id=%s", (rid,)) == '0')

    # tài khoản
    pg.goto(B + 'admin/user-form.php')
    pg.fill('#full_name', 'Nhân Viên Mới')
    pg.fill('#email', 'nv.moi@voltshop.vn')
    pg.fill('#password', 'nhanvien1')
    pg.check('#role-staff')
    pg.click('main form .panel-body.border-top button.btn-primary')
    pg.wait_for_load_state('networkidle')
    check('Admin tạo tài khoản nhân viên', sql("SELECT role FROM users WHERE email='nv.moi@voltshop.vn'") == 'staff')

    # upload ảnh trong trình soạn thảo
    r = pg.request.post(B + 'admin/upload-editor.php', multipart={'file': {'name': 'shell.jpg', 'mimeType': 'image/jpeg', 'buffer': FAKE.read_bytes()}},
                        headers={'X-CSRF-Token': pg.evaluate('window.APP.csrf'), 'X-Requested-With': 'XMLHttpRequest'})
    check('Upload ảnh TinyMCE từ chối file giả ảnh', r.status == 422)

    # xóa sản phẩm, thương hiệu, danh mục vừa tạo
    imgs = sql("SELECT image FROM product_images WHERE product_id=%s", (npid,)).split('\n')
    post(pg, 'admin/products.php', {'action': 'delete', 'id': npid})
    check('Xóa sản phẩm (xóa cả ảnh trên ổ đĩa)', num("SELECT COUNT(*) FROM products WHERE id=%s", (npid,)) == 0 and not any((ROOT / 'uploads' / i).exists() for i in imgs))
    post(pg, 'admin/brands.php', {'action': 'delete', 'id': bid})
    post(pg, 'admin/categories.php', {'action': 'delete', 'id': cid})
    check('Xóa thương hiệu và danh mục trống', num("SELECT COUNT(*) FROM brands WHERE id=%s", (bid,)) == 0 and num("SELECT COUNT(*) FROM categories WHERE id=%s", (cid,)) == 0)
    post(pg, 'admin/flash-sales.php', {'action': 'delete', 'id': fid})
    check('Xóa chương trình Flash Sale', num("SELECT COUNT(*) FROM flash_sales WHERE id=%s", (fid,)) == 0)
    ctx.close()

    # giao diện mobile
    ctx, pg = new_page(390)
    pg.goto(B)
    check('Mobile: thanh điều hướng dưới cùng hiển thị', pg.locator('.mobile-nav').is_visible())
    check('Mobile: không bị tràn ngang', pg.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'))
    pg.locator('.site-header [data-bs-target="#catDrawer"]').click()
    pg.wait_for_timeout(500)
    check('Mobile: mở menu danh mục dạng ngăn kéo', pg.locator('#catDrawer.show').count() == 1)
    ctx.close()

    check('Không có lỗi JavaScript trong suốt quá trình', not js_errors, js_errors[:3])
    br.close()

passed = sum(1 for _, ok in results if ok)
print(f'\nKẾT QUẢ: {passed}/{len(results)} PASS')
if passed != len(results):
    print('Các mục lỗi:', [n for n, ok in results if not ok])
