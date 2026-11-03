-- =====================================================================
--  VOLTSHOP - CẤU TRÚC CƠ SỞ DỮ LIỆU (17 bảng)
--  MySQL 5.7+ / MariaDB 10.3+, bảng mã utf8mb4
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS contacts, posts, wishlists, reviews, order_histories, order_items, orders,
    banners, coupons, flash_sale_items, flash_sales, product_specs, product_images, product_variants,
    products, brands, categories, users;

-- Tài khoản: admin (quản trị), staff (nhân viên), customer (khách hàng)
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(20)  NULL,
    address     VARCHAR(255) NULL,
    avatar      VARCHAR(255) NULL,
    role        ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
    status      TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = hoạt động, 0 = bị khóa',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh mục sản phẩm (Điện thoại, Laptop...)
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL,
    icon        VARCHAR(50)  NOT NULL DEFAULT 'grid' COMMENT 'tên icon Bootstrap Icons',
    description VARCHAR(255) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    status      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thương hiệu (Apple, Samsung...)
CREATE TABLE brands (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL,
    logo        VARCHAR(255) NULL,
    color       CHAR(7) NOT NULL DEFAULT '#1844f5' COMMENT 'màu nhận diện hiển thị ở thẻ thương hiệu',
    description VARCHAR(255) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    status      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_brands_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sản phẩm. price / sale_price / stock / sold là giá trị TỔNG HỢP từ các biến thể
-- (tự cập nhật mỗi khi lưu biến thể hoặc có đơn hàng) để lọc, sắp xếp nhanh.
CREATE TABLE products (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id       INT UNSIGNED NOT NULL,
    brand_id          INT UNSIGNED NOT NULL,
    name              VARCHAR(200) NOT NULL,
    slug              VARCHAR(220) NOT NULL,
    short_description TEXT NULL COMMENT 'đặc điểm nổi bật, mỗi dòng một ý',
    description       MEDIUMTEXT NULL COMMENT 'HTML từ trình soạn thảo',
    promotions        TEXT NULL COMMENT 'khuyến mãi, mỗi dòng một ưu đãi',
    warranty          VARCHAR(100) NULL,
    price             INT UNSIGNED NOT NULL DEFAULT 0,
    sale_price        INT UNSIGNED NULL,
    stock             INT NOT NULL DEFAULT 0,
    sold              INT NOT NULL DEFAULT 0,
    views             INT NOT NULL DEFAULT 0,
    is_featured       TINYINT(1) NOT NULL DEFAULT 0,
    is_new            TINYINT(1) NOT NULL DEFAULT 0,
    is_hot            TINYINT(1) NOT NULL DEFAULT 0,
    installment       TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'hỗ trợ trả góp 0%',
    status            TINYINT(1) NOT NULL DEFAULT 1,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_products_slug (slug),
    KEY idx_products_cat (category_id, status),
    KEY idx_products_brand (brand_id, status),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Biến thể: phiên bản (dung lượng / cấu hình) x màu sắc, mỗi biến thể có giá và tồn kho riêng
CREATE TABLE product_variants (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    version     VARCHAR(80) NOT NULL DEFAULT '',
    color       VARCHAR(60) NOT NULL DEFAULT '',
    color_hex   CHAR(7) NULL,
    price       INT UNSIGNED NOT NULL,
    sale_price  INT UNSIGNED NULL,
    stock       INT NOT NULL DEFAULT 0,
    sold        INT NOT NULL DEFAULT 0,
    sort_order  INT NOT NULL DEFAULT 0,
    KEY idx_variants_product (product_id),
    CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nhiều ảnh cho một sản phẩm
CREATE TABLE product_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    image       VARCHAR(255) NOT NULL,
    is_primary  TINYINT(1) NOT NULL DEFAULT 0,
    sort_order  INT NOT NULL DEFAULT 0,
    KEY idx_images_product (product_id),
    CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thông số kỹ thuật (nhóm - tên - giá trị), dùng cho trang chi tiết và so sánh
CREATE TABLE product_specs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    spec_group  VARCHAR(80) NOT NULL DEFAULT 'Thông số',
    name        VARCHAR(100) NOT NULL,
    value       VARCHAR(255) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    KEY idx_specs_product (product_id),
    CONSTRAINT fk_specs_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chương trình Flash Sale. Có thể giới hạn khung giờ lặp lại hằng ngày (daily_start - daily_end)
CREATE TABLE flash_sales (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    starts_at   DATETIME NOT NULL,
    ends_at     DATETIME NOT NULL,
    daily_start TIME NULL,
    daily_end   TIME NULL,
    status      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flash_sale_items (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    flash_sale_id    INT UNSIGNED NOT NULL,
    product_id       INT UNSIGNED NOT NULL,
    discount_percent TINYINT UNSIGNED NOT NULL,
    quantity         INT NOT NULL COMMENT 'số suất giá sốc',
    sold             INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_flash_item (flash_sale_id, product_id),
    CONSTRAINT fk_flash_items_sale FOREIGN KEY (flash_sale_id) REFERENCES flash_sales(id) ON DELETE CASCADE,
    CONSTRAINT fk_flash_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mã giảm giá
CREATE TABLE coupons (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code         VARCHAR(30) NOT NULL,
    description  VARCHAR(255) NULL,
    type         ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
    value        INT UNSIGNED NOT NULL,
    max_discount INT UNSIGNED NULL COMMENT 'giảm tối đa (với loại %)',
    min_order    INT UNSIGNED NOT NULL DEFAULT 0,
    usage_limit  INT UNSIGNED NULL,
    used_count   INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at    DATETIME NULL,
    ends_at      DATETIME NULL,
    status       TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Banner trang chủ: hero (slider lớn), side (cột phải), promo (dải quảng cáo)
CREATE TABLE banners (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    subtitle    VARCHAR(255) NULL,
    image       VARCHAR(255) NOT NULL,
    link        VARCHAR(255) NULL,
    position    ENUM('hero','side','promo') NOT NULL DEFAULT 'hero',
    sort_order  INT NOT NULL DEFAULT 0,
    status      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đơn hàng
CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL,
    user_id         INT UNSIGNED NULL,
    full_name       VARCHAR(100) NOT NULL,
    phone           VARCHAR(20) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    address         VARCHAR(255) NOT NULL,
    delivery_method ENUM('ship','store') NOT NULL DEFAULT 'ship',
    store_name      VARCHAR(150) NULL,
    note            VARCHAR(500) NULL,
    subtotal        INT UNSIGNED NOT NULL,
    discount        INT UNSIGNED NOT NULL DEFAULT 0,
    coupon_code     VARCHAR(30) NULL,
    shipping_fee    INT UNSIGNED NOT NULL DEFAULT 0,
    total           INT UNSIGNED NOT NULL,
    payment_method  ENUM('cod','bank') NOT NULL DEFAULT 'cod',
    payment_status  ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    status          ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
    cancel_reason   VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_code (code),
    KEY idx_orders_status (status),
    KEY idx_orders_created (created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dòng sản phẩm trong đơn: LƯU LẠI tên, phiên bản, giá tại thời điểm mua
CREATE TABLE order_items (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id       INT UNSIGNED NOT NULL,
    product_id     INT UNSIGNED NULL,
    variant_id     INT UNSIGNED NULL,
    flash_item_id  INT UNSIGNED NULL,
    product_name   VARCHAR(200) NOT NULL,
    variant_label  VARCHAR(150) NULL,
    image          VARCHAR(255) NULL,
    price          INT UNSIGNED NOT NULL,
    original_price INT UNSIGNED NOT NULL,
    quantity       INT UNSIGNED NOT NULL,
    KEY idx_items_order (order_id),
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    CONSTRAINT fk_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    CONSTRAINT fk_items_flash FOREIGN KEY (flash_item_id) REFERENCES flash_sale_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lịch sử trạng thái đơn hàng (hiển thị dòng thời gian theo dõi đơn)
CREATE TABLE order_histories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED NOT NULL,
    status      VARCHAR(20) NOT NULL,
    note        VARCHAR(255) NULL,
    user_id     INT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_histories_order (order_id),
    CONSTRAINT fk_histories_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_histories_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đánh giá sản phẩm (mỗi người 1 lần / sản phẩm)
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     TEXT NULL,
    status      TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (product_id, user_id),
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh sách yêu thích
CREATE TABLE wishlists (
    user_id     INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),
    CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wish_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tin công nghệ
CREATE TABLE posts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    title       VARCHAR(255) NOT NULL,
    slug        VARCHAR(255) NOT NULL,
    topic       VARCHAR(50) NOT NULL DEFAULT 'Tin mới',
    thumbnail   VARCHAR(255) NULL,
    excerpt     VARCHAR(400) NULL,
    content     MEDIUMTEXT NULL,
    views       INT NOT NULL DEFAULT 0,
    status      ENUM('published','draft') NOT NULL DEFAULT 'published',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_posts_slug (slug),
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Liên hệ từ khách hàng
CREATE TABLE contacts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    phone       VARCHAR(20) NULL,
    subject     VARCHAR(200) NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
