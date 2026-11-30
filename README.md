# VoltShop – Website bán đồ công nghệ

Bài tập nhóm cuối kỳ môn **Lập trình Web**. Chủ đề: *Website bán hàng* – điện thoại, laptop, máy tính bảng, đồng hồ, tai nghe, loa, màn hình, phụ kiện, chia theo **danh mục** và **thương hiệu** giống các chuỗi bán lẻ lớn (CellphoneS, FPT Shop…), có **Flash Sale theo khung giờ**, **mã giảm giá**, **trả góp 0%**, **so sánh sản phẩm**.

- Backend: **PHP 7.4+ (thuần, PDO)** + **MySQL / MariaDB**
- Frontend: **Bootstrap 5.3**, Bootstrap Icons, Chart.js 4, TinyMCE 7 – để sẵn trong `assets/vendor`, chạy được khi không có mạng
- Font: **Be Vietnam Pro** (nội dung) + **Chakra Petch** (tiêu đề, giá, đồng hồ đếm ngược) – hỗ trợ đầy đủ tiếng Việt
- Dữ liệu mẫu: **76 sản phẩm thật** của 20 hãng, **308 biến thể** (dung lượng × màu), **259 ảnh**, 169 đơn hàng trong 12 tháng, 4 khung giờ Flash Sale, 7 mã giảm giá, 12 banner, 8 bài viết

* Ảnh sản phẩm và banner là **hình minh họa tự vẽ** (không dùng ảnh / logo thương hiệu), giá chỉ mang tính tham khảo.

---

## 1. Chức năng

### Trang người dùng
| Chức năng | File |
|---|---|
| Trang chủ: menu danh mục nhiều cấp (hãng, mức giá, bán chạy), banner trượt có tab, mã giảm giá (bấm để sao chép), **Flash Sale đếm ngược** + thanh "còn x suất", khối sản phẩm theo từng danh mục kèm chip thương hiệu, thương hiệu nổi bật, sản phẩm đã xem, tin công nghệ | `index.php` |
| Danh sách: lọc **danh mục, nhiều hãng, khoảng giá, đang giảm, còn hàng**, tìm kiếm, 6 kiểu sắp xếp, **phân trang**, bộ lọc trượt trên mobile | `products.php` |
| Gợi ý tìm kiếm tức thì (AJAX, điều hướng bằng phím mũi tên) | `api/search.php` |
| Chi tiết: thư viện nhiều ảnh, **chọn phiên bản & màu (giá, tồn kho đổi theo biến thể)**, giá Flash Sale + đếm ngược, khuyến mãi, **bảng tính trả góp 0%**, thông số kỹ thuật, đánh giá sao (biểu đồ phân bố, nhãn "Đã mua"), sản phẩm tương tự / cùng hãng | `product.php` |
| Flash Sale: các khung giờ trong ngày, đang diễn ra / sắp diễn ra | `flash-sale.php` |
| **So sánh** tối đa 3 sản phẩm cùng danh mục, tô sáng thông số khác nhau | `compare.php`, `api/compare.php` |
| Giỏ hàng (AJAX), **mã giảm giá** (% / số tiền, đơn tối thiểu, số lượt, hạn dùng, mỗi khách 1 lần), thanh "mua thêm để freeship" | `cart.php`, `cart-action.php` |
| Đặt hàng: **giao tận nơi hoặc nhận tại cửa hàng**, COD / chuyển khoản, dùng **transaction + khóa dòng** để không bán vượt kho, vượt suất Flash Sale, vượt lượt mã | `checkout.php` |
| Đơn hàng của tôi (lọc trạng thái), chi tiết + **dòng thời gian**, tự hủy khi còn "Chờ xác nhận" (hoàn kho, hoàn suất, hoàn lượt mã) | `orders.php`, `order.php` |
| **Tra cứu đơn** bằng mã đơn + số điện thoại (không cần đăng nhập) | `orders.php` |
| Tài khoản: **hạng thành viên** (Bạc / Vàng / Kim cương theo chi tiêu), điểm, thống kê, yêu thích, hồ sơ + ảnh đại diện, đổi mật khẩu | `account.php`, `wishlist.php`, `profile.php` |
| Đăng ký, đăng nhập (khóa 60 giây sau 5 lần sai), đăng xuất | `register.php`, `login.php`, `logout.php` |
| Tin công nghệ: lọc chủ đề, tìm kiếm, phân trang | `blog.php`, `post.php` |
| Liên hệ, hệ thống cửa hàng, chính sách, đăng ký nhận tin | `contact.php` |
| Responsive: thanh điều hướng dưới cùng, menu ngăn kéo, thanh "Mua ngay" dính trên mobile | toàn site |

### Trang quản trị (`/admin`)
| Chức năng | File | Quyền |
|---|---|---|
| Bảng điều khiển: doanh thu 12 tháng (biểu đồ), doanh thu theo danh mục, đơn theo trạng thái, Flash Sale hôm nay, bán chạy, sắp hết hàng | `admin/index.php` | Admin, Nhân viên |
| CRUD sản phẩm: **biến thể** (phiên bản × màu, giá, giá KM, tồn kho), **thông số kỹ thuật**, **upload nhiều ảnh** (kéo thả, xem trước, ảnh chính, xóa), **TinyMCE**, nhãn nổi bật / mới / hot / trả góp | `admin/products.php`, `admin/product-form.php` | Admin, Nhân viên |
| CRUD danh mục (biểu tượng), thương hiệu (logo, màu) – không xóa được khi còn sản phẩm | `admin/categories.php`, `admin/brands.php` | Admin, Nhân viên |
| CRUD **Flash Sale**: thời gian hiệu lực + khung giờ lặp mỗi ngày, sản phẩm, % giảm, số suất | `admin/flash-sales.php`, `admin/flash-sale-form.php` | Admin, Nhân viên |
| CRUD **mã giảm giá**, **banner** trang chủ (upload ảnh, vị trí, thứ tự, bật/tắt) | `admin/coupons.php`, `admin/banners.php` | Admin, Nhân viên |
| Đơn hàng: lọc, tìm, xử lý theo luồng, đánh dấu đã thu tiền, lịch sử xử lý, in đơn | `admin/orders.php`, `admin/order-view.php` | Admin, Nhân viên (xóa đơn: chỉ Admin) |
| CRUD tin công nghệ (TinyMCE, chèn ảnh, chủ đề, nháp), kiểm duyệt đánh giá, hộp thư liên hệ | `admin/posts.php`, `admin/post-form.php`, `admin/reviews.php`, `admin/contacts.php` | Admin, Nhân viên |
| CRUD tài khoản + **phân quyền**, khóa / mở khóa | `admin/users.php`, `admin/user-form.php` | **Chỉ Admin** |

### Phân quyền
| Vai trò | Được làm gì |
|---|---|
| `admin` – Quản trị viên | Toàn quyền, kể cả quản lý tài khoản, phân quyền, xóa đơn |
| `staff` – Nhân viên | Vào trang quản trị: sản phẩm, danh mục, hãng, khuyến mãi, đơn hàng, bài viết, đánh giá, liên hệ |
| `customer` – Khách hàng | Mua hàng, theo dõi đơn, đánh giá, yêu thích. Vào `/admin` nhận lỗi 403 |

---

## 2. Cài đặt trên máy (XAMPP)

1. Cài [XAMPP](https://www.apachefriends.org/) (PHP 8.x). Mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL**.
2. Chép cả thư mục `voltshop` vào `C:\xampp\htdocs\` (macOS: `/Applications/XAMPP/htdocs/`).
3. Mở <http://localhost/phpmyadmin>:
   - Bấm **New**, đặt tên CSDL `voltshop`, chọn bảng mã `utf8mb4_unicode_ci`, bấm **Create**.
   - Chọn CSDL `voltshop`, tab **Import**, chọn file `database/voltshop.sql`, bấm **Import** (hoặc **Go**).
4. Mở trình duyệt: <http://localhost/voltshop/>

Nếu MySQL có mật khẩu hoặc tên CSDL khác, sửa trong `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'voltshop');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Tài khoản dùng thử
| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@voltshop.vn` | `admin123` |
| Nhân viên | `nhanvien@voltshop.vn` | `staff123` |
| Khách hàng (có lịch sử mua, hạng Kim cương) | `khach@voltshop.vn` | `123456` |

Trang đăng nhập có ô "Tài khoản dùng thử" bấm để đăng nhập nhanh khi demo. Tắt bằng `SHOW_DEMO_ACCOUNTS` trong `config/config.php`.

### Mã giảm giá để demo
`VOLT50K` (đơn từ 500K) · `TECH10` (10%, tối đa 300K, đơn từ 2 triệu) · `SINHVIEN5` · `LAPTOP500` · `CHAOBANMOI` · `FLASH100` (đã hết lượt) · `BLACKFRIDAY` (đã hết hạn)

> Dữ liệu mẫu dùng ngày **tương đối** (`NOW() - INTERVAL ...`): biểu đồ, đơn hàng, mã giảm giá luôn "mới" tại thời điểm import. Flash Sale có 4 khung giờ phủ cả ngày (00–10h, 10–14h, 14–20h, 20–24h) và chạy 60 ngày kể từ lúc import, nên lúc nào demo cũng có phiên đang diễn ra. Muốn làm mới dữ liệu trước buổi demo, chỉ cần import lại `database/voltshop.sql`.

---

## 3. Deploy lên hosting miễn phí (InfinityFree)

1. Đăng ký tại <https://www.infinityfree.com>, tạo **Hosting Account** với tên miền miễn phí (vd: `voltshop.infinityfreeapp.com`).
2. **Control Panel** > **MySQL Databases**: tạo CSDL. Ghi lại **MySQL Host**, **Database Name**, **Username**, **Password**.
3. Mở **phpMyAdmin** của CSDL đó > **Import** > chọn `database/voltshop.sql` > **Go**.
4. Sửa `config/config.php` theo 4 thông tin ở bước 2.
5. **File Manager** (hoặc FileZilla), mở `htdocs`, tải **toàn bộ nội dung bên trong** thư mục `voltshop` lên (để `index.php` nằm ngay trong `htdocs`).
6. Mở tên miền để kiểm tra. Nếu CSS/ảnh không hiện, đặt `define('BASE_URL_OVERRIDE', '/');` trong `config/config.php`.

---

## 4. Cấu trúc thư mục

```
voltshop/
├── index.php, products.php, product.php, flash-sale.php, compare.php
├── cart.php, cart-action.php, checkout.php, order.php, orders.php
├── account.php, profile.php, wishlist.php, login.php, register.php, logout.php
├── blog.php, post.php, contact.php
├── api/                      # AJAX: search.php, wishlist.php, compare.php
├── admin/                    # trang quản trị
│   ├── includes/             # khởi tạo + bố cục admin (chặn người không có quyền)
│   ├── index.php             # bảng điều khiển
│   ├── products.php, product-form.php
│   ├── categories.php, brands.php
│   ├── flash-sales.php, flash-sale-form.php, coupons.php, banners.php
│   ├── orders.php, order-view.php
│   ├── posts.php, post-form.php, reviews.php, contacts.php
│   ├── users.php, user-form.php
│   └── upload-editor.php     # nhận ảnh chèn từ TinyMCE
├── config/                   # config.php (CSDL, phí ship, cửa hàng, hạng thành viên…), database.php (PDO)
├── includes/
│   ├── init.php              # được require ở đầu mọi trang
│   ├── functions.php         # escape, CSRF, phân trang, upload, slug, trạng thái đơn…
│   ├── auth.php              # đăng nhập, phân quyền
│   ├── catalog.php           # truy vấn sản phẩm, TÍNH GIÁ (gốc → KM → Flash Sale), Flash Sale, mã giảm giá
│   ├── cart.php              # giỏ hàng theo biến thể
│   ├── order-helpers.php     # hủy đơn (hoàn kho / suất / lượt mã), dòng thời gian
│   ├── components.php        # thẻ sản phẩm, menu danh mục, đếm ngược, sao, avatar…
│   └── header.php, footer.php, account-nav.php, auth-side.php
├── assets/css/style.css, admin.css · assets/js/main.js, admin.js · assets/vendor/
├── uploads/                  # ảnh sản phẩm, banner, bài viết, avatar (đã chặn chạy file .php)
├── database/voltshop.sql     # cấu trúc + dữ liệu mẫu (import file này)
├── database/schema.sql       # chỉ cấu trúc bảng
├── docs/erd.png              # sơ đồ quan hệ CSDL (dùng cho slide báo cáo)
└── tests/e2e_test.py         # 107 kiểm tra tự động
```

---

## 5. Cơ sở dữ liệu (17 bảng)

Sơ đồ: `docs/erd.png`

| Bảng | Vai trò |
|---|---|
| `users` | Tài khoản, vai trò `admin/staff/customer`, trạng thái khóa |
| `categories`, `brands` | Danh mục (có biểu tượng), thương hiệu (logo, màu) |
| `products` | Sản phẩm; `price/sale_price/stock/sold` là giá trị **tổng hợp từ biến thể** để lọc, sắp xếp nhanh |
| `product_variants` | **Biến thể** phiên bản × màu, mỗi biến thể có giá, giá KM, tồn kho, đã bán riêng |
| `product_images`, `product_specs` | Nhiều ảnh / sản phẩm; thông số theo nhóm (dùng cho so sánh) |
| `flash_sales`, `flash_sale_items` | Chương trình Flash Sale (khung giờ lặp mỗi ngày) và sản phẩm: % giảm, số suất, đã bán |
| `coupons` | Mã giảm giá: loại %, số tiền, giảm tối đa, đơn tối thiểu, số lượt, hạn |
| `banners` | Banner trang chủ: slider, cột phải, dải quảng cáo |
| `orders`, `order_items` | Đơn hàng (giao / nhận tại CH, mã giảm, phí ship) và dòng hàng – **lưu tên, phiên bản, giá tại thời điểm mua** |
| `order_histories` | Lịch sử trạng thái đơn → dòng thời gian theo dõi |
| `reviews`, `wishlists` | Đánh giá 1–5 sao (mỗi người 1 lần / sản phẩm), danh sách yêu thích |
| `posts`, `contacts` | Tin công nghệ (chủ đề, nháp/đăng), liên hệ & đăng ký nhận tin |

**Cách tính giá:** giá gốc → giá khuyến mãi của biến thể → nếu sản phẩm thuộc phiên Flash Sale đang diễn ra và còn suất: giá × (100% − % giảm), làm tròn xuống nghìn. Giá luôn tính lại ở server (không tin dữ liệu trình duyệt gửi lên).

---

## 6. Kiểm thử tự động

`tests/e2e_test.py` mở trình duyệt thật và chạy **107 kiểm tra**: lọc / sắp xếp / phân trang, chọn biến thể đổi giá, thêm giỏ AJAX, vượt tồn kho, mã giảm giá (sai, hết hạn, hết lượt, dùng lại), đặt hàng (trừ kho đúng biến thể, tăng suất Flash Sale, tăng lượt mã), hủy đơn (hoàn lại tất cả), nhận tại cửa hàng, tra cứu đơn, yêu thích, so sánh, đánh giá, đăng ký, hồ sơ, phân quyền (khách 403, nhân viên không vào Tài khoản / không xóa đơn), CRUD danh mục / hãng / sản phẩm (biến thể, thông số, 3 ảnh, TinyMCE) / Flash Sale / mã / banner / bài viết / tài khoản, xử lý đơn theo luồng, giao diện mobile; và các phép thử SQL Injection, XSS, CSRF, upload file giả ảnh, khóa đăng nhập, chống chuyển hướng ra ngoài.

```bash
pip install playwright pymysql pillow
python -m playwright install chromium
python tests/e2e_test.py        # kết quả cuối: 107/107 PASS
```

Bài kiểm thử có ghi vào CSDL (và đổi khung giờ Flash Sale để luôn có phiên đang chạy), chạy xong hãy **import lại `database/voltshop.sql`** trước khi demo. Đã chạy đạt cả với chế độ SQL nghiêm ngặt của MySQL 8 (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`).

---

## 7. Bảo mật đã áp dụng
- **SQL Injection**: mọi truy vấn dùng PDO prepared statement; tham số sắp xếp lấy từ danh sách cho phép.
- **XSS**: in dữ liệu qua `e()` (htmlspecialchars); nội dung editor được lọc thẻ / thuộc tính nguy hiểm bằng `sanitize_html()`.
- **CSRF**: mọi form POST và request AJAX có token, kiểm tra bằng `verify_csrf()`; đăng xuất cũng cần token.
- **Mật khẩu**: `password_hash()` (bcrypt) / `password_verify()`; khóa đăng nhập 60 giây sau 5 lần sai.
- **Session**: cookie `HttpOnly` + `SameSite=Lax`, đổi session id khi đăng nhập / đổi mật khẩu.
- **Upload**: kiểm tra loại ảnh thật bằng nội dung file, giới hạn dung lượng, đổi tên ngẫu nhiên, `.htaccess` chặn chạy PHP trong `uploads/`; các thư mục `config/ includes/ database/ tests/` bị chặn truy cập trực tiếp.
- **Phân quyền** kiểm tra ở server cho từng trang admin, không chỉ ẩn menu.
- **Đồng thời**: đặt hàng trong transaction với `SELECT ... FOR UPDATE` trên biến thể, suất Flash Sale và mã giảm giá.
- **Chuyển hướng an toàn**: chỉ cho phép quay về đường dẫn nội bộ sau đăng nhập.
