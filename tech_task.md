# Tech Task — Instruksi Teknis Eksekusi (Developer)

> Dokumen **instruksi teknis** untuk mengeksekusi task dari `task.md` di lingkungan **Laragon Windows**.
> Urutan: **setup environment → struktur proyek → migrasi DB → autentikasi → modul produk → checkout**.
> Setiap task teknis penting: (1) tujuan & file terdampak, (2) langkah implementasi berurutan,
> (3) perintah setup, (4) kontrak API/struktur data, (5) skenario testing + data uji, (6) risiko/edge case/rollback.
>
> Sumber: `task.md` (epic/story), `desain.md` (arsitektur, ADR), `database.sql` (DDL+seeder),
> `tabel.md` (21 tabel), `rules.md` (§2–§7), `theme.md`/`desain-token.json` (token), `prd.md` (FR).

## Legenda
- **T-xx-yy** = task dari `task.md` (story `S-xx-yy`).
- `J` = jam kerja estimasi. `P0/P1/P2` = prioritas.
- Jalur kritis: **T-BE-02 (migrasi), T-BE-04 (auth), T-BE-09 (checkout+stok-lock)**.

---

# A. Setup Environment (Laragon, Windows)

## T-xx-00 · Setup Environment — P0 — 4J

### 1. Tujuan & file terdampak
Tujuan: Laragon MySQL 8 + PHP 8.2 jalan, database `primus_store` terimpor, monorepo 4 workspace siap.
File terdampak: `database.sql` (sumber), `.env` (Laravel), `docker-compose.yml` (staging, optional).

### 2. Langkah implementasi berurutan
1. Install Laragon (bundling PHP 8.2, MySQL 8, Nginx/Apache, Composer). Aktifkan.
2. Buat database & impor skema:
   ```powershell
   # dari terminal Laragon (mysql bin di PATH)
   cd "D:\yeeeeey\primus store"
   mysql -u root < database.sql
   ```
   Ini membuat DB `primus_store` (21 tabel) + seeder awal (kurir, zona, users, kategori, tags, produk, varian, SKU, voucher, 2 order contoh).
3. Verifikasi seeder:
   ```powershell
   mysql -u root -e "USE primus_store; SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS skus FROM skus; SELECT COUNT(*) AS products FROM products;"
   ```
   Ekspektasi: `users ≥ 2`, `skus = 6`, `products = 4`.
4. Siapkan kredensial DB untuk `.env` Laravel: user `root` (default Laragon), password kosong, DB `primus_store`.

### 3. Perintah setup (Laragon Windows)
```powershell
# Jalankan Laragon, pastikan service ON
laragon services up

# Import skema (sekali, atau setelah DROP & re-create)
mysql -u root < "D:\yeeeeey\primus store\database.sql"

# Cek tabel
mysql -u root -e "USE primus_store; SHOW TABLES;"
```

### 4. Kontrak/struktur data
- DB `primus_store`, collation `utf8mb4_unicode_ci`.
- Kredensial: `DB_USERNAME=root`, `DB_PASSWORD=` (kosong), `DB_DATABASE=primus_store`, `DB_PORT=3306`.
- Seeder password contoh: admin `admin123`, customer `customer123` (bcrypt cost 10, hash di `database.sql` baris 448–449).

### 5. Skenario testing & data uji
- **Verifikasi seeder**: 1 super-admin (`admin@primus.id`), 1 customer (`rudi@mail.com`), 6 SKU, 2 voucher (`PROMO10`, `GRATISOJK`), 2 order contoh (`PS-20260101-0001` delivered, `PS-20260102-0002` processing).
- **Test login**: `admin@primus.id`/`admin123` → role admin; `rudi@mail.com`/`customer123` → role customer.
- **Data uji checkout**: SKU `RC3-STAN-EASY` (stok 50), zona `Jakarta & Depok` (base 10000), voucher `PROMO10` (10%).

### 6. Risiko, edge case, rollback
| Risiko / edge case | Mitigasi | Rollback |
|--------------------|----------|----------|
| MySQL 8 vs 5.7 (FULLTEXT, JSON) | Laragon default MySQL 8; cek `SELECT VERSION();` | Reinstall Laragon, pastikan MySQL 8 |
| `utf8mb4` collation | `utf8mb4_unicode_ci` (database.sql baris 8) | `ALTER DATABASE primus_store CHARACTER SET utf8mb4` |
| Password root tidak kosong | Set `DB_PASSWORD` di `.env` | Ubah password via Laragon panel |
| FK check saat DROP | `database.sql` hapus ANAK→INDUK (baris 13–36) | Jangan impor partial; selalu `DROP TABLE IF EXISTS` dulu |

---

# B. Struktur Proyek (Monorepo)

## T-BE-01 · Repo & CI Dasar Monorepo — P0 — 8J

### 1. Tujuan & file terdampak
Tujuan: monorepo 4 workspace + `shared`, CI per workspace, `Makefile`, `docker-compose.yml`.
File terdampak: struktur folder (lihat `desain.md` §2), `composer.json`, `Cargo.toml`, `package.json` ×2, `.github/workflows/*`.

### 2. Langkah implementasi berurutan
1. Buat struktur (sesuai `desain.md` §2):
   ```
   primus-store/
   ├── .github/workflows/   (laravel-ci, rust-ci, frontend-ci, contract-test)
   ├── Makefile
   ├── docker-compose.yml
   ├── .env.example
   ├── docs/kontrak-rust.json
   ├── laravel-api/
   ├── rust-service/
   ├── user-app/
   ├── admin-app/
   └── shared/
   ```
2. `laravel-api`: `composer create-project laravel/laravel laravel-api` (PHP 8.2+). Sesuaikan `routes/api.php` ke `/api/v1`.
3. `rust-service`: `cargo new rust-service`, tambah `Cargo.toml` (axum, serde, thiserror, anyhow, tower, tracing). `#![deny(unsafe_code)]` di `lib.rs`.
4. `user-app` & `admin-app`: `npm create vite@latest` (react-ts). Tambah Tailwind + design tokens dari `desain-token.json`.
5. `shared`: `api-types.ts` (tipe respons), `status.ts` (enum status order/payment/shipment), `rust-contract/` (mirror `kontrak-rust.json`).
6. `Makefile`: target `setup`, `migrate`, `seed`, `test`, `run-api`, `run-user`, `run-admin`, `run-rust`.
7. CI: tiap workspace punya lint+test gate (PSR-12/Laravel, rustfmt+clippy/Rust, tsc+ESLint/Vitest/FU & FA).

### 3. Perintah setup
```powershell
# Laravel
cd laravel-api
composer install
copy .env.example .env
# edit .env: DB_DATABASE=primus_store, DB_USERNAME=root, DB_PASSWORD=
php artisan key:generate

# Rust
cd ..\rust-service
cargo build

# Frontend
cd ..\user-app
npm install
cd ..\admin-app
npm install
```

### 4. Kontrak/struktur data
- `shared/status.ts`:
  ```ts
  export const ORDER_STATUS = ['new','processing','ready','shipped','delivered','cancelled','refunded'] as const;
  export const PAYMENT_STATUS = ['pending','paid','refunded','cancelled'] as const;
  export const SHIPMENT_STATUS = ['ready','picked','in_transit','delivered'] as const;
  ```
- `kontrak-rust.json`: skema request/response SearchSvc & Webhook (1 file, di-test 2 sisi).

### 5. Skenario testing
- `make test` → semua workspace pass (lint merah = CI gate).
- Contract test: skema `kontrak-rust.json` sama di `shared` & `rust-service/contracts`.

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| Kontrak drift Rust↔Laravel | `kontrak-rust.json` 1 sumber + contract-test CI | Ganti versi kontrak (R3), naik minor |
| Build Vite + PHP beda versi | Kunci versi di lockfile | `npm ci` / `composer install` ulang |
| Monorepo CI lambat | CI per workspace paralel | Cache lockfile di runner |

---

# C. Migrasi Database

## T-BE-02 · Skema DB + Migrasi Laravel — P0 — 16J

### 1. Tujuan & file terdampak
Tujuan: 21 tabel jadi migrasi Laravel (bukan hanya SQL impor), seeder super-admin + data awal.
File terdampak: `laravel-api/database/migrations/*.php` (21 file), `database/seeders/*`.

### 2. Langkah implementasi berurutan
1. Convert tiap `CREATE TABLE` di `database.sql` ke migrasi Laravel (urutan INDUK→ANAK):
   - `users`, `couriers`, `zones` → `addresses`
   - `categories`, `tags` → `products`, `product_images`, `product_variants`, `variant_tags`, `skus`
   - `carts`, `cart_items` → `vouchers`
   - `orders`, `order_items`, `payments` → `shipments` → `reviews`, `cs_tickets` → `audit_logs`
2. Simpan `DROP TABLE` sebagai `down()` (rollback) urut terbalik.
3. Seeder: `DatabaseSeeder` memanggil `UserSeeder` (super-admin + customer), `ZoneSeeder`, `CourierSeeder`, `CategorySeeder`, `TagSeeder`, `ProductSeeder`, `VariantSeeder`, `SkuSeeder`, `VoucherSeeder`.
4. Jalankan migrasi & seeder.

### 3. Perintah
```powershell
cd laravel-api
php artisan migrate:fresh --seed   # drop semua + migrate + seeder (dev)
php artisan migrate               # incremental
php artisan db:seed --class=UserSeeder   # seeder spesifik
```

### 4. Kontrak/struktur data
Contoh migrasi `skus` (inti stok per-SKU, A8):
```php
Schema::create('skus', function (Blueprint $table) {
    $table->unsignedBigInteger('id')->autoIncrement();
    $table->string('code', 40)->unique();
    $table->unsignedBigInteger('product_id');      // denormalisasi
    $table->unsignedBigInteger('variant_id');
    $table->unsignedInteger('stock_qty')->default(0);
    $table->decimal('hpp', 14, 0)->nullable();
    $table->boolean('is_active')->default(true);
    $table->softDeletes();
    $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
    $table->foreign('variant_id')->references('id')->on('product_variants')->onDelete('restrict');
});
```
- `orders` constraint: `CHECK (total = subtotal + shipping_cost - discount)` (database.sql baris 309).
- `order_items`: `CHECK (subtotal = qty * unit_price)` (snapshot, baris 324).

### 5. Skenario testing
- `php artisan test --filter=Migrations` → semua tabel ada, FK benar.
- Seeder: `users` = 2 (1 admin, 1 customer), `skus` = 6, `vouchers` = 2.
- Uji `CHECK`: insert order dengan `total != subtotal+ship-disc` → ditolak DB.

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| `migrate:fresh` hapus data | Hanya dev; prod pakai `migrate` + backup | `php artisan migrate:rollback` (down) |
| FK `RESTRICT` saat hapus produk ber-SKU ter-order | Sesuai aturan (tak boleh hapus) | Nonaktifkan, jangan hapus (FR-035) |
| FULLTEXT index gagal di MySQL < 8 | Pastikan MySQL 8 | `ALTER TABLE products ADD FULLTEXT ...` manual |
| Urutan migrasi salah (FK terhalang) | Urut INDUK→ANAK di `down()` | Urut terbalik saat rollback |

---

# D. Autentikasi (Sanctum + RBAC)

## T-BE-04 · Auth & RBAC (Sanctum) — P0 — 16J

### 1. Tujuan & file terdampak
Tujuan: register/login/logout/reset, guard role (customer/admin), lock 5x→15mnt, audit login.
File terdampak: `app/Http/Controllers/Api/V1/AuthController.php`, `app/Http/Middleware/EnsureRole.php`, `app/Http/Requests/*` (RegisterRequest, LoginRequest), `app/Models/User.php`, `routes/api.php`.

### 2. Langkah implementasi berurutan
1. `AuthController`:
   - `register`: validasi (name, email unik, password ≥8 + 1 huruf+angka), `Hash::make` (bcrypt/argon2), `role=customer`, buat token Sanctum, `201 { user, token }`.
   - `login`: cek hash; gagal → `failed_login_count++`, pesan generik `AUTH_FAILED` (tak bocor email/pw); ≥5 → `status=locked`, `423 AUTH_LOCKED` (15 mnt). Sukses → token Sanctum (access + refresh).
   - `logout`: cabut token (`204`).
   - `password-reset`: link berumur, sekali pakai (`reset_token_hash`), sesi lama dicabut.
   - `me`: load user + role.
2. Middleware `EnsureRole('admin')`: guard endpoint `/admin/*` (super-admin saja, A4). Customer guard endpoint customer (NFR-S2).
3. Audit: semua mutasi auth → `AuditService::log(actor, action, entity, before, after)` di dalam transaksi (M8).
4. Token: Sanctum personal access token berumur; session di Redis (prod) → stateless horizontal scale (NFR-SC2).

### 3. Perintah
```powershell
cd laravel-api
# generate Sanctum (sudah ada di Laravel 9+)
php artisan migrate --force          # tabel personal_access_tokens
# test endpoint
curl -X POST http://localhost/api/v1/auth/login -H "Content-Type: application/json" -d "{\"email\":\"admin@primus.id\",\"password\":\"admin123\"}"
```

### 4. Kontrak API (desain.md §3.1)
| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| POST | `/auth/register` | public | `{name, email, password}` | `201 { user, token }` |
| POST | `/auth/login` | public | `{email, password}` | `200 { user, token }`; gagal `422 AUTH_FAILED` |
| POST | `/auth/logout` | customer/admin | — | `204` |
| POST | `/auth/password-reset` | public | `{email}` | `200` (idempotent) |
| POST | `/auth/password-restore` | public | `{token, password}` | `200` (token revoked) |
| GET | `/auth/me` | customer/admin | — | `200 { user, role }` |

### 5. Skenario testing
- **Unit** (`AuthTest`):
  - register sukses → user `role=customer`, token ada.
  - register email duplikat → `422`.
  - login sukses → `200` + token; `failed_login_count` reset 0.
  - login gagal 5x → `423 AUTH_LOCKED`; `status=locked`.
  - reset token sekali-pakai → kedua kali ditolak.
- **Feature** (`routes/api.php`):
  - `/auth/me` tanpa token → `401`.
  - `/admin/*` dengan token customer → `403`.
  - `/admin/*` dengan token admin → `200`.
- **Data uji**: `admin@primus.id`/`admin123` (admin), `rudi@mail.com`/`customer123` (customer).

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| Lock tak reset setelah sukses | Reset `failed_login_count=0` saat login sukses | Tambah logika reset |
| Token bocor di log | Jangan log token; audit hanya `actor_id` | Cek `audit_logs` |
| Reset link bocor email | Idempotent, pesan sama ada/tak ada | Tak bocor keabsahan |
| CSRF SPA | Sanctum token + httpOnly cookie (first-party) | Guard `EnsureRole` |
| Rollback feature | `migrate:rollback` tabel `personal_access_tokens` | Jangan hapus data user |

---

# E. Modul Produk (Katalog, Varian, SKU, Pencarian)

## T-BE-06 · Katalog & Varian CRUD — P0 — 16J

### 1. Tujuan & file terdampak
Tujuan: CRUD produk/kategori/tag/varian/SKU; validasi harga Rp bulat, gambar ≥1; nonaktifkan (tak hapus) ter-order.
File terdampak: `app/Http/Controllers/Api/V1/Admin/ProductAdminController.php`, `app/Services/StockLockService.php`, `app/Models/{Product,ProductVariant,Sku,Category,Tag}.php`, `app/Http/Requests/*`.

### 2. Langkah implementasi berurutan
1. `ProductAdminController`:
   - `store`: validasi `name`, `category_id` (ada), `price` (integer, Rp bulat A1), `weight_grams`, gambar ≥1 (FR-006).
   - `update`: edit field; `price` per-varian (bukan induk, A1).
   - `destroy`: jika produk punya SKU ter-order → `409` (nonaktifkan, FR-035).
   - `storeVariant`: 1 varian = 1 kombinasi (A8); `price` per-varian.
   - `storeSku`: `code` unik, `stock_qty` ≥0, `hpp` opsional.
2. `StockLockService`: `SELECT ... FOR UPDATE` stok per-SKU (R1/O2); decrement atomik; rollback bila gagal.
3. Validasi: harga integer (`integer` + `>= 0`), gambar ≥1 (relasi `product_images`), kategori ber-produk tak dihapus (`409`).
4. Audit: semua mutasi produk → `AuditService`.

### 3. Perintah
```powershell
cd laravel-api
# test endpoint admin (token admin)
$tok = (curl -s -X POST http://localhost/api/v1/auth/login -H "Content-Type: application/json" -d "{\"email\":\"admin@primus.id\",\"password\":\"admin123\"}" | ConvertFrom-Json).token
curl -X POST http://localhost/api/v1/admin/products -H "Authorization: Bearer $tok" -H "Content-Type: application/json" -d "{\"name\":\"Cube X\",\"category_id\":5,\"price\":120000,\"weight_grams\":80}"
```

### 4. Kontrak API (desain.md §3.2)
| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| GET | `/products` | public | `?sort=&page=&category=&difficulty=&material=&min_price=&max_price=&in_stock=` | `200 { data[], meta }` |
| GET | `/products/search` | public | `?q=&category=&difficulty=&material=&min_price=&max_price=&in_stock=` | `200 { data[] }` |
| GET | `/products/{id}` | public | — | `200 { product, variants[{skus[]}] }`; nonaktif → `404` |
| POST | `/admin/products` | admin | `{name, category_id, price, weight_grams, images[]}` | `201` |
| PATCH | `/admin/products/{id}` | admin | `{...}` | `200` |
| POST | `/admin/products/{id}/variants` | admin | `{name, price, tag_ids[]}` | `201` |
| POST | `/admin/products/{id}/images` | admin | MultipartFile, `is_primary`, `sort_order` | `201` |

Respons `GET /products/{id}`:
```json
{
  "id": 1,
  "name": "Rubik Cube 3x3 Standard",
  "price": 150000,
  "weight_grams": 90,
  "category": {"id":5,"name":"Speedcube 3x3"},
  "images": [{"url":"/storage/products/rubik3x3-a.jpg","is_primary":true}],
  "variants": [
    {"id":1,"name":"Standard-Easy","price":150000,
     "tags":[{"name":"Medium","type":"difficulty"},{"name":"Kayu","type":"material"}],
     "skus":[{"code":"RC3-STAN-EASY","stock_qty":50,"is_active":true}]}
  ]
}
```

### 5. Skenario testing
- **Unit** (`ProductServiceTest`):
  - create produk + varian + SKU → relasi benar, `stock_qty` default.
  - harga desimal → ditolak (A1 integer).
  - hapus produk ber-SKU ter-order → `409`, produk jadi `inactive` (bukan hapus).
  - kategori ber-produk dihapus → `409`.
- **Feature** (`ProductApiTest`):
  - `GET /products/search?q=Rubik&difficulty=Expert` → hasil berisi varian tag Expert.
  - `GET /products/{id}` nonaktif → `404`.
  - `GET /products/{id}` → stok real-time per-SKU (O2).
- **Data uji**: produk seed (id 1–4), varian (id 1–6), SKU (id 1–6, stok 50/20/30/10/25/40), kategori (id 1–5), tag (id 1–5).

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| Hapus produk ter-order | `RESTRICT` FK + `409` + nonaktifkan | Tak bisa hapus; `is_active=false` |
| Harga desimal (Rp koma) | Validasi `integer`, `DECIMAL(14,0)` | Ubah input |
| FULLTEXT lambat | Index `ft_products_search`; Rust fase 2 | Fallback MySQL |
| Gambar <1 | Validasi relasi, `409` | Tambah gambar |
| Stok negatif | `unsigned` + validasi `stock_qty ≥ 0` | Tak bisa negatif |

## T-BE-07 · Pencarian & Filter (FULLTEXT) — P0 — 12J

### 1. Tujuan & file terdampak
Tujuan: `GET /products/search` + filter kategori/level/bahan/harga/stok; KPI O4.
File terdampak: `app/Http/Controllers/Api/V1/ProductController.php` (method `search`), `app/Services/SearchService.php` (route ke FULLTEXT atau Rust), `SearchRequest` (Form Request).

### 2. Langkah implementasi berurutan
1. `SearchService`:
   - `USE_RUST_SEARCH=false` (MVP) → query FULLTEXT MySQL + filter Eloquent.
   - `USE_RUST_SEARCH=true` (fase 2) → HTTP Rust (`127.0.0.1:PORT_RUST`), timeout 300 ms, fallback FULLTEXT.
2. Filter: `category`, `difficulty` (tag type=difficulty), `material` (tag type=material), `min_price`/`max_price`, `in_stock`.
3. Paginasi default 24; tersinkron URL (FR-010).
4. KPI O4: track apakah user pakai search/filter → klik produk ≥40%.

### 3. Perintah
```powershell
curl "http://localhost/api/v1/products/search?q=wood&material=Kayu&difficulty=Expert&in_stock=1" -H "Accept: application/json"
```

### 4. Kontrak
- Query: `q` (FULLTEXT), `category`, `difficulty`, `material`, `min_price`, `max_price`, `in_stock`, `page`, `sort`.
- Respons: `{ data: [product{variants[skus]}], meta: { total, page, per_page } }`.

### 5. Skenario testing
- **Unit**: filter `difficulty=Expert` → hanya varian ber-tag Expert (seed: Burr Deluxe-Expert).
- **Feature**: `q=Rubik` → produk id 1; `in_stock=1` → hanya SKU `stock_qty>0`.
- **Data uji**: tag `Expert` (id 3) terpasang varian 4 (`Deluxe-Expert`) & 5.

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| FULLTEXT ad-hoc lambat (R4) | Index + Rust fase 2 | Fallback MySQL |
| Query kosong | Default tanpa `q` = list semua | Tak ada filter |
| Harga di luar range | `min_price`/`max_price` validasi integer | Tak ada hasil = kosong state |

---

# F. Keranjang & Checkout (Pipeline Order + Stok-Lock)

## T-BE-08 · Keranjang — P0 — 12J

### 1. Tujuan & file terdampak
Tujuan: CRUD cart item (qty per-SKU), validasi `qty ≤ stok`, apply voucher 1/order, clear.
File terdampak: `app/Http/Controllers/Api/V1/CartController.php`, `app/Services/CartService.php`, `app/Models/Cart.php` (`Carts`, `CartItems`).

### 2. Langkah implementasi berurutan
1. `CartService`:
   - 1 cart aktif per user (`carts.status=active`).
   - `addItem`: `UNIQUE (cart_id, sku_id)` → qty +=; validasi `qty ≤ stock` (SKU, real-time) bila `>` → `409 STOCK_INSUFFICIENT` (M6/O2).
   - `updateItem`: qty 0 → hapus.
   - `applyVoucher`: validasi kode (ada, aktif, periode, `min_purchase`/`min_items`, `usage_limit`), 1 voucher/order (A2).
   - `total`: subtotal = Σ(qty × harga SKU); ongkir = f(zona, berat); diskon = voucher.
2. Validasi stok real-time saat masuk keranjang (M6).
3. Audit mutasi cart.

### 3. Perintah
```powershell
# tambah item (token customer)
curl -X POST http://localhost/api/v1/cart/items -H "Authorization: Bearer $cust" -H "Content-Type: application/json" -d "{\"sku_id\":1,\"qty\":2}"
# apply voucher
curl -X POST http://localhost/api/v1/cart/apply-voucher -H "Authorization: Bearer $cust" -H "Content-Type: application/json" -d "{\"code\":\"PROMO10\"}"
```

### 4. Kontrak API (desain.md §3.3)
| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| GET | `/cart` | customer | — | `200 { items:[{sku, qty, price, stock}], total }` |
| POST | `/cart/items` | customer | `{sku_id, qty}` | `201`; `qty>stok` → `409 STOCK_INSUFFICIENT` |
| PATCH | `/cart/items/{sku_id}` | customer | `{qty}` (0=hapus) | `200` |
| DELETE | `/cart/items/{sku_id}` | customer | — | `204` |
| POST | `/cart/apply-voucher` | customer | `{code}` | `200` diskon; `422 VOUCHER_INVALID` |
| POST | `/cart/clear` | customer | — | `204` |

### 5. Skenario testing
- **Unit** (`CartServiceTest`):
  - tambah 2 SKU sama → qty bertambah (UNIQUE cart+sku).
  - `qty > stock` → `409`.
  - voucher `PROMO10` (min_purchase 0) di subtotal 300000 → diskon 10% = 30000.
  - voucher `GRATISOJK` min_purchase 300000 di subtotal 200000 → `422`.
  - voucher habis pakai (`usage_limit`) → `422`.
- **Data uji**: SKU `RC3-STAN-EASY` (stok 50), voucher `PROMO10` (10%), `GRATISOJK` (min 300000).

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| Stok berubah saat di keranjang | Validasi ulang saat checkout (stok-lock) | `409` saat checkout |
| 2 voucher sekaligus | 1 voucher/order (A2), `used_count` | Tolak |
| Voucher kedaluwarsa | Validasi `valid_from/until` | `422` |
| Cart ditinggal | `status=abandoned` (timeout) | Auto-abandoned |

## T-BE-09 · Pipeline Checkout & Order (Stok-Lock) — P0 — 24J — **JALUR KRITIS**

### 1. Tujuan & file terdampak
Tujuan: `POST /checkout` atomik: validasi akun, stok-lock (`SELECT ... FOR UPDATE`), buat order+payment+order_items+shipment, snapshot harga, rollback bila gagal. KPI O2 (over-sell=0), O5.
File terdampak: `app/Http/Controllers/Api/V1/CheckoutController.php`, `app/Services/CheckoutService.php`, `app/Services/StockLockService.php`, `app/Services/OrderStateMachine.php`, `app/Models/Order.php`.

### 2. Langkah implementasi berurutan
1. `CheckoutService::createOrder(user, request)`:
   - `request`: `{ address_id, payment_method, voucher_code? }`.
   - Ambil cart aktif user, validasi alamat (punya user, `is_active`, zona ada).
   - **STOK-LOCK**: `SELECT stock_qty FROM skus WHERE id=? FOR UPDATE` per item; bila `qty > stock` → `409 STOCK_INSUFFICIENT` + rollback (tak ubah stok).
   - Snapshot: `subtotal` (harga saat ini per-SKU), `shipping_cost` (f(zona, berat)), `discount` (voucher).
   - Buat `orders` (status `new`, snapshot alamat/zona/kurir, A3), `order_items` (snapshot `unit_price`), `payments` (status `pending`, method), `shipments` (status `ready`).
   - `decrement stock_qty` per-SKU (transaksi atomik).
   - `carts.status=converted`.
   - Voucher: `used_count++`, `orders.voucher_id`.
   - `order_no` format `PS-YYYYMMDD-NNNN`.
   - Audit: `order` created.
2. `OrderStateMachine`: transisi sah `new→processing→ready→shipped→delivered`; `cancelled` (dari new/processing); `refunded` (dari delivered).
3. 1 transaksi DB; bila step gagal → `DB::rollBack()` (O2).
4. `payments.paid_at` diisi saat `paid` (O3); `orders.ready_at` saat `ready` (SLA O5 ≤ 15 mnt).

### 3. Perintah
```powershell
curl -X POST http://localhost/api/v1/checkout -H "Authorization: Bearer $cust" -H "Content-Type: application/json" -d "{\"address_id\":1,\"payment_method\":\"qris\",\"voucher_code\":\"PROMO10\"}"
```

### 4. Kontrak API (desain.md §3.4)
| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| POST | `/checkout` | customer | `{address_id, payment_method: qris\|transfer\|cod, voucher_code?}` | `201` order+payment (`pending`); stok-lock gagal → `409 STOCK_INSUFFICIENT` + rollback |
| GET | `/orders` | customer | `?status=&page=` | `200 { data[] }` |
| GET | `/orders/{order_no}` | customer/admin | — | `200` detail (item, total, payment, shipping, alamat, riwayat) |
| POST | `/orders/{order_no}/cancel` | customer | `{reason?}` | hanya sebelum `processing`; stok kembali (FR-020) |

Respons `POST /checkout` (sukses):
```json
{
  "data": {
    "order": {
      "order_no": "PS-20260103-0003",
      "status": "new",
      "subtotal": 300000,
      "shipping_cost": 10000,
      "discount": 30000,
      "total": 280000,
      "payment": {"method":"qris","status":"pending"},
      "items": [{"sku_code":"RC3-STAN-EASY","qty":2,"unit_price":150000,"subtotal":300000}]
    }
  }
}
```
Error stok tidak cukup:
```json
{ "error": { "code":"STOCK_INSUFFICIENT", "message":"Stok RC3-PRO-MED tidak cukup (20), diminta 25.", "details":[{"sku":"RC3-PRO-MED","available":20,"requested":25}] } }
```

### 5. Skenario testing
- **Unit** (`CheckoutServiceTest`, dengan transaksi DB nyata):
  - checkout normal → order `new`, payment `pending`, stok decrement, cart `converted`.
  - `qty > stock` → `409`, stok tak berubah, tak ada order (rollback).
  - 2 request konkuren checkout SKU sama → hanya 1 sukses, yang lain `409` (race, O2).
  - voucher dipakai → `discount` benar, `used_count++`.
  - `total = subtotal + shipping - discount` (CHECK constraint).
- **Feature** (`CheckoutApiTest`):
  - `POST /checkout` → `201`; stok turun; `GET /orders/{no}` ada.
  - `POST /checkout` dengan alamat tak punya user → `422`.
  - `cancel` setelah `processing` → `409 ORDER_STATE_INVALID`.
  - `cancel` saat `new` → stok kembali.
- **Data uji**:
  - SKU `RC3-STAN-EASY` stok 50; checkout qty 2 → stok 48.
  - Voucher `PROMO10` → diskon 10%.
  - Zona `Jakarta & Depok` base 10000 → `shipping_cost` sesuai berat.
  - 2 order konkuren qty 30 SKU `BR6-DLX-EXP` (stok 10) → 1 sukses, 1 `409`.

### 6. Risiko, edge case, rollback
| Risiko | Mitigasi | Rollback |
|--------|----------|----------|
| **Over-sell race (R1/O2)** | `SELECT ... FOR UPDATE` + transaksi atomik | 0 over-sell; test konkuren |
| Stok balik saat cancel | `stock_qty += qty` saat cancel/refund (FR-020/025) | Audit stok-log |
| Voucher dobel | 1/order + `used_count` atomik | Tolak |
| Payment tak dibuat | Buat payment di transaksi checkout | Rollback order |
| Ongkir zona tak dikenal | Validasi zona, `422 ZONE_NOT_FOUND` | Tolak checkout |
| Rollback feature | `migrate:rollback` tabel `orders` dst | Jangan hapus order (soft) |

---

# G. Ringkasan Jalur Eksekusi

```
T-xx-00 (setup env) → T-BE-01 (repo/CI) → T-BE-02 (migrasi)
→ T-BE-04 (auth) → T-BE-06 (produk) → T-BE-07 (search)
→ T-BE-08 (cart) → T-BE-09 (checkout+stok-lock)  ← JALUR KRITIS MVP
```

Setelah `T-BE-09`, lanjut ke modul pembayaran/tracking (Sprint MVP-2) sesuai `task.md`.

## Catatan
- Semua perintah PowerShell untuk Laragon Windows; `mysql -u root` karena password root Laragon default kosong.
- Kontrak API merujuk `desain.md` §3; tipe status merujuk `shared/status.ts`.
- Uji stok-lock WAJIB test konkuren (race) untuk menjamin KPI O2 ≤ 1% over-sell.
- `database.sql` = sumber DDL; migrasi Laravel = sumber kebenaran runtime (saling selaras).
