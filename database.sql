-- =============================================================
-- Primus Store — MySQL Schema + Seeder (Laragon, MySQL 8)
-- Sumber: database_design.md (berbasis prd.md & usecase.jpg)
-- Impor: laragon bin/mysql/... atau `mysql -u root < database.sql`
-- =============================================================

CREATE DATABASE IF NOT EXISTS primus_store
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE primus_store;

SET NAMES utf8mb4;

-- Hapus tabel satu per satu. Urut: ANAK dulu -> INDUK, sehingga
-- tidak ada DROP yang terhalang FK (FOREIGN_KEY_CHECKS bersifat
-- per-koneksi dan tidak diandalkan).
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS cs_tickets;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS shipments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS variant_tags;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS skus;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS addresses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS zones;
DROP TABLE IF EXISTS couriers;
DROP TABLE IF EXISTS vouchers;

-- Baris 2: FK on, buat tabel INDUK dulu lalu ANAK.

-- =============================================================
-- 1. AUTH
-- =============================================================
CREATE TABLE users (
  id                BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name              VARCHAR(100)     NOT NULL,
  email             VARCHAR(190)     NOT NULL,
  password_hash     VARCHAR(255)     NOT NULL COMMENT 'bcrypt/argon2',
  role              ENUM('customer','admin') NOT NULL DEFAULT 'customer' COMMENT '1 super-admin (A4)',
  status            ENUM('active','locked')   NOT NULL DEFAULT 'active',
  failed_login_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  remember_token    VARCHAR(100)     NULL,
  reset_token_hash  VARCHAR(255)     NULL COMMENT 'reset password satu-kali-pakai',
  created_at        TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_status (status)
) ENGINE=InnoDB;

-- =============================================================
-- 2. PENGIRIMAN (dibuat duluan karena FK dari addresses/orders)
-- =============================================================
CREATE TABLE couriers (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100)   NOT NULL,
  region      VARCHAR(100)   NOT NULL COMMENT 'wilayah',
  phone       VARCHAR(20)    NULL,
  is_active   BOOLEAN        NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_couriers_region (region),
  KEY idx_couriers_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE zones (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(100)    NOT NULL COMMENT 'zona pickup sederhana (A3)',
  base_rate      DECIMAL(14,0)   NOT NULL DEFAULT 0 COMMENT 'tarif dasar per zona, Rp bulat (A1)',
  per_gram_rate  DECIMAL(10,0)   NOT NULL DEFAULT 0 COMMENT 'tambahan per gram, Rp',
  is_cod_area    BOOLEAN         NOT NULL DEFAULT FALSE COMMENT 'area COD tercatat (FR-032)',
  is_active      BOOLEAN         NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_zones_name (name)
) ENGINE=InnoDB;

-- =============================================================
-- 3. ALAMAT
-- =============================================================
CREATE TABLE addresses (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         BIGINT UNSIGNED NOT NULL,
  recipient_name  VARCHAR(100)    NOT NULL,
  contact_phone   VARCHAR(20)     NOT NULL,
  address         VARCHAR(255)    NOT NULL,
  city            VARCHAR(100)    NOT NULL,
  zone_id         BIGINT UNSIGNED NOT NULL,
  is_default      BOOLEAN         NOT NULL DEFAULT FALSE,
  is_active       BOOLEAN         NOT NULL DEFAULT TRUE COMMENT 'hapus ter-order -> nonaktifkan (FR-035)',
  deleted_at      TIMESTAMP       NULL DEFAULT NULL,
  created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_addr_user (user_id),
  KEY idx_addr_user_default (user_id, is_default),
  KEY idx_addr_zone (zone_id),
  CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_addr_zone FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- 4. KATALOG
-- =============================================================
CREATE TABLE categories (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100)    NOT NULL,
  parent_id  BIGINT UNSIGNED NULL COMMENT 'NULL = level 1; max 2 level (FR-008)',
  is_active  BOOLEAN         NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  KEY idx_categories_parent (parent_id),
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tags (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(50)     NOT NULL,
  type       ENUM('difficulty','material','other') NOT NULL,
  is_active  BOOLEAN         NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tags_type_name (type, name)
) ENGINE=InnoDB;

CREATE TABLE products (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(190)    NOT NULL,
  description  TEXT            NULL,
  category_id  BIGINT UNSIGNED NOT NULL,
  price        DECIMAL(14,0)   NOT NULL COMMENT 'harga induk ref, Rp bulat (A1)',
  weight_grams INT UNSIGNED    NOT NULL DEFAULT 0,
  status       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  is_active    BOOLEAN         NOT NULL DEFAULT TRUE,
  deleted_at   TIMESTAMP      NULL DEFAULT NULL,
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_category (category_id),
  KEY idx_products_status (status),
  KEY idx_products_price (price),
  FULLTEXT KEY ft_products_search (name, description) COMMENT 'pencarian MVP (FR-011)',
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  BIGINT UNSIGNED NOT NULL,
  url         VARCHAR(255)    NOT NULL,
  is_primary  BOOLEAN         NOT NULL DEFAULT FALSE,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_images_product (product_id),
  KEY idx_images_product_primary (product_id, is_primary),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  BIGINT UNSIGNED NOT NULL,
  name        VARCHAR(100)    NOT NULL COMMENT 'label kombinasi, mis. Expert-Kayu',
  price       DECIMAL(14,0)   NOT NULL COMMENT 'harga per-varian (A1)',
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  is_active   BOOLEAN         NOT NULL DEFAULT TRUE,
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_variants_product_name (product_id, name),
  KEY idx_variants_product (product_id),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE variant_tags (
  variant_id  BIGINT UNSIGNED NOT NULL,
  tag_id      BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (variant_id, tag_id),
  KEY idx_variant_tags_tag (tag_id),
  CONSTRAINT fk_vt_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
  CONSTRAINT fk_vt_tag FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE skus (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code         VARCHAR(40)     NOT NULL COMMENT '1 SKU = 1 kombinasi varian (A8)',
  product_id   BIGINT UNSIGNED NOT NULL COMMENT 'denormalisasi utk query cepat',
  variant_id   BIGINT UNSIGNED NOT NULL,
  stock_qty    INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT 'stok per-SKU (O2)',
  hpp          DECIMAL(14,0)   NULL COMMENT 'untuk margin, tak tampil ke customer',
  is_active    BOOLEAN         NOT NULL DEFAULT TRUE COMMENT 'ter-order hanya nonaktifkan',
  deleted_at   TIMESTAMP      NULL DEFAULT NULL,
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_skus_code (code),
  KEY idx_skus_product (product_id),
  KEY idx_skus_variant (variant_id),
  KEY idx_skus_stock (stock_qty),
  CONSTRAINT fk_skus_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_skus_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- 5. KERANJANG
-- =============================================================
CREATE TABLE carts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  status      ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active',
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_carts_user_status (user_id, status),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id   BIGINT UNSIGNED NOT NULL,
  sku_id    BIGINT UNSIGNED NOT NULL,
  qty       INT UNSIGNED    NOT NULL DEFAULT 1,
  created_at TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_items_cart_sku (cart_id, sku_id),
  KEY idx_cart_items_sku (sku_id),
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_sku FOREIGN KEY (sku_id) REFERENCES skus(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- 6. PROMO
-- =============================================================
CREATE TABLE vouchers (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code         VARCHAR(40)     NOT NULL,
  type         ENUM('percentage','fixed','free_shipping') NOT NULL,
  value        DECIMAL(14,0)   NOT NULL COMMENT '% atau Rp (A1)',
  min_purchase DECIMAL(14,0)   NOT NULL DEFAULT 0,
  min_items    INT UNSIGNED    NOT NULL DEFAULT 1,
  usage_limit  INT UNSIGNED    NULL,
  used_count   INT UNSIGNED    NOT NULL DEFAULT 0,
  valid_from   DATE            NOT NULL,
  valid_until  DATE            NOT NULL,
  is_active    BOOLEAN         NOT NULL DEFAULT TRUE,
  deleted_at   TIMESTAMP      NULL DEFAULT NULL,
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vouchers_code (code),
  KEY idx_vouchers_period (valid_from, valid_until, is_active),
  CONSTRAINT chk_vouchers_value CHECK (value >= 0)
) ENGINE=InnoDB;

-- =============================================================
-- 7. TRANSAKSI
-- =============================================================
CREATE TABLE orders (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_no       VARCHAR(30)     NOT NULL,
  user_id        BIGINT UNSIGNED NOT NULL COMMENT 'wajib akun (A6)',
  address_id     BIGINT UNSIGNED NOT NULL COMMENT 'snapshot alamat checkout',
  courier_id     BIGINT UNSIGNED NULL COMMENT 'Primus Send',
  zone_id        BIGINT UNSIGNED NOT NULL COMMENT 'snapshot zona (A3)',
  subtotal       DECIMAL(14,0)   NOT NULL COMMENT 'dikunci saat order dibuat',
  shipping_cost  DECIMAL(14,0)   NOT NULL DEFAULT 0,
  discount       DECIMAL(14,0)   NOT NULL DEFAULT 0 COMMENT 'snapshot dari voucher',
  total          DECIMAL(14,0)   NOT NULL COMMENT 'subtotal + ongkir - diskon',
  voucher_id     BIGINT UNSIGNED NULL COMMENT '1 voucher per order (A2)',
  status         ENUM('new','processing','ready','shipped','delivered','cancelled','refunded')
                            NOT NULL DEFAULT 'new',
  cancel_reason  ENUM('stok','pelanggan','sistem') NULL,
  cancelled_by   BIGINT UNSIGNED NULL,
  paid_at        TIMESTAMP      NULL DEFAULT NULL COMMENT 'KPI O3',
  ready_at       TIMESTAMP      NULL DEFAULT NULL COMMENT 'SLA O5 <= 15 mnt',
  cs_ticket_id   BIGINT UNSIGNED NULL COMMENT 'KPI O1',
  is_active      BOOLEAN        NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_order_no (order_no),
  KEY idx_orders_user (user_id),
  KEY idx_orders_user_status (user_id, status),
  KEY idx_orders_status_created (status, created_at),
  KEY idx_orders_address (address_id),
  KEY idx_orders_zone (zone_id),
  KEY idx_orders_voucher (voucher_id),
  KEY idx_orders_courier (courier_id),
  CONSTRAINT fk_orders_user     FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE RESTRICT,
  CONSTRAINT fk_orders_address  FOREIGN KEY (address_id)   REFERENCES addresses(id)  ON DELETE RESTRICT,
  CONSTRAINT fk_orders_courier  FOREIGN KEY (courier_id)   REFERENCES couriers(id)   ON DELETE RESTRICT,
  CONSTRAINT fk_orders_zone     FOREIGN KEY (zone_id)      REFERENCES zones(id)      ON DELETE RESTRICT,
  CONSTRAINT fk_orders_voucher  FOREIGN KEY (voucher_id)   REFERENCES vouchers(id)  ON DELETE SET NULL,
  CONSTRAINT chk_orders_total   CHECK (total = subtotal + shipping_cost - discount)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   BIGINT UNSIGNED NOT NULL,
  sku_id     BIGINT UNSIGNED NOT NULL,
  qty        INT UNSIGNED    NOT NULL,
  unit_price DECIMAL(14,0)   NOT NULL COMMENT 'SNAPSHOT harga saat order (rules 1.2)',
  subtotal   DECIMAL(14,0)   NOT NULL COMMENT 'qty x unit_price',
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  KEY idx_order_items_sku (sku_id),
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_sku   FOREIGN KEY (sku_id)   REFERENCES skus(id)   ON DELETE RESTRICT,
  CONSTRAINT chk_oi_subtotal CHECK (subtotal = qty * unit_price)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id       BIGINT UNSIGNED NOT NULL COMMENT '1 order = 1 pembayaran (A2)',
  method         ENUM('qris','transfer','cod') NOT NULL,
  status         ENUM('pending','paid','refunded','cancelled') NOT NULL DEFAULT 'pending',
  reference      VARCHAR(100)    NULL COMMENT 'no. transfer / id verifikasi API',
  verified_by    BIGINT UNSIGNED NULL COMMENT 'admin mark lunas (QRIS statis / fallback R7)',
  is_verified_api BOOLEAN        NOT NULL DEFAULT FALSE,
  paid_at        TIMESTAMP      NULL DEFAULT NULL COMMENT 'KPI O3',
  created_at     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_order (order_id),
  KEY idx_payments_status (status),
  KEY idx_payments_paid_at (paid_at),
  KEY idx_payments_method (method),
  KEY idx_payments_verified_by (verified_by),
  CONSTRAINT fk_payments_order   FOREIGN KEY (order_id)      REFERENCES orders(id) ON DELETE RESTRICT,
  CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by)  REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- 8. PENGIRIMAN (TRACKING)
-- =============================================================
CREATE TABLE shipments (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id     BIGINT UNSIGNED NOT NULL,
  courier_id   BIGINT UNSIGNED NULL,
  status       ENUM('ready','picked','in_transit','delivered') NOT NULL DEFAULT 'ready',
  picked_at    TIMESTAMP      NULL DEFAULT NULL,
  delivered_at TIMESTAMP      NULL DEFAULT NULL,
  notes        TEXT           NULL,
  created_at   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shipments_order (order_id),
  KEY idx_shipments_status (status),
  KEY idx_shipments_courier (courier_id),
  CONSTRAINT fk_shipments_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  CONSTRAINT fk_shipments_courier FOREIGN KEY (courier_id) REFERENCES couriers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- 9. REVIEW & CS
-- =============================================================
CREATE TABLE reviews (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL COMMENT 'harus sudah beli SKU tsb (FR-037)',
  sku_id     BIGINT UNSIGNED NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL COMMENT '1-5',
  comment    TEXT           NULL,
  status     ENUM('visible','hidden','deleted') NOT NULL DEFAULT 'visible',
  created_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reviews_user_sku (user_id, sku_id) COMMENT '1 review per customer per varian',
  KEY idx_reviews_sku (sku_id),
  KEY idx_reviews_status (status),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_sku  FOREIGN KEY (sku_id)  REFERENCES skus(id)  ON DELETE RESTRICT,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE cs_tickets (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      BIGINT UNSIGNED NOT NULL,
  order_id     BIGINT UNSIGNED NULL,
  subject      VARCHAR(190)    NOT NULL,
  body         TEXT            NOT NULL,
  status       ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  resolved_by  BIGINT UNSIGNED NULL,
  resolved_at  TIMESTAMP      NULL DEFAULT NULL,
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tickets_user (user_id),
  KEY idx_tickets_order (order_id),
  KEY idx_tickets_status_created (status, created_at),
  CONSTRAINT fk_tickets_user  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_tickets_order FOREIGN KEY (order_id)  REFERENCES orders(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- 10. AUDIT (append-only, tak bisa dihapus: M8, NFR-S3, FR-050)
-- =============================================================
CREATE TABLE audit_logs (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id   BIGINT UNSIGNED NULL COMMENT 'NULL = sistem',
  action     VARCHAR(50)     NOT NULL COMMENT 'create/update/delete/mark_paid/cancel...',
  entity     VARCHAR(50)     NOT NULL COMMENT 'product/order/payment/shipment/setting...',
  entity_id  BIGINT UNSIGNED NULL,
  before_snapshot JSON      NULL,
  after_snapshot  JSON      NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_entity (entity, entity_id, created_at),
  KEY idx_audit_actor (actor_id),
  KEY idx_audit_created (created_at),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- SEEDERS
-- =============================================================

-- Kurir Primus Send
INSERT INTO couriers (id, name, region, phone, is_active) VALUES
 (1, 'Andi (Primus Send)', 'Jakarta Raya',   '081200000001', TRUE),
 (2, 'Budi (Primus Send)',  'Banten',        '081200000002', TRUE),
 (3, 'Citra (Primus Send)', 'Jawa Barat',    '081200000003', TRUE);

-- Zona pickup sederhana (A3): ongkir = f(zona, berat)
INSERT INTO zones (id, name, base_rate, per_gram_rate, is_cod_area, is_active) VALUES
 (1, 'Jakarta & Depok',     10000, 50,  TRUE,  TRUE),
 (2, 'Bogor & Bekasi',      15000, 60,  TRUE,  TRUE),
 (3, 'Surabaya',            25000, 80,  FALSE, TRUE),
 (4, 'Medan',               30000, 90,  FALSE, TRUE);

-- Users: 1 super-admin + customer contoh
-- password admin  = "admin123" ; customer = "customer123" (bcrypt cost 10)
INSERT INTO users (id, name, email, password_hash, role, status) VALUES
 (1, 'Super Admin',   'admin@primus.id',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoLElNroUqONjGwmpGP7SzCl1LZ1f', 'admin',    'active'),
 (2, 'Rudi Kolektor', 'rudi@mail.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoLElNroUqONjGwmpGP7SzCl1LZ1f', 'customer', 'active');

-- Alamat customer (zona Jakarta & Depok, default)
INSERT INTO addresses (id, user_id, recipient_name, contact_phone, address, city, zone_id, is_default) VALUES
 (1, 2, 'Rudi Kolektor', '081299988877', 'Jl. Puzzle Raya No. 12', 'Jakarta Selatan', 1, TRUE);

-- Kategori: 2 level (FR-008)
INSERT INTO categories (id, name, parent_id, is_active) VALUES
 (1, 'Speedcube',        NULL, TRUE),
 (2, 'Burr & Mechanical', NULL, TRUE),
 (3, 'Gear Puzzle',      NULL, TRUE),
 (4, 'Speedcube 2x2',    1,    TRUE),
 (5, 'Speedcube 3x3',    1,    TRUE);

-- Tags: level kesulitan & bahan
INSERT INTO tags (id, name, type, is_active) VALUES
 (1, 'Easy',        'difficulty', TRUE),
 (2, 'Medium',      'difficulty', TRUE),
 (3, 'Expert',      'difficulty', TRUE),
 (4, 'Kayu',        'material',   TRUE),
 (5, 'Sintetis',    'material',   TRUE);

-- Produk
INSERT INTO products (id, name, description, category_id, price, weight_grams, status) VALUES
 (1, 'Rubik Cube 3x3 Standard', 'Speedcube 3x3 entry, stiker-ready, cocok pemula.',        5, 150000, 90,  'active'),
 (2, 'Burr Wood 6-piece',       'Puzzle kayu 6 batang, tingkat kesulitan medium.',        2, 220000, 320, 'active'),
 (3, 'Gear Puzzle Set',         'Set gear mekanik 12 pcs, sains & motorik.',               3, 350000, 450, 'active'),
 (4, 'Pocket Cube 2x2 Mini',   'Cube saku 2x2, ringan untuk latihan.',                    4, 90000,  45,  'active');

-- Gambar produk (min 1, FR-006)
INSERT INTO product_images (id, product_id, url, is_primary, sort_order) VALUES
 (1, 1, '/storage/products/rubik3x3-a.jpg',  TRUE,  1),
 (2, 1, '/storage/products/rubik3x3-b.jpg',  FALSE, 2),
 (3, 2, '/storage/products/burr6-a.jpg',     TRUE,  1),
 (4, 3, '/storage/products/gear12-a.jpg',    TRUE,  1),
 (5, 4, '/storage/products/pocket2x2-a.jpg', TRUE,  1);

-- Varian
INSERT INTO product_variants (id, product_id, name, price, status) VALUES
 (1, 1, 'Standard-Easy',   150000, 'active'),
 (2, 1, 'Pro-Medium',      180000, 'active'),
 (3, 2, 'Standard-Medium', 220000, 'active'),
 (4, 2, 'Deluxe-Expert',   260000, 'active'),
 (5, 3, 'Set-12pc',        350000, 'active'),
 (6, 4, 'Mini-Easy',        90000, 'active');

-- Join varian-tag (N:M)
INSERT INTO variant_tags (variant_id, tag_id) VALUES
 (1, 2), (1, 4),  -- Standard-Easy (speedcube)
 (2, 2), (2, 5),  -- Pro-Medium
 (3, 2), (3, 4),  -- Burr Standard-Medium
 (4, 3), (4, 4),  -- Burr Deluxe-Expert
 (5, 3), (5, 4),  -- Gear Set
 (6, 1), (6, 5);  -- Pocket Mini-Easy

-- SKU (1 SKU = 1 kombinasi varian, A8); HPP untuk margin
INSERT INTO skus (id, code, product_id, variant_id, stock_qty, hpp, is_active) VALUES
 (1, 'RC3-STAN-EASY',   1, 1, 50, 95000,  TRUE),
 (2, 'RC3-PRO-MED',     1, 2, 20, 120000, TRUE),
 (3, 'BR6-STD-MED',     2, 3, 30, 150000, TRUE),
 (4, 'BR6-DLX-EXP',     2, 4, 10, 190000, TRUE),
 (5, 'GP12-STD',        3, 5, 25, 240000, TRUE),
 (6, 'PC2-MINI-EASY',   4, 6, 40, 55000,  TRUE);

-- Voucher
INSERT INTO vouchers (id, code, type, value, min_purchase, min_items, usage_limit, used_count, valid_from, valid_until, is_active) VALUES
 (1, 'PROMO10',    'percentage',    10,     0,      1, 100, 3, '2026-01-01', '2026-12-31', TRUE),
 (2, 'GRATISOJK',  'free_shipping', 0,      300000, 1, 50,  1, '2026-01-01', '2026-06-30', TRUE);

-- Contoh transaksi: order #1 (delivered) + pembayaran qris lunas
INSERT INTO orders (id, order_no, user_id, address_id, courier_id, zone_id, subtotal, shipping_cost, discount, total,
                    voucher_id, status, paid_at, ready_at, cs_ticket_id) VALUES
 (1, 'PS-20260101-0001', 2, 1, 1, 1, 300000, 10000, 0, 310000,
  NULL, 'delivered', NOW(), NOW(), NULL);

INSERT INTO order_items (id, order_id, sku_id, qty, unit_price, subtotal) VALUES
 (1, 1, 1, 1, 150000, 150000),
 (2, 1, 3, 1, 150000, 150000);

INSERT INTO payments (id, order_id, method, status, reference, verified_by, is_verified_api, paid_at) VALUES
 (1, 1, 'qris', 'paid', 'QRIS-20260101-0001', 1, FALSE, NOW());

INSERT INTO shipments (id, order_id, courier_id, status, picked_at, delivered_at, notes) VALUES
 (1, 1, 1, 'delivered', NOW(), NOW(), 'Dikirim via Primus Send - Jakarta');

-- Contoh transaksi: order #2 (processing, voucher dipakai)
INSERT INTO orders (id, order_no, user_id, address_id, courier_id, zone_id, subtotal, shipping_cost, discount, total,
                    voucher_id, status, paid_at, ready_at, cs_ticket_id) VALUES
 (2, 'PS-20260102-0002', 2, 1, 1, 1, 450000, 10000, 45000, 415000,
  1, 'processing', NOW(), NOW(), NULL);

INSERT INTO order_items (id, order_id, sku_id, qty, unit_price, subtotal) VALUES
 (3, 2, 5, 1, 350000, 350000),
 (4, 2, 6, 1, 100000, 100000);

INSERT INTO payments (id, order_id, method, status, reference, verified_by, is_verified_api, paid_at) VALUES
 (2, 2, 'transfer', 'paid', 'TRF-20260102-88412', 1, TRUE, NOW());

INSERT INTO shipments (id, order_id, courier_id, status, picked_at, delivered_at, notes) VALUES
 (2, 2, 1, 'in_transit', NOW(), NULL, 'Dalam perjalanan ke zona Jakarta');

-- Perbarui used_count voucher
UPDATE vouchers SET used_count = 1 WHERE code = 'PROMO10';

-- Review (1 per customer per SKU)
INSERT INTO reviews (id, user_id, sku_id, rating, comment, status) VALUES
 (1, 2, 1, 5, 'Cube mulus, stiker rapi. Cocok anak.', 'visible'),
 (2, 2, 3, 4, 'Kayu solid, butuh latihan sedikit.',   'visible');

-- Contoh CS ticket (di luar order, open)
INSERT INTO cs_tickets (id, user_id, order_id, subject, body, status, resolved_by) VALUES
 (1, 2, NULL, 'Tanya stok', 'Kapan Burr Wood Deluxe expert masuk stok lagi?', 'open', NULL);

-- Audit log awal (append-only)
INSERT INTO audit_logs (actor_id, action, entity, entity_id, before_snapshot, after_snapshot, created_at) VALUES
 (1, 'create',    'order',    1, NULL,                          '{"order_no":"PS-20260101-0001","status":"new"}', NOW()),
 (1, 'mark_paid', 'payment',  1, '{"status":"pending"}',        '{"status":"paid","method":"qris"}',             NOW()),
 (1, 'update',    'shipment', 1, '{"status":"ready"}',          '{"status":"delivered"}',                        NOW());

-- =============================================================
-- VERIFIKASI PERCUMA SETELAH IMPOR
-- =============================================================
-- SELECT COUNT(*) FROM users;        -- 2
-- SELECT COUNT(*) FROM products;     -- 4
-- SELECT COUNT(*) FROM skus;         -- 6
-- SELECT COUNT(*) FROM orders;       -- 2
-- SELECT COUNT(*) FROM payments;     -- 2
-- SELECT COUNT(*) FROM shipments;    -- 2
