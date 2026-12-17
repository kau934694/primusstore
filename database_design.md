# Database Design — Primus Store (MySQL, Laragon)

> Berbasis `prd.md` (FR-001 s.d. FR-054, A1–A8) dan daftar use case di `usecase.jpg`. Stack: **MySQL 8** (InnoDB, UTF8MB4), nama tabel plural `snake_case` sesuai `rules.md` §3.2.

---

## 1. Daftar Tabel (18 tabel)

| # | Tabel | Modul | Fungsi |
|---|-------|-------|--------|
| 1 | `users` | Auth | Customer & admin (1 super-admin, A4) |
| 2 | `addresses` | Alamat | Alamat pengiriman per-customer (snapshot ke order) |
| 3 | `categories` | Katalog | Hierarki maks 2 level (FR-008) |
| 4 | `tags` | Katalog | Level kesulitan, bahan, dll. (FR-008) |
| 5 | `products` | Katalog | Produk induk (harga referensi) |
| 6 | `product_images` | Katalog | Gambar produk (min 1, FR-006) |
| 7 | `product_variants` | Katalog | Variasi level/bahan per produk |
| 8 | `variant_tags` | Katalog | Join N:M varian↔tag (A8: 1 SKU = 1 kombinasi) |
| 9 | `skus` | Katalog | Unit stok terkecil (stok per-SKU, A8/O2) |
| 10 | `carts` | Keranjang | Keranjang persisten per-akun (FR-014) |
| 11 | `cart_items` | Keranjang | Item keranjang (validasi stok, M6) |
| 12 | `orders` | Transaksi | Order terstandar, total dikunci (FR-018) |
| 13 | `order_items` | Transaksi | Item + harga snapshot (rules §1.2) |
| 14 | `payments` | Pembayaran | 1 order = 1 pembayaran (A2, FR-021–024) |
| 15 | `shipments` | Pengiriman | Shipment Primus Send + log update (FR-031) |
| 16 | `couriers` | Pengiriman | Kurir internal Primus Send (FR-032) |
| 17 | `zones` | Pengiriman | Zona pickup sederhana + tarif + area COD (A3) |
| 18 | `vouchers` | Promo | Voucher, maks 1 per order (FR-039) |
| 19 | `reviews` | Review | Rating 1 review per customer per SKU (FR-037) |
| 20 | `cs_tickets` | CS | Tiket CS (FR-046, KPI O1) |
| 21 | `audit_logs` | Keamanan | Audit trail tak terhapus (M8, FR-050) |

---

## 2. Skema Tiap Tabel

Keterangan tipe: `bigint unsigned`, `DECIMAL(14,0)` = Rupiah bulat (A1, rules §3.2), `enum` untuk status.

### 2.1 `users`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | AUTO_INCREMENT | |
| name | varchar(100) | | NOT NULL | Nama (FR-001) |
| email | varchar(190) | | UNIQUE, NOT NULL | Login + unik (FR-001) |
| password_hash | varchar(255) | | NOT NULL | bcrypt/argon2 (NFR-S1) |
| role | enum('customer','admin') | | DEFAULT 'customer' | 1 super-admin (A4) |
| status | enum('active','locked') | | DEFAULT 'active' | Lock 15 mnt setelah 5x gagal (FR-004) |
| failed_login_count | tinyint unsigned | | DEFAULT 0 | Rate limit login |
| remember_token | varchar(100) | | NULL | Auth Laravel |
| reset_token_hash | varchar(255) | | NULL | Reset password (FR-003), satu-kali-pakai |
| created_at / updated_at | timestamp | | NOW / ON UPDATE | |

Index: PK, UNIQUE `email`, index `role`, index `status`.

### 2.2 `addresses`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | AUTO_INCREMENT | |
| user_id | bigint unsigned | FK → users.id | ON DELETE CASCADE, NOT NULL | |
| recipient_name | varchar(100) | | NOT NULL | FR-035 |
| contact_phone | varchar(20) | | NOT NULL | |
| address | varchar(255) | | NOT NULL | |
| city | varchar(100) | | NOT NULL | |
| zone_id | bigint unsigned | FK → zones.id | ON DELETE RESTRICT, NOT NULL | Zona harus valid (A3, FR-036) |
| is_default | boolean | | DEFAULT false | Hanya 1 default per user (constraint app-level) |
| is_active | boolean | | DEFAULT true | Hapus ter-order → nonaktifkan (FR-035) |
| deleted_at | timestamp NULL | | | Soft delete |
| created_at / updated_at | timestamp | | | |

Index: FK `user_id`, composite `(user_id, is_default)`, FK `zone_id`.

### 2.3 `categories`
| Kolom | Tipe | PK/FK | Constraint | Keterangan |
|-------|------|-------|-----------|------------|
| id | bigint unsigned | PK | | |
| name | varchar(100) | | UNIQUE, NOT NULL | |
| parent_id | bigint unsigned | FK → categories.id (self) | ON DELETE CASCADE, NULL | Level 1 = NULL; maks 2 level (FR-008, validasi app) |
| is_active | boolean | | DEFAULT true | Hapus kategori ber-produk ditolak (FR-008) |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `name`, FK `parent_id`.

### 2.4 `tags`
| Kolom | Tipe | PK/FK | Constraint | Keterangan |
|-------|------|-------|-----------|------------|
| id | bigint unsigned | PK | | |
| name | varchar(50) | | UNIQUE, NOT NULL | mis. "Expert", "Kayu" |
| type | enum('difficulty','material','other') | | NOT NULL | FR-008 / FR-012 |
| is_active | boolean | | DEFAULT true | |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `(type, name)`.

### 2.5 `products`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| name | varchar(190) | | NOT NULL, FULLTEXT-ready | |
| description | text | | NULL | |
| category_id | bigint unsigned | FK → categories.id | ON DELETE RESTRICT, NOT NULL | |
| price | DECIMAL(14,0) | | NOT NULL | Rupiah bulat, harga induk ref (A1) |
| weight_grams | int unsigned | | NOT NULL, DEFAULT 0 | Input ongkir (FR-033) |
| status | enum('active','inactive') | | DEFAULT 'active' | FR-006 |
| is_active | boolean | | DEFAULT true | Soft flag; produk ter-order tak dihapus |
| deleted_at | timestamp NULL | | | Soft delete |
| created_at / updated_at | | | | |

Index: PK, FK `category_id`, index `status`, index `price`, **FULLTEXT `(name, description)`** (FR-011 MVP).

### 2.6 `product_images`
| Kolom | Tipe | PK/FK | Constraint | Keterangan |
|-------|------|-------|-----------|------------|
| id | bigint unsigned | PK | | |
| product_id | bigint unsigned | FK → products.id | ON DELETE CASCADE, NOT NULL | |
| url | varchar(255) | | NOT NULL | Min 1 gambar (FR-006) |
| is_primary | boolean | | DEFAULT false | |
| sort_order | smallint unsigned | | DEFAULT 0 | |
| created_at | timestamp | | | |

Index: FK `product_id`, composite `(product_id, is_primary)`.

### 2.7 `product_variants`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| product_id | bigint unsigned | FK → products.id | ON DELETE CASCADE, NOT NULL | |
| name | varchar(100) | | NOT NULL | Label kombinasi, mis. "Expert-Kayu" |
| price | DECIMAL(14,0) | | NOT NULL | Harga per-varian (A1, FR-007) |
| status | enum('active','inactive') | | DEFAULT 'active' | Hapus varian ber-SKU ter-order → nonaktifkan (FR-007) |
| is_active | boolean | | DEFAULT true | |
| created_at / updated_at | | | | |

Index: PK, FK `product_id`, UNIQUE composite `(product_id, name)`.

### 2.8 `variant_tags` (join N:M)
| Kolom | Tipe | PK/FK | Constraint | Keterangan |
|-------|------|-------|-----------|------------|
| variant_id | bigint unsigned | PK (composite) | FK → product_variants.id, ON DELETE CASCADE | |
| tag_id | bigint unsigned | PK (composite) | FK → tags.id, ON DELETE CASCADE | |
| (composite PK) | | | | |

Index: PK `(variant_id, tag_id)`, FK `tag_id`.

### 2.9 `skus`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| code | varchar(40) | | UNIQUE, NOT NULL | 1 kode = 1 kombinasi varian (A8) |
| product_id | bigint unsigned | FK → products.id | ON DELETE RESTRICT, NOT NULL | Denormalisasi untuk query cepat |
| variant_id | bigint unsigned | FK → product_variants.id | ON DELETE RESTRICT, NOT NULL | |
| stock_qty | int unsigned | | NOT NULL, DEFAULT 0 | **Stok per-SKU** (A8/O2), tak boleh negatif |
| hpp | DECIMAL(14,0) | | NULL | Margin (FR-048), tak tampil ke customer |
| is_active | boolean | | DEFAULT true | SKU ter-order hanya nonaktifkan (FR-007/041) |
| deleted_at | timestamp NULL | | | |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `code`, FK `product_id`, FK `variant_id`, index `stock_qty` (laporan stok rendah, FR-049).

### 2.10 `carts`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| user_id | bigint unsigned | FK → users.id | ON DELETE CASCADE, NOT NULL | Persisten per-akun; guest = per-sesi (FR-014) |
| status | enum('active','converted','abandoned') | | DEFAULT 'active' | |
| created_at / updated_at | | | | UNIQUE composite `(user_id, status)` untuk 1 cart aktif per user (app-level) |

Index: PK, FK `user_id`, composite `(user_id, status)`.

### 2.11 `cart_items`
| Kolom | Tipe | PK/FK | Constraint | Keterangan |
|-------|------|-------|-----------|------------|
| id | bigint unsigned | PK | | |
| cart_id | bigint unsigned | FK → carts.id | ON DELETE CASCADE, NOT NULL | |
| sku_id | bigint unsigned | FK → skus.id | ON DELETE RESTRICT, NOT NULL | Qty dijumlahkan jika duplikat (FR-014) |
| qty | int unsigned | | NOT NULL, DEFAULT 1 | Validasi `qty ≤ stock` (M6) |

Index: PK, UNIQUE composite `(cart_id, sku_id)`, FK `sku_id`.

### 2.12 `orders`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| order_no | varchar(30) | | UNIQUE, NOT NULL | Nomor persisten (FR-018) |
| user_id | bigint unsigned | FK → users.id | ON DELETE RESTRICT, NOT NULL | Wajib akun (A6) |
| address_id | bigint unsigned | FK → addresses.id | ON DELETE RESTRICT, NOT NULL | Snapshot alamat saat checkout |
| courier_id | bigint unsigned | FK → couriers.id | ON DELETE RESTRICT, NULL | Primus Send |
| zone_id | bigint unsigned | FK → zones.id | ON DELETE RESTRICT, NOT NULL | Snapshot zona ongkir (A3) |
| subtotal | DECIMAL(14,0) | | NOT NULL | **Dikunci saat order dibuat** (rules §1.2) |
| shipping_cost | DECIMAL(14,0) | | NOT NULL, DEFAULT 0 | Per zona (FR-033) |
| discount | DECIMAL(14,0) | | NOT NULL, DEFAULT 0 | Dari voucher |
| total | DECIMAL(14,0) | | NOT NULL | subtotal + ongkir − diskon |
| voucher_id | bigint unsigned | FK → vouchers.id | ON DELETE SET NULL, NULL | 1 voucher per order (A2) |
| status | enum('new','processing','ready','shipped','delivered','cancelled','refunded') | | DEFAULT 'new' | State machine (rules §1.6) |
| cancel_reason | enum('stok','pelanggan','sistem') | | NULL | Wajib saat pembatalan (FR-030) |
| cancelled_by | bigint unsigned | FK → users.id (admin), NULL | | Aktor pembatal |
| paid_at | timestamp NULL | | | KPI O3 |
| ready_at | timestamp NULL | | | SLA O5 ≤ 15 mnt |
| cs_ticket_id | bigint unsigned | FK → cs_tickets.id | NULL, ON DELETE SET NULL | KPI O1 |
| is_active | boolean | | DEFAULT true | Soft flag |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `order_no`, FK `user_id`, index `status`, index `(user_id, status)` (riwayat, FR-028), index `(status, created_at)` (filter admin, FR-043), index `created_at`.

### 2.13 `order_items`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| order_id | bigint unsigned | FK → orders.id | ON DELETE CASCADE, NOT NULL | |
| sku_id | bigint unsigned | FK → skus.id | ON DELETE RESTRICT, NOT NULL | |
| qty | int unsigned | | NOT NULL | |
| unit_price | DECIMAL(14,0) | | NOT NULL | **Snapshot harga saat order** (tak berubah oleh harga baru) |
| subtotal | DECIMAL(14,0) | | NOT NULL | qty × unit_price |

Index: PK, FK `order_id`, FK `sku_id`.

### 2.14 `payments`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| order_id | bigint unsigned | FK → orders.id | ON DELETE RESTRICT, UNIQUE | **1 order = 1 pembayaran** (A2) |
| method | enum('qris','transfer','cod') | | NOT NULL | 3 metode (FR-021–023) |
| status | enum('pending','paid','refunded','cancelled') | | DEFAULT 'pending' | FR-024 |
| reference | varchar(100) | | NULL | No. transfer / ID verifikasi API |
| verified_by | bigint unsigned | FK → users.id (admin) | NULL | QRIS statis *mark* lunas / fallback manual (R7) |
| is_verified_api | boolean | | DEFAULT false | Hasil API bank/verificator (RCON) |
| paid_at | timestamp NULL | | | KPI O3 |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `order_id`, index `status`, index `paid_at`, index `method`.

### 2.15 `shipments`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| order_id | bigint unsigned | FK → orders.id | ON DELETE CASCADE, UNIQUE | 1 shipment per order |
| courier_id | bigint unsigned | FK → couriers.id | ON DELETE RESTRICT, NULL | |
| status | enum('ready','picked','in_transit','delivered') | | DEFAULT 'ready' | KPI O6: log tiap transisi (FR-031) |
| picked_at | timestamp NULL | | | |
| delivered_at | timestamp NULL | | | |
| notes | text | | NULL | Catatan kurir |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `order_id`, index `status`, index `courier_id` (laporan performa kurir, FR-049).

> Catatan: log update tracking (≥2 per order, KPI O6) disimpan di **`audit_logs`** dengan `entity='shipment'` — konsisten dengan M8 dan menghindari tabel tambahan. (Alternatif: tabel `shipping_updates`; pilih satu, rekomendasi: audit_logs.)

### 2.16 `couriers`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| name | varchar(100) | | NOT NULL | FR-032 |
| region | varchar(100) | | NOT NULL | Wilayah |
| phone | varchar(20) | | NULL | |
| is_active | boolean | | DEFAULT true | |
| created_at / updated_at | | | | |

Index: PK, index `region`.

### 2.17 `zones`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| name | varchar(100) | | UNIQUE, NOT NULL | Zona pickup sederhana (A3) |
| base_rate | DECIMAL(14,0) | | NOT NULL, DEFAULT 0 | Tarif dasar per zona (FR-033) |
| per_gram_rate | DECIMAL(10,0) | | NOT NULL, DEFAULT 0 | Tambahan per berat (FR-033: f(zona, berat)) |
| is_cod_area | boolean | | DEFAULT false | Area COD tercatat (FR-032) |
| is_active | boolean | | DEFAULT true | |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `name`.

### 2.18 `vouchers`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| code | varchar(40) | | UNIQUE, NOT NULL | FR-039 |
| type | enum('percentage','fixed','free_shipping') | | NOT NULL | |
| value | DECIMAL(14,0) | | NOT NULL | % atau Rp (A1) |
| min_purchase | DECIMAL(14,0) | | NOT NULL, DEFAULT 0 | Aturan min. belanja |
| min_items | int unsigned | | NOT NULL, DEFAULT 1 | Aturan min. item |
| usage_limit | int unsigned | | NULL | Batas pakai total |
| used_count | int unsigned | | NOT NULL, DEFAULT 0 | |
| valid_from | date | | NOT NULL | Periode |
| valid_until | date | | NOT NULL | Periode |
| is_active | boolean | | DEFAULT true | |
| deleted_at | timestamp NULL | | | |
| created_at / updated_at | | | | |

Index: PK, UNIQUE `code`, index `(valid_from, valid_until, is_active)`.

### 2.19 `reviews`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| user_id | bigint unsigned | FK → users.id | ON DELETE CASCADE, NOT NULL | Hanya customer yang sudah beli (FR-037, validasi app) |
| sku_id | bigint unsigned | FK → skus.id | ON DELETE RESTRICT, NOT NULL | 1 review per customer per SKU |
| rating | tinyint unsigned | | NOT NULL, CHECK 1–5 | |
| comment | text | | NULL | |
| status | enum('visible','hidden','deleted') | | DEFAULT 'visible' | Moderasi admin (FR-038) |
| created_at / updated_at | | | | |

Index: PK, **UNIQUE composite `(user_id, sku_id)`** (1 review per varian per customer), FK `sku_id`, index `status`.

### 2.20 `cs_tickets`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | | |
| user_id | bigint unsigned | FK → users.id | ON DELETE CASCADE, NOT NULL | |
| order_id | bigint unsigned | FK → orders.id | ON DELETE SET NULL, NULL | Opsional |
| subject | varchar(190) | | NOT NULL | |
| body | text | | NOT NULL | |
| status | enum('open','in_progress','resolved','closed') | | DEFAULT 'open' | SLA respon (FR-046, KPI O1) |
| resolved_by | bigint unsigned | FK → users.id (admin), NULL | | |
| resolved_at | timestamp NULL | | | |
| created_at / updated_at | | | | |

Index: PK, FK `user_id`, FK `order_id`, index `(status, created_at)` (dashboard admin).

### 2.21 `audit_logs`
| Kolom | Tipe | PK/FK | Constraint / Default | Keterangan |
|-------|------|-------|---------------------|------------|
| id | bigint unsigned | PK | AUTO_INCREMENT | |
| actor_id | bigint unsigned | FK → users.id | ON DELETE SET NULL, NULL | Siapa (admin/customer/sistem=NULL) |
| action | varchar(50) | | NOT NULL | create/update/delete/mark_paid/cancel... |
| entity | varchar(50) | | NOT NULL | product/order/payment/shipment/setting... |
| entity_id | bigint unsigned | | NULL | |
| before_snapshot | json | | NULL | Snapshot sebelum |
| after_snapshot | json | | NULL | Snapshot setelah |
| created_at | timestamp | | NOT NULL, DEFAULT NOW | **Tak bisa dihapus** (M8, NFR-S3, FR-050) |

Index: PK, composite `(entity, entity_id, created_at)` (filter per modul, FR-050), index `actor_id`, index `created_at`.

---

## 3. Aturan Normalisasi & Alasan Desain

| # | Keputusan | Alasan |
|---|-----------|--------|
| N1 | **Snapshot harga di `order_items.unit_price`** | Total order dikunci saat dibuat (rules §1.2); perubahan harga produk tak boleh mempengaruhi order lama |
| N2 | **Stok hanya di `skus`** (bukan produk/varian) | Stok per-SKU, 1 SKU = 1 kombinasi varian (A8); transaksi `FOR UPDATE` di level ini (KPI O2) |
| N3 | `product_images` tabel terpisah, bukan JSON | CRUD gambar, urut, `is_primary` — relasional lebih konsisten & mudah diindex |
| N4 | `variant_tags` join table | Varians menggunakan beberapa tag sekaligus (level + bahan) → N:M murni; 1 SKU = 1 kombinasi unik dijamin UNIQUE constraint app-level saat create SKU |
| N5 | Snapshot `address_id`, `zone_id`, `courier_id` di `orders` | Data alamat/zona bisa berubah; order harus merekam kondisi saat checkout (A3) |
| N6 | `payments.order_id` UNIQUE | 1 order = 1 metode pembayaran (A2) — ditegakkan DB, bukan hanya app |
| N7 | `shipments.order_id` UNIQUE | 1 pengiriman per order (A2); status tracking berurutan `ready→picked→in_transit→delivered` (FR-031) |
| N8 | `reviews` UNIQUE `(user_id, sku_id)` | 1 review per customer per varian (FR-037) — ditegakkan DB |
| N9 | `discount` di `orders` berasal dari `voucher_id` (1 per order, A2) | Nilai diskon dicatat saat order dibuat (snapshot), voucher bisa dihapus/diubah tanpa merusak order lama |
| N10 | `cs_ticket_id` di `orders` | Menghitung KPI O1 (order selesai tanpa CS) tanpa join |
| N11 | Kategori self-referensi `parent_id`, maks 2 level | Dibatasi validasi aplikasi (FR-008); tak perlu closure table untuk 2 level |
| N2NF3NF | Semua tabel pada **3NF**: tidak ada data transitive (mis. nama zona tidak di-copy ke orders, cukup FK) | Kecuali denormalisasi sadar: `skus.product_id` (kecepatan query katalog) & `orders.discount` (snapshot) |

---

## 4. Status Enum (state machine)

### 4.1 `orders.status` (rules §1.6)
```
new → processing → ready → shipped → delivered
terminal: cancelled (dari new/processing), refunded (dari delivered)
SLA: new → ready ≤ 15 mnt (O5); shipped hanya setelah shipment.picked;
delivered hanya setelah kurir konfirmasi (+ COD lunas bila metode cod)
```

### 4.2 `payments.status` (FR-024)
```
pending → paid → (refunded | cancelled)
QRIS: admin mark lunas; Transfer: API otomatis (fallback manual R7); COD: lunas saat diterima
```

### 4.3 `shipments.status` (FR-031)
```
ready → picked → in_transit → delivered
KPI O6: ≥ 2 update log per order
```

### 4.4 Enum lain
- `users.role`: `customer | admin`
- `carts.status`: `active | converted | abandoned`
- `vouchers.type`: `percentage | fixed | free_shipping`
- `reviews.status`: `visible | hidden | deleted`
- `cs_tickets.status`: `open | in_progress | resolved | closed`

---

## 5. Soft Delete, Audit Log, & Indexing

> **Catatan implementasi (MySQL 8.0.30 Laragon)**: `FOREIGN_KEY_CHECKS` bersifat per-koneksi sehingga tidak diandalkan saat re-import. Urutan `DROP TABLE` di `database.sql` sudah disusun **anak → induk** agar import berulang (idempotent) selalu berhasil tanpa perlu mematikan FK.

### 5.1 Soft Delete
- Tabel yang **soft delete** (`deleted_at` timestamp NULL): `addresses`, `products`, `skus`, `vouchers`, `couriers`.
- Alasan: data ter-order / ter-referensi tak boleh hilang (FR-007, FR-035, FR-041) — diganti *nonaktifkan* (`is_active=false`) atau *soft delete*.
- Tabel **tanpa soft delete** (hard, sengaja): `orders`, `payments`, `order_items`, `shipments`, `reviews` (status `deleted`), `cs_tickets`, `audit_logs`, `cart_items`, `carts`, `product_images`, `product_variants`, `categories` (via `is_active`), `tags` (via `is_active`).
- Implementasi Laravel: `SoftDeletes` trait + query scope `WithTrashed` di admin-app.

### 5.2 Audit Log
- **Append-only** `audit_logs`: tak ada UPDATE/DELETE (NFR-S3, M8, FR-050). Enforce via app (rollback migrasi tak menghapus baris lama) + DB user tanpa privilege DELETE pada tabel ini bila perlu.
- Dicatat untuk: produk, stok, harga, order, pembayaran, voucher, setting, tracking (rules §5.5).
- Log tracking shipment → `audit_logs` dengan `entity='shipment'` (lihat §2.15) sehingga KPI O6 bisa dihitung dari 1 tempat (M7/M8 terpusat).

### 5.3 Indexing untuk Pencarian & Filter (KPI O4, NFR-SC3)
| Index | Tujuan |
|-------|--------|
| FULLTEXT `products (name, description)` | Pencarian keyword MVP + toleransi typo ringan (FR-011); Rust phase 2 tetap tak ubah kontrak (R3) |
| B-tree: `products(category_id, status)`, `products(price)` | Filter kategori & rentang harga (FR-012) |
| B-tree: `variant_tags(tag_id)`, `skus(stock_qty)` | Filter level/bahan & ketersediaan stok |
| B-tree: `orders(status, created_at)`, `orders(user_id, status)` | Filter dashboard admin & riwayat customer (FR-028, FR-043) |
| B-tree: `payments(paid_at)`, `audit_logs(entity, entity_id, created_at)` | Metrik O3 & audit (FR-050) |
| Covering index ringan untuk dashboard | Lihat `database.sql` bagian INDEX |
| Fase 2 | Service Rust mem-bangun indeks sendiri; kontrak query tak berubah (R3, NFR-SC1) |

---

## Catatan Konsistensi
- Semua tipe & nama mengikuti `rules.md` §3.2 (snake_case plural, DECIMAL(14,0), bigint FK `*_id`).
- FR yang tercakup: FR-006–FR-010 (katalog), FR-014–FR-020 (keranjang/checkout), FR-021–FR-030 (pembayaran/order), FR-031–FR-036 (pengiriman/alamat), FR-037–FR-040 (review/voucher), FR-041–FR-046 (admin), FR-050 (audit).
- Keputusan kunci tetap: QRIS statis (mark lunas), transfer API + fallback, wajib akun, 1 super-admin, A2 (1 pemb+1 kirim), A3 (zona), A8 (SKU=1 kombinasi).
