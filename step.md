# Step-By-Step Pengerjaan — Primus Store

> Panduan **step-by-step per bagian** untuk membangun Primus Store, terpisah per sisi
> **User** (`user-app`, pembeli) dan **Admin** (`admin-app`, pengelola), plus bagian bersama
> (environment, backend, QA). Checklist `[ ]` untuk progres.

> Sumber: `task.md` (epic/story/task), `tech_task.md` (instruksi teknis Laragon),
> `desain.md` (arsitektur + API), `database.sql` (DDL+seeder), `theme.md`/`desain-token.json`
> (token visual), `rules.md` (aturan baku), `prd.md` (FR), `user_pengguna.md` (persona/journey).

> Urutan logis: **0 Bersama → 1 Backend (skeleton) → 2 Admin → 3 User → 4 Pembayaran/Tracking (satu alur, dua sisi) → 5 QA → 6 Fase 2 Rust**.
> Tiap bagian punya **exit criteria** sebelum lanjut ke berikutnya.

## Cara pakai
- Tandai `[x]` saat selesai, `[~]` saat in-progress.
- Jalankan **berurutan dalam bagian** (urutan step); bagian boleh paralel antar developer
  (User & Admin terpisah) setelah fondasi (bagian 0–1) selesai.
- Setiap step merujuk `S-*` (story) di `task.md` dan `T-*` di `tech_task.md`.

---

# 0. BERSAMA — Environment & Fondasi (wajib selesai lebih dulu)

> Tanpa bagian ini, sisi User dan Admin tak bisa mulai. Jalur kritis.

- [x] **0.1** Laragon ON, PHP 8.2 + MySQL 8 jalan, service aktif (`laragon services up`). *(T-xx-00)*
- [x] **0.2** Impor skema + seeder: `mysql -u root < database.sql` → DB `primus_store` (21 tabel).
- [x] **0.3** Verifikasi seeder: `users=2`, `skus=6`, `products=4`, `vouchers=2`, 2 order contoh.
- [x] **0.4** Buat monorepo 4 workspace + `shared` (struktur `desain.md` §2). *(T-BE-01)*
- [x] **0.5** `laravel-api`: `composer install`, `.env` (`DB_DATABASE=primus_store`, `DB_USERNAME=root`), `php artisan key:generate`.
- [x] **0.6** `rust-service` skeleton (`cargo build`), `user-app` & `admin-app` (`npm install` + Vite + Tailwind + design tokens).
- [x] **0.7** `shared/status.ts` (enum status order/payment/shipment) + `kontrak-rust.json`.
- [x] **0.8** CI per workspace (PSR-12, rustfmt+clippy, tsc+ESLint) + `Makefile` (`make test` hijau).
- [x] **0.9** Migrasi Laravel: `php artisan migrate:fresh --seed` → 21 tabel + seeder. *(T-BE-02)*

**Exit criteria:** `make test` hijau di semua workspace; DB ter-migrate+seeder; kredensial admin `admin@primus.id`/`admin123` bisa login manual via SQL.

---

# 1. BACKEND — Skeleton (dipakai User & Admin)

> Endpoint yang dipakai kedua sisi. Kerjakan sebelum UI. Jalur kritis.

## 1.1 Autentikasi & RBAC *(T-BE-04, S-BE-04)*
- [x] **1.1.1** `AuthController`: register, login, logout, password-reset, password-restore, me.
- [x] **1.1.2** Guard `EnsureRole`: `/admin/*` = admin saja (super-admin, A4); customer guard.
- [x] **1.1.3** Lock 5x gagal → 15 mnt (`423 AUTH_LOCKED`), reset counter saat sukses.
- [x] **1.1.4** Audit log login + semua mutasi auth (append-only, dalam transaksi).
- [x] **1.1.5** Test: register/login/lock/reset + guard (admin ke `/admin/*` OK, customer ditolak `403`).

## 1.2 Katalog & Varian & SKU *(T-BE-06, S-BE-06)*
- [x] **1.2.1** CRUD produk: validasi `price` integer (Rp bulat, A1), gambar ≥1, `weight_grams`.
- [x] **1.2.2** CRUD kategori (max 2 level), tag (difficulty/material/other).
- [x] **1.2.3** CRUD varian (1 kombinasi, A8) + relasi `variant_tags` (N:M).
- [x] **1.2.4** CRUD SKU (`code` unik, `stock_qty` per-SKU, A8; ter-order → nonaktifkan, tak hapus).
- [x] **1.2.5** `GET /products/{id}` tampil varian + SKU + stok real-time; nonaktif → `404`.
- [x] **1.2.6** Hapus produk/kategori ber-produk → `409`, nonaktifkan (FR-035).

## 1.3 Pencarian & Filter *(T-BE-07, S-BE-07)*
- [x] **1.3.1** `GET /products/search` FULLTEXT + filter `category/difficulty/material/min_price/max_price/in_stock`.
- [x] **1.3.2** Paginasi default 24, tersinkron URL (FR-010); KPI O4.
- [x] **1.3.3** `SearchService` flag `USE_RUST_SEARCH` (MVP=false→FULLTEXT; fase 2→Rust + fallback).

## 1.4 Keranjang *(T-BE-08, S-BE-08)*
- [x] **1.4.1** 1 cart aktif/user; `UNIQUE (cart_id, sku_id)`.
- [x] **1.4.2** Tambah/ubah/hapus item; validasi `qty ≤ stock` (`409 STOCK_INSUFFICIENT`, M6/O2).
- [x] **1.4.3** `apply-voucher`: validasi kode, periode, `min_purchase/min_items`, `usage_limit`, 1/order (A2).
- [x] **1.4.4** `GET /cart` hitung subtotal + ongkir f(zona,berat) + diskon.

## 1.5 Checkout & Order (STOK-LOCK) *(T-BE-09, S-BE-09)* — **JALUR KRITIS**
- [x] **1.5.1** `CheckoutService`: ambil cart + validasi alamat (punya user, aktif, zona ada).
- [x] **1.5.2** Stok-lock atomik `SELECT ... FOR UPDATE` per-SKU; `qty>stock` -> `409` + rollback (O2).
- [x] **1.5.3** Snapshot: `subtotal`, `shipping_cost`, `discount`; buat `orders` + `order_items` + `payments(pending)` + `shipments(ready)` dalam 1 transaksi.
- [x] **1.5.4** Decrement stok; `carts.status=converted`; `order_no` `PS-YYYYMMDD-NNNN`.
- [x] **1.5.5** `OrderStateMachine`: transisi sah `new->processing->ready->shipped->delivered / cancelled / refunded`.
- [x] **1.5.6** `GET /orders`, `GET /orders/{order_no}` (detail + riwayat), `POST /orders/{no}/cancel` (sebelum processing, stok kembali, FR-020).
- [x] **1.5.7** Test konkuren: 2 checkout SKU sama -> 1 sukses, 1 `409` (race, O2).

**Exit criteria 1:** dari register → katalog → keranjang → checkout, order `new` + payment `pending` + stok turun, tanpa over-sell. API semua modul P0 siap di `/api/v1`.

---

# 2. SISI ADMIN (admin-app)

> Persona: 1 super-admin (A4), desktop wide. Rujukan UI: folder UI Admin/ (desktop + mobile).
> Jalankan setelah bagian 1.

The admin UI consists of 7 page components in `admin-app/src/pages/`. Each section below corresponds to one page file, with sub-steps detailing the features within that page.

## 2.1 LoginPage *(T-FA-01, S-FA-01)*
- [x] **2.1.1** Halaman login admin dengan form email/password, tombol masuk, pesan error AUTH_LOCKED, show-password, dan catatan audit.
- [x] **2.1.2** Layout sidebar + topbar responsive (desktop/mobile).
- [x] **2.1.3** Router dan guard role=admin (seluruh route admin hanya bisa diakses super-admin).
- [x] **2.1.4** Login admin (super-admin) -> dashboard. *(UI: admin_login_primus_store desktop/mobile)*

## 2.2 DashboardPage *(T-FA-08, S-BE-19)*
- [x] **2.2.1** Halaman dashboard: kartu KPI (omzet, margin, order, SLA, CS/kurir) + chart omzet, status order, produk terlaris, stok rendah. *(UI: admin_dashboard_primus_store desktop/mobile)*
- [x] **2.2.2** Koneksi ke `GET /api/v1/admin/dashboard` (period all/today/7d/30d) dengan state loading, empty, error.

## 2.3 CategoryPage *(T-FA-02, S-FA-02)*
- [x] **2.3.1** Halaman daftar kategori: list beserta struktur tree max 2 level, tab view (Kategori/Tag).
- [x] **2.3.2** Form tambah/ubah kategori dengan tag management, is_primary, sort_order.
- [x] **2.3.3** Hapus kategori dengan konfirmasi (409 jika ber-produk).
- [x] **2.3.4** Validasi kategori tidak boleh dihapus jika sudah memiliki produk ter-assign (409).
- [x] **2.3.5** Tampilan responsif mobile: grid kolom satu di bawah 760px, tap target 44px, focus-visible ring.

## 2.4 ProductFormPage *(T-FA-02, S-FA-02)*
- [x] **2.4.1** Form tambah/edit produk: informasi (nama, deskripsi, kategori, harga, berat), gambar (min 1 dengan preview, is_primary, sort_order).
- [x] **2.4.2** Varian + tag (level/bahan) management di form detail produk: +/-Tambah Varian/+Tambah tag.
- [x] **2.4.3** SKU management: code, stock_qty, HPP; +/-Tambah SKU button.

## 2.5 ProductListPage *(T-FA-02, S-FA-02)*
- [x] **2.5.1** Daftar produk dengan table + card view, search/filter (by name, category, status, stok), pagination.
- [x] **2.5.2** Aksi per baris: edit, nonaktifkan/aktifkan, hapus (jika tidak ada order).
- [x] **2.5.3** Empty state, loading state, dan error state untuk saat fetch gagal.
- [x] **2.5.4** Pencil/nonaktifkan icons dengan cursor: pointer dan accessible name.
- [x] **2.5.5** Responsif mobile: stack kolom satu di bawah 760px, horizontal overflow terhindari, tap target minimum 44px.

## 2.6 Order Admin *(FR-021–030, FR-031/034, T-FA-04/05)*
- [x] **2.6.1** Daftar order dari API: tab counter, filter URL-sync (termasuk verifikasi gagal), pencarian nomor `PRM`, filter tanggal/pembayaran/metode/pengiriman, ekspor CSV, paginasi, loading/empty/error.
- [x] **2.6.2** Daftar desktop tabel dengan kolom aksi sticky pada ≥760px; mobile kartu order, SLA, filter sheet, muat lagi, Escape/fokus, dan tanpa horizontal overflow pada 360px.
- [x] **2.6.3** Detail order dari API: item/ringkasan, status satu langkah, pembayaran, pelanggan/alamat, tracking, audit; layout desktop dan accordion mobile.
- [~] **2.6.4** Aksi pembayaran QRIS manual dan COD saat diterima terhubung; Transfer Bank menyimpan kegagalan cek ulang dan membuka fallback manual, tetapi integrasi API bank belum tersedia.
- [x] **2.6.5** Refund dan pembatalan wajib alasan, stok kembali, audit; tambah update tracking dengan aktor/waktu dan indikator bila belum ada 2 update.
- [x] **2.6.6** Feature/Vitest terarah lulus; layout diuji pada 390px tanpa horizontal overflow, dialog/filter dapat ditutup dengan Escape.

**Exit criteria 2:** super-admin bisa login, kelola produk/kategori/varian/SKU, kelola dashboard, dan semua fitur di atas bekerja desktop + mobile.

---

# 3. SISI USER (user-app)

> Persona: (a) anak 6–12 & orang tua, (b) kolektor. Mobile-first (70–80%). Rujukan UI: folder UI user/ (desktop + mobile).
> Jalankan setelah bagian 2.

## 3.1 Fondasi UI *(T-FU-01, S-FU-01)*
- [ ] **3.1.1** Skeleton Vite + React + TS, Tailwind + desain-token.json (token light/dark).
- [ ] **3.1.2** Layout navbar/footer; router; guard auth (checkout butuh login, FR-005).
- [ ] **3.1.3** src/api/ axios instance + interceptor token (1 tempat, rules §2.3).
- [ ] **3.1.4** State: Zustand (useAuthStore, useCartStore) + TanStack Query (server-state).
- [ ] **3.1.5** Komponen ui/ (Button, Input, Card, Badge, Modal, Toast) memakai design tokens.

## 3.2 Beranda & Katalog *(T-FU-03, S-FU-03)*
- [ ] **3.2.1** Beranda: hero/promo, kategori, produk unggulan, CTA ke katalog. *(UI: primus_store_beranda desktop/mobile)*
- [ ] **3.2.2** Katalog/listing produk + filter (kategori, level, bahan, harga, stok) + pencarian + paginasi URL-sync. *(UI: primus_store_katalog_speedcube)*
- [ ] **3.2.3** Detail produk: gambar, harga (monospace, Rp bulat), varian/tag, stok real-time, tambah ke keranjang. *(UI: primus_store_detail_produk)*
- [ ] **3.2.4** State empty/loading/error; mobile 1 kolom < md, tap target =44 px.

## 3.3 Auth & Profil *(T-FU-02, S-FU-02, T-FU-10)*
- [ ] **3.3.1** Masuk (login) + pesan lock (5x?15mnt). *(UI: primus_store_masuk / mobile masuk_daftar)*
- [ ] **3.3.2** Daftar (register) validasi password =8 + 1 huruf+angka. *(UI: primus_store_daftar / mobile masuk_daftar)*
- [ ] **3.3.3** Simpan token, redirect intent setelah login (mis. balik ke checkout).
- [ ] **3.3.4** Profil & alamat: edit profil, CRUD alamat, set default; alamat ter-order nonaktif (FR-035). *(UI: primus_store_profil_alamat / mobile profil)*

## 3.4 Keranjang & Checkout *(T-FU-04, S-FU-04)* — **Jalur kritis UI**
- [ ] **3.4.1** Keranjang: list item, ubah qty, hapus, subtotal, validasi stok qty = stock. *(UI: primus_store_keranjang_belanja / mobile keranjang)*
- [ ] **3.4.2** Checkout: alamat, ringkasan item, ongkir, voucher, pilih metode bayar (QRIS/Transfer/COD) + konfirmasi. *(UI: primus_store_checkout)*
- [ ] **3.4.3** Submit POST /checkout ? order + payment pending; handle 409 STOCK_INSUFFICIENT (balik ke keranjang).

## 3.5 Pesanan & Pembayaran *(T-FU-05/06, S-FU-05)*
- [ ] **3.5.1** Riwayat/pesanan saya (filter status). *(UI: primus_store_riwayat_order / mobile pesanan_saya)*
- [ ] **3.5.2** Detail order: item, total, status, alamat, timeline, aksi batal (sebelum processing). *(UI: primus_store_detail_order)*
- [ ] **3.5.3** Halaman pembayaran QRIS (QR + status menunggu). *(UI: primus_store_pembayaran_qris desktop/mobile)*
- [ ] **3.5.4** Halaman pembayaran Transfer / COD (mobile). *(UI: primus_store_pembayaran_transfer_mobile, primus_store_pembayaran_cod_mobile)*

**Exit criteria 3:** pembeli bisa lihat beranda/katalog/detail ? login/daftar ? keranjang ? checkout ? bayar (QRIS/Transfer/COD) ? lihat riwayat/detail order, semua mobile-first.

---

# 4. PEMBAYARAN & TRACKING (satu alur, dua sisi)

> Backend satu sumber, UI user + admin sama-sama nampil. Jalur kritis KPI O3/O6.

- [ ] **4.1** Backend: QRIS statis (mark lunas) + transfer (webhook RCON + retry + fallback) + COD (lunas saat delivered) + refund. *(S-BE-12/13/14/15)*
- [ ] **4.2** Backend: pengiriman & tracking Primus Send (zona, kurir, status, log ≥2). *(S-BE-16)*
- [ ] **4.3** User: halaman pembayaran (QRIS + status menunggu) + tracking timeline. *(T-FU-06/07)*
- [ ] **4.4** Admin: verifikasi pembayaran + manajemen pengiriman. *(T-FA-04/05)*
- [ ] **4.5** QA: webhook idempotent, retry, fallback, COD saat delivered, tracking ≥2 update. *(S-QA-03)*

**Exit criteria 4:** order jadi "selesai": dibayar (3 metode), dikirim (tracking ≥2 update), diterima. KPI O3/O6 terukur.

---

# 5. QA & RELEASE MVP

- [ ] **5.1** Test harness: PHPUnit/Pest (BE), Vitest (FU/FA), test plan per modul. *(S-QA-01)*
- [ ] **5.2** Test core belanja: stok-lock race, checkout valid/gagal, voucher, cancel-restok. *(S-QA-02)*
- [ ] **5.3** Test ulasan/CS/dashboard (gated delivered, SLA, angka akurat). *(S-QA-04)*
- [ ] **5.4** Ujian E2E: alur penuh buyer (bagian 2) + admin (bagian 3) + pembayaran/tracking (bagian 4).
- [ ] **5.5** Verifikasi KPI: O1 (≥80% tanpa CS), O2 (over-sell ≤1%), O3 (QRIS<5mnt), O4 (40% klik), O5 (≤15mnt), O6 (≥2 update), O7 (p95≤300ms, uptime≥99%).
- [ ] **5.6** Accessibility: kontras WCAG AA, keyboard, tap target 44px, state empty/loading/error.
- [ ] **5.7** **M2: MVP release** (staging → production, `desain.md` §7).

---

# 6. FASE 2 — RUST SERVICE (opsional, tanpa ubah kontrak)

- [ ] **6.1** Skeleton Rust + kontrak serde (mirror `kontrak-rust.json`), `#![deny(unsafe_code)]`. *(S-RS-01)*
- [ ] **6.2** SearchSvc in-memory (index, ranking, filter; p95 ≤ 300 ms, O4/O7). *(S-RS-02)*
- [ ] **6.3** `SearchService` route ke Rust + fallback MySQL (`USE_RUST_SEARCH=true`). *(S-BE-23)*
- [ ] **6.4** Contract test Rust↔Laravel + CI gate. *(S-RS-05, R3)*
- [ ] **6.5** OrderPipeline berat + payment webhook receiver (retry, idempotent). *(S-RS-03/04)*
- [ ] **6.6** Deploy Rust (binary, process terpisah, memori ≤256 MB) + benchmark. *(S-RS-06)*
- [ ] **6.7** Regression MVP + fase 2. *(S-QA-05/06)*
- [ ] **6.8** Multi-role (CS/Finance), notifikasi WA, import data customer (R6), CDN. *(S-BE-24/25/26/27)*

**Exit criteria 6:** pencarian via Rust (O7 tercapai), 0 regression, KPI O1–O7 stabil. Milestone M3/M4.

---

## Peta Checklist Ringkas

| Bagian | Sisi | Sprint | Exit |
|--------|------|--------|------|
| 0. Environment | Bersama | Sprint 0 | CI hijau, DB terkunci |
| 1. Backend skeleton | Bersama | Sprint 0–1 | API `/api/v1` modul P0 siap |
| 2. Admin | `admin-app` | Sprint 1–2 | Admin flow penuh |
| 3. User | `user-app` | Sprint 1–2 | Buyer flow penuh |
| 4. Pembayaran+Tracking | Keduanya | Sprint 2 | Order selesai |
| 5. QA+Release | Bersama | Sprint 2 | M2: MVP release |
| 6. Rust | Bersama | Sprint 3–4 | M3/M4: fase 2 |

## Catatan
- Bagian 0 & 1 **sekuensial** (fondasi). Bagian 2 (Admin) dikerjakan **dulu**, lalu bagian 3 (User); keduanya **bisa paralel** (developer berbeda) setelah 1 selesai.
- Bagian 4 & 5 bergantung pada backend Sprint 2 (`S-BE-12…21`).
- Fase 2 (bagian 6) tak memblokir MVP; kontrak tetap (`desain.md` ADR-01/08).
- Referen: `task.md` (story), `tech_task.md` (perintah Laragon), `desain.md` (API+ADR), `database.sql` (DDL), `theme.md` (visual).