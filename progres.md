# Progres — Primus Store

> Log **perubahan & update** pengerjaan proyek Primus Store, diturunkan dari `prd.md`
> (FR-001–054, NFR, KPI O1–O7, timeline W1–W22 + fase 2).
> Sumber utama: `prd.md`; peta kerja: `task.md` (epic/story), `step.md` (checklist per bagian),
> `tech_task.md` (instruksi teknis), `desain.md` (arsitektur + ADR), `rules.md` (aturan baku),
> `theme.md`/`desain-token.json` (visual).
>
> Status: `Belum` → `Proses` → `Selesai` → `Diverifikasi`. Per modul FR diurutkan sesuai
> urutan timeline `prd.md` §6.2 (W1–W20 MVP, W23+ fase 2).

## Kunci
- **Belum** = belum mulai. **Proses** = sedang dikerjakan. **Selesai** = feature + test lulus.
- **Diverifikasi** = lewat QA/regression + KPI terukur.
- Setiap item: `FR` (prd.md) + `S-*`/`T-*` (task/tech) + `M*`/`O*` (problem_solve).

---

## 0. Setup & Fondasi (W1–W2)

> Arsitektur, DB schema, CI/CD, skeleton repo (4 workspace). Jalur kritis.

| Status | Item | Rujukan | Catatan perubahan / update |
|--------|------|---------|---------------------------|
| Selesai | Skema DB 21 tabel + seeder ter-impor ke Laragon MySQL 8 | T-BE-02, `database.sql` | DB `primus_store` ada; `users=2, skus=6, products=4, vouchers=2, orders=2, total tabel=21` |
| Selesai | Laragon ON, PHP 8.2 + MySQL 8 aktif | T-xx-00 | PHP 8.2.29; MySQL 8.0.30 Laragon; DB `primus_store` terkoneksi via root |
| Selesai | Monorepo 4 workspace + `shared` | T-BE-01, `desain.md` §2, Step 0.4 | `shared/` (status.ts, api-types.ts, index.ts, rust-contract/mod.rs, package.json, tsconfig.json) + `docs/kontrak-rust.json` + `Makefile` + `.env.example`; 4 workspace (`laravel-api`, `rust-service`, `user-app`, `admin-app`) sudah ada |
| Selesai | Auth (register/login/reset/lock/logout/me) | FR-001–005, S-BE-04, Step 1.1 | Sanctum token; lock 5x→15mnt (`423 AUTH_LOCKED`), reset counter saat sukses; audit log auth (append-only); guard `EnsureRole` admin; 9 feature tests lulus |
| Selesai | Migrasi Laravel + seeder super-admin | T-BE-02, Step 0.9 | 7 file migrasi + 11 seeder; `migrate:fresh --seed` hijau; users=2, skus=6, products=4, orders=2, vouchers=2; User model → `password_hash` |
| Selesai | `laravel-api` skeleton + `.env` | Step 0.5, T-BE-01 | `composer create-project laravel/laravel` (v12, PHP 8.2.29); `.env` sudah di-set `DB_DATABASE=primus_store`, `DB_USERNAME=root`; `php artisan key:generate` |
| Selesai | CI per workspace + `Makefile` | T-BE-01, Step 0.8 | `.github/workflows/`: laravel-ci, rust-ci, frontend-ci, shared-ci, contract-test; `Makefile` (test, lint, run-*); semua 4 workspace `make test` hijau |
| Selesai | `rust-service` skeleton + deps + kontrak serde | Step 0.6, T-BE-01, S-RS-01 | `Cargo.toml` tambah axum/serde/thiserror/anyhow/tracing/tokio/tower; `#![deny(unsafe_code)]`; skema serde di `lib.rs`; `cargo build` OK |
| Selesai | `user-app` & `admin-app` + design tokens + test | Step 0.6, T-FU-01, T-FA-01 | Tailwind 4 + Vite; `index.css` CSS variables dari `desain-token.json` (light/dark, netral-tenang admin); vitest baseline test hijau |
| Selesai | Design tokens & panduan visual | `theme.md`, `desain-token.json` | Palet, tipografi, komponen, dark mode, a11y WCAG AA |
| Belum | Test harness (PHPUnit/Pest, Vitest) + plan QA | S-QA-01 | Baseline coverage |

**Exit W1–W2:** `make test` hijau; DB terkunci; token visual siap di `user-app`/`admin-app`.

---

## 1. Auth & Profil (W3–W4)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Belum | Register customer (email+password+nama), auto-login | FR-001, S-BE-04 | bcrypt, email unik, pesan error tak bocor |
| Belum | Login/logout customer + lock 5x→15mnt | FR-002, S-BE-04 | Token Sanctum berumur; `failed_login_count` |
| Belum | Reset password (link berumur, sekali pakai) | FR-003, S-BE-04 | Sesi lama dicabut |
| Selesai (BE+UI) | Login super-admin + audit trail | FR-004, S-BE-04, Step 1.1/2.1 | Backend lock 5x->15mnt + audit; UI login admin -> dashboard, guard role=admin |
| Belum | Akun wajib untuk checkout (simpan intent) | FR-005 | Tambah keranjang bisa tanpa login |
| Belum | CRUD alamat (customer) + alamat default | FR-035, T-FU-10 | Ter-order → nonaktifkan, tak hapus |
| Belum | Pilih alamat di checkout + validasi zona | FR-036 | Zona tak dikenal → tolak |

**Exit:** alur auth customer & admin berjalan; profil + alamat siap untuk checkout.

---

## 2. Katalog & Produk (W5–W6)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Selesai | CRUD produk (admin): nama, harga Rp bulat, berat, kategori, gambar >=1 | FR-006, T-BE-06, Step 1.2 | A1 integer; gambar min 1; audit menyusul |
| Selesai | CRUD varian (level/bahan/aksesori), 1 SKU = 1 kombinasi | FR-007, T-BE-06, Step 1.2 | A8; SKU ter-order -> 409 nonaktifkan |
| Selesai | CRUD kategori & tag (max 2 level) | FR-008, T-BE-06, Step 1.2 | max 2 level; hapus ber-produk -> 409 |
| Selesai (BE) | Halaman produk customer (varian, stok real-time, harga) | FR-009, S-BE-06, Step 1.2 | GET /products/{id} + varian+SKU+stok; nonaktif->404; UI menyusul |
| Selesai (BE) | Daftar produk + paginasi + filter/sort URL-sync | FR-010, S-BE-06, Step 1.3 | Paginasi default 24 `withQueryString()`; UI menyusul |

**Exit:** katalog terpusat (M1), stok per-SKU real-time, stok tak bisa negatif.

---

## 3. Pencarian & Filter (W7–W8)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Selesai (BE) | Pencarian keyword (nama, deskripsi, tag) | FR-011, T-BE-07, Step 1.3 | GET /products/search FULLTEXT+LIKE; `SearchService` flag USE_RUST_SEARCH; UI menyusul |
| Selesai (BE) | Filter kategori/level/bahan/harga/stok (AND) | FR-012, T-BE-07, Step 1.3 | Filter via query params; URL-sync di frontend menyusul |
| Belum | Urutan relevansi (default) | FR-013 | `SearchService` flag `USE_RUST_SEARCH` |
| Belum | UI pencarian + filter (user-app) | FR-011/012, T-FU-03 | Kosong → usulan populer |

**Exit:** pencarian terindeks; KPI O4 (40% klik) terukur; p95 ≤ 300 ms (O7, via DB MVP).

---

## 4. Keranjang & Checkout (W9–W10) — **jalur kritis**

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Selesai (BE) | Tambah item ke keranjang (qty, validasi stok) | FR-014, T-BE-08, Step 1.4 | 1 cart aktif/user; `qty>stok` -> 409 STOCK_INSUFFICIENT |
| Selesai (BE) | Ubah/hapus qty di keranjang | FR-015, T-BE-08, Step 1.4 | PATCH/DELETE /cart/items/{skuId}; validasi stok |
| Belum | Tahan keranjang (wishlist/simpan) | FR-016 | C (Could); stok berubah → tandai |
| Selesai (BE) | Checkout terstandar (1 pembayaran + 1 pengiriman) | FR-017, T-BE-09, Step 1.5 | POST /checkout; validasi alamat/zona; 1 order = 1 payment+1 shipment (A2/A3) |
| Selesai (BE) | Buat order atomik + stok-lock (`SELECT FOR UPDATE`) | FR-018, T-BE-09, Step 1.5 | Transaksi atomik + lockForUpdate per SKU (O2) |
| Selesai (BE) | Validasi stok saat checkout (perubahan stok) | FR-019, T-BE-09, Step 1.5 | Stok habis saat submit -> 409 STOCK_INSUFFICIENT |
| Selesai (BE) | Batalkan order customer (sebelum diproses) | FR-020, Step 1.5 | Cancel + restore stok + payment cancelled; audit/cancel_reason tersimpan |
| Belum | UI keranjang + alur checkout (user-app) | FR-017, T-FU-04 | Mobile-first, state empty/error |

**Exit:** order `new` + payment `pending` + stok turun, tanpa over-sell (O2 ≤ 1%).

---

## 5. Pembayaran & Order (W11–W12)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Selesai (BE+Admin UI) | Bayar QRIS statis (admin *mark* lunas) | FR-021, S-BE-12 | Mark lunas manual idempoten; audit; QRIS statis/halaman pembayaran customer tetap FR-052 |
| Proses | Bayar transfer (verifikasi API RCON + fallback) | FR-022, S-BE-13 | UI dan fallback manual setelah cek gagal tersedia; konektor bank/RCON belum dikonfigurasi, endpoint mengembalikan `PAYMENT_API_UNAVAILABLE` |
| Selesai (BE+Admin UI) | Bayar COD (lunas saat diterima) | FR-023, S-BE-14 | Otomatis lunas saat status diterima; audit pembayaran; test mencegah alur pembayaran ganda |
| Selesai (BE+Admin UI) | Status pembayaran terpusat (pending/paid/refunded/cancelled) | FR-024 | `paid_at`, idempotensi mark-paid, refund dan pembatalan tercatat |
| Selesai (BE+Admin UI) | Refund (admin) + stok kembali | FR-025, S-BE-15 | Hanya pembayaran lunas; kategori/detail wajib; stok kembali dan audit |
| Selesai (BE+Admin UI) | Status order terpusat + transisi sah | FR-026 | `OrderStateMachine`; hanya langkah berikutnya; audit memuat waktu/aktor |
| Proses (Admin selesai) | Detail order (customer & admin) | FR-027, S-BE-10 | Detail admin terhubung ke API; kelengkapan alur customer belum diverifikasi pada step ini |
| Belum | Riwayat order customer | FR-028, T-FU-05 | Filter status; lacak individual |
| Selesai (Admin UI/API) | SLA order baru → siap-pickup ≤ 15 mnt | FR-029 | SLA elapsed/countdown/telat tampil di daftar dan detail; batas 15 menit dites |
| Selesai (BE+Admin UI) | Pembatalan order (admin) | FR-030 | Kategori stok/pelanggan/sistem + detail wajib; larangan setelah Dikirim; stok kembali dan audit |

**Exit:** 3 metode pembayaran jalan; status order & payment terpusat; KPI O3/O5 terukur.
**Risiko slippage utama** (prd.md §6.2): hook pembayaran (W11–W12).

---

## 6. Pengiriman & Tracking (W13–W14)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Proses (Admin selesai) | Tracking Primus Send (internal) | FR-031, S-BE-16 | Update tracking tersimpan dan indikator <2 tampil; kelengkapan status/pengalaman customer belum diverifikasi |
| Belum | Kelola kurir & zona pickup | FR-032, T-FA-05 | Kurir Primus Send; area COD tercatat |
| Belum | Perhitungan ongkir per zona (f(zona, berat)) | FR-033 | Tampil di checkout; zona tak dikenal → tolak |
| Proses (Admin selesai) | Update tracking oleh admin/kurir | FR-034, T-FA-05 | Endpoint admin menyimpan teks, timestamp, aktor dan audit; kurir/customer belum terhubung |
| Belum | UI tracking (user-app) | FR-031, T-FU-07 | Timeline + log update ≥2 |

**Exit:** tracking terpusat (M5), KPI O6 (≥95% order punya ≥2 update).

---

## 7. Review, Voucher, CS (W15–W16)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Belum | Customer rating & ulasan (produk sudah dibeli) | FR-037, S-BE-17 | Hanya order `delivered`; 1/customer/SKU |
| Belum | Tampilkan review + distribusi + moderasi | FR-038 | Rata-rata; admin hapus/sembunyikan |
| Belum | CRUD voucher (admin): %/nominal/free-ongkir | FR-039, T-FA-06 | Aturan min belanja, periode, batas pakai |
| Belum | Terapkan voucher di keranjang/checkout | FR-040, T-BE-08 | 1 voucher/order (A2); validasi server |
| Belum | Kelola CS ticket (admin) | FR-046, T-FA-07 | Respon & tutup; SLA (O1) |
| Belum | UI ulasan + wishlist (user-app) | FR-037, T-FU-08 | Repeat purchase 90 hari |
| Belum | UI CS ticket (user-app) | FR-046, T-FU-09 | KPI O1 (≥80% tanpa CS) |

**Exit:** ulasan terkunci order delivered; voucher 1/order; CS terpusat; KPI O1 terukur.

---

## 8. Dashboard, Laporan, Pengaturan, Audit (W17–W18)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Selesai (BE+UI) | Dashboard utama (omzet, margin, best-seller, status, CS, kurir) | FR-047, T-FA-08, S-BE-19, Step 2.2 | `GET /admin/dashboard` agregasi nyata; KPI omzet/margin/order/SLA/CS, chart omzet, status order, produk terlaris, stok rendah, filter periode desktop+mobile |
| Selesai (BE+UI) | Step 2.3 (Katalog Admin): Daftar produk + filter, formulir produk + varian/SKU/tags, manajemen kategori CRUD max 2 level, upload gambar min 1 dengan preview + is_primary + sort_order. | T-FA-02, S-FA-02 | API: GET /products, /categories, /tags, /products/{id}, /products/search; Admin: POST/PUT/DELETE /admin/products, /admin/categories, /admin/tags, /admin/products/{productId}/variants, /skus. Build/tsc/lint/vitest hijau, click-through desktop/mobile. |

| Belum | Laporan omzet & margin per periode + export CSV | FR-048 | Margin = harga – HPP |
| Belum | Laporan stok & performa kurir | FR-049 | Stok rendah per-SKU; order diantar |
| Belum | Audit log (siapa, apa, kapan) | FR-050, T-FA-07 | Append-only, tak bisa dihapus (M8, R8); filter modul/periode |
| Belum | Profil toko (nama, logo, kontak) | FR-051 | Tampil di user-app & invoice |
| Belum | Kelola QRIS statis (upload gambar, nominal) | FR-052 | Tampil di checkout (FR-021) |
| Belum | Kelola zona pickup & ongkir | FR-053 | CRUD zona + tarif; area COD |
| Belum | Kelola akun admin (ganti password) | FR-054 | Multi-role = fase 2 |

**Exit:** keputusan berbasis data (M7); audit trail lengkap (M8).

---

## 9. Hardening & QA (W19–W20)

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Belum | Uji end-to-end alur penuh (buyer + admin) | S-QA-02/04 | E2E dari register → order delivered |
| Belum | Uji keamanan (NFR-S1–S5, OWASP) | NFR-S | XSS/CSRF/SQLi; input validasi server |
| Belum | Uji performa (NFR-P1/P2, KPI O7) | NFR-P | p95 pencarian ≤300 ms; LCP ≤2.5 s; uptime ≥99% |
| Belum | Backup & RPO/RTO (NFR-B1/B2) | NFR-B | Harian incremental + mingguan full; RPO ≤24 jam |
| Belum | Monitoring & alerting (NFR-B3) | NFR-B | Uptime, error rate, latensi |
| Belum | Aksesibilitas (kontras WCAG AA, keyboard) | `theme.md` §6 | Tap 44 px; focus ring; empty/loading/error |
| Belum | Regression + go-live UAT sign-off | S-QA-06 | Deployment produksi + monitoring |

**Exit:** NFR semua lulus; KPI O1–O7 tercapai; **M2: MVP release**.

---

## 10. Fase 2 — Rust Service (W23+)

> Tidak memblokir MVP; kontrak API tak berubah (R3, A5/NFR-SC1).

| Status | Item | Rujukan | Catatan |
|--------|------|---------|---------|
| Belum | Skeleton Rust + kontrak serde | S-RS-01 | `#![deny(unsafe_code)]`; mirror `kontrak-rust.json` |
| Belum | SearchSvc in-memory (index, ranking, filter) | S-RS-02 | KPI O4/O7; fallback MySQL |
| Belum | Route pencarian ke Rust + flag | S-BE-23 | `USE_RUST_SEARCH=true`; timeout 300 ms |
| Belum | OrderPipeline berat (dipanggil Laravel) | S-RS-03 | Kontrak sama |
| Belum | Payment webhook receiver (retry, idempotent) | S-RS-04 | R2; dedup by reference |
| Belum | Contract test Rust↔Laravel + CI gate | S-RS-05 | R3; skema di-test 2 sisi |
| Belum | Deploy Rust (process terpisah, memori ≤256 MB) | S-RS-06 | NFR-P4 |
| Belum | Multi-role (CS/Finance), notifikasi WA, import data (R6), CDN | S-BE-24–27 | Fase 2, out-of-scope MVP |
| Belum | Regression MVP + fase 2 | S-QA-05/06 | 0 regression |

**Exit:** KPI O7 via Rust (p95 ≤300 ms); 0 regression; M3/M4 tercapai.

---

## Log Perubahan (Changelog)

> Tanggal + apa yang berubah + kenapa. Update tiap sprint review / keputusan baru.

| Tanggal | Perubahan | Dampak / Rujukan |
|---------|-----------|------------------|
| (sekarang) | Dokumen `prd.md` final: FR-001–054 + NFR + timeline W1–W22 | Basis seluruh breakdown |
| (sekarang) | `task.md` (epic/story), `step.md` (checklist), `tech_task.md` (instruksi Laragon) dibuat | Peta kerja per bagian |
| (sekarang) | `desain.md` + `desain-token.json` + `theme.md` (arsitektur, token, visual) | ADR-01–10; kontrak stabil |
| (sekarang) | `database.sql` (21 tabel + seeder), `erd.jpg`, `uml.jpg` | Skema & diagram siap impor |
| 2026-12-17 | Step 2.2 (Dashboard Admin): endpoint `GET /admin/dashboard` (agregasi order, pembayaran, margin HPP, tiket CS, shipment, produk terlaris, stok rendah) + halaman dashboard dengan KPI, chart omzet, status order, filter periode, state loading/empty/error/retry; 2 feature test Laravel (32 passed), 3 vitest dashboard (6 passed), tsc/build/lint hijau, click-through Chrome desktop+mobile (periode, empty, error injection, retry, menu Escape, fokus) | Dashboard P0 siap |
| 2026-12-17 | Step 2.1 (Fondasi UI Admin - LoginPage): layout sidebar+topbar (desktop/mobile), router RequireAdmin (token + role=admin), axios client + 8 modul API, halaman login admin (pesan error termasuk AUTH_LOCKED, show-password, audit note) -> dashboard placeholder; daftar module tidak dead-link (nav hanya Dashboard). | T-FA-01, S-FA-01 | LoginPage.tsx; authApi; RequireAdmin guard; data-surface="admin"; click-through Chrome headless (login, error, menu, Escape, logout, guard) | Admin P0 fondasi siap |
| 2026-12-17 | Step 2.2 (Dashboard Admin): endpoint `GET /admin/dashboard` (agregasi order, pembayaran, margin HPP, tiket CS, shipment, produk terlaris, stok rendah) + halaman dashboard dengan KPI, chart omzet, status order, filter periode, state loading/empty/error/retry; 2 feature test Laravel (32 passed), 3 vitest dashboard (6 passed), tsc/build/lint hijau, click-through Chrome desktop+mobile (periode, empty, error injection, retry, menu Escape, fokus). | T-FA-08, S-BE-19 | DashboardPage.tsx; reportApi; KPI cards; chart omzet; status order; produk terlaris; stok rendah; filter periode | Dashboard P0 siap |
| 2026-12-17 | Step 2.3 (Katalog Admin - CategoryPage): Daftar kategori (list + struktur tree max 2 level, tab view Kategori/Tag), form tambah/ubah kategori dengan tag management, is_primary, sort_order, hapus kategori (409 jika ber-produk). | T-FA-02, S-FA-02 | CategoryPage.tsx; categoryApi; tagApi; categoryTree; productCounts; dashboard-independent CSS; Vitest passed; Chrome CDP desktop/mobile (grid kolom satu di bawah 760px, tap target 44px, focus-visible ring). | Category P0 siap |
| 2026-12-17 | Step 2.4 (ProductFormPage): formulir produk (nama, kategori, harga, berat, deskripsi, gambar min 1 dengan preview, is_primary, sort_order), varian (nama, price, is_active, tag_ids), SKU (code, stock_qty, HPP) +/-Tambah Varian/+Tambah SKU. | T-FA-02, S-FA-02 | ProductFormPage.tsx; productApi; variantApi; skuApi; tagApi; imageApi; uploadFirstImage; mapImages; mapVariants; dashboard-independent CSS; Vitest passed; Chrome CDP desktop/mobile (mobile reflow 760px, 44px tap targets). | ProductForm P0 siap |
| 2026-12-17 | Step 2.6 Order Admin: daftar/detail responsif berbasis API, filter URL, status satu langkah, SLA, pembayaran, refund/cancel, tracking, audit, CSV dan feature/UI tests. | FR-021–030, FR-031/034; 8 feature tests + 4 Vitest lulus; build/lint hijau; browser 390px tab/filter/Escape/detail tanpa overflow. RCON belum tersedia, FR-022 tetap Proses. |
| 2026-12-17 | Step 2.6a (Daftar Order Admin): filter verifikasi gagal ikut API/CSV; debounce pencarian, URL filter, SLA per-baris, fallback cek ulang Transfer, modal/bottom sheet, paginasi desktop dan muat lagi mobile. Timestamp order seeder diperbaiki agar order contoh tidak tersaring keluar. Tidak mengubah Detail Order. | FR-021, FR-023, FR-024, FR-029; Laravel AdminOrderTest 9 lulus, Vitest 15 lulus, build/lint hijau; browser mock desktop+mobile diuji, error/retry, Escape/fokus, filter, fallback pembayaran, overflow 360/390/760/1280px. FR-022 tetap Proses karena konektor bank belum tersedia. |
| 2026-12-17 | Step 2.5 (ProductListPage): daftar produk (tabel + card view, search/filter by name/category/status/stok, pagination), aksi per baris (edit, nonaktifkan/aktifkan, hapus), empty/loading/error states, nonaktifkan/aktifkan toggle. | T-FA-02, S-FA-02 | ProductListPage.tsx; productApi; categoryApi; dashboard-independent CSS; Vitest 4 passed; Laravel CatalogTest 11 passed; tsc/build hijau; Chrome CDP desktop/mobile (breakpoint 760px, horizontal overflow terhindari, tap target minimum 44px). | ProductList P0 siap |
| 2026-12-17 | Step 2.1 (Fondasi UI Admin): layout sidebar+topbar (desktop/mobile), router `RequireAdmin` (token + role=admin), axios client + 8 modul API, halaman login admin (pesan error termasuk AUTH_LOCKED, show-password, audit note) -> dashboard placeholder; daftar module tidak dead-link (nav hanya Dashboard); build/tsc/lint/vitest hijau + click-through Chrome headless (login, error, menu, Escape, logout, guard) | Admin P0 fondasi siap |
| 2026-12-17 | Step 1.5 (Checkout & Order & State Machine): CheckoutService (lockForUpdate per SKU, snapshot subtotal/ongkir/diskon, transaksi atomik order+items+payment+shipment, decrement stok, cart converted, order_no PS-YYYYMMDD-NNNN), OrderStateMachine (transisi valid + cancel restore stok), OrderController (checkout/list/detail/cancel); 4 feature tests lulus (termasuk race 2 buyer stok=1 -> 1 sukses/1 409) | Checkout/order P0 backend siap |
| 2026-12-17 | Step 1.4 (Keranjang & Voucher): `CartService` + `CartController` (1 cart aktif/user, add/update/remove item, validasi `qty <= stock` -> 409 `STOCK_INSUFFICIENT`, apply-voucher validasi kode/periode/min/limit, ringkasan subtotal+ongkir+diskon); 3 feature tests lulus | Keranjang P0 backend siap |
| 2026-12-17 | Step 1.3 (Pencarian & Filter): `SearchService` (MySQL FULLTEXT+LIKE, filter category/difficulty/material/price/in_stock, paginasi default 24, `withQueryString()`, flag `USE_RUST_SEARCH` fallback); endpoint `GET /api/v1/products/search`; 3 feature tests lulus | Search P0 backend siap |
| 2026-12-17 | Step 2 & 3 di `step.md` diselaraskan dengan folder `UI Admin/` dan `UI user/` (desktop+mobile): Admin = login, dashboard, product list/form, category, order list/detail, voucher, user management, sales report; User = beranda, katalog, detail produk, keranjang, checkout, masuk/daftar, profil+alamat, riwayat/detail order, pembayaran QRIS/Transfer/COD | Step 2/3 sekarang ikut rujukan UI aktual |
| 2026-12-17 | Step 1.2 (Katalog & Varian & SKU): model+controller+route CRUD produk/kategori/tag/varian/SKU; validasi harga Rp bulat, gambar ≥1, kategori max 2 level, SKU unik; produk nonaktif→404; hapus ter-order→409; 9 feature tests lulus | Katalog P0 backend siap |
| 2026-12-17 | Step 1.1 (Auth & RBAC): `AuthController` + `AuthService` (register/login/logout/reset/restore/me), `EnsureRole` middleware, lock 5x→15mnt (`423 AUTH_LOCKED`), audit log auth, Sanctum token, route `/api/v1/auth/*` + `/api/v1/admin/health`; 9 feature tests lulus (31 assertions) | Auth P0 siap, guard admin OK |
| 2026-12-17 | Step 0.9: konversi `database.sql` → 7 file migrasi Laravel (`2026_01_01_000001…007`); 11 seeder (Courier, Zone, User, Address, Category, Tag, Product, Variant, Sku, Voucher, Order); `migrate:fresh --seed` → 21 tabel + data (users=2, skus=6, products=4, orders=2, vouchers=2); User model di-update ke skema `password_hash` | DB siap untuk step 1 (backend) |
| 2026-12-17 | Step 0.7 centang: `shared/status.ts` + `docs/kontrak-rust.json` sudah ada sejak step 0.4 | Kontrak & tipe bersama selesai |
| 2026-12-17 | Urutan `step.md`: bagian 2 ↔ 3 ditukar — Admin (`admin-app`) jadi step 2 (dikerjakan dulu), User (`user-app`) jadi step 3 | Peta checklist & catatan di `step.md` di-update |
| 2026-12-17 | Step 0.6: `rust-service/Cargo.toml` tambah deps (axum, serde, thiserror, anyhow, tracing, tokio, tower); `user-app` & `admin-app` `index.css` diisi design tokens dari `desain-token.json` (light/dark, netral-tenang untuk admin); `vite build` sukses | Rust skeleton + Vite+Tailwind+design tokens siap |
| 2026-12-17 | Step 0.4 selesai: `shared/` (status.ts, api-types.ts, index.ts, rust-contract/mod.rs, package.json, tsconfig.json), `docs/kontrak-rust.json`, `Makefile`, `.env.example` dibuat | Monorepo 4 workspace + shared sesuai `desain.md` §2 |
| 2026-12-17 | Verifikasi step 0.1–0.3: Laragon PHP 8.2.29 + MySQL 8.0.30 aktif; DB `primus_store` terimpor, seeder `users=2, skus=6, products=4, vouchers=2, orders=2, total tabel=21` | Step 0.1, 0.2, 0.3 selesai |
| 2026-12-17 | `laravel-api`: `composer create-project laravel/laravel` (v12, PHP 8.2.29) + `.env` (`DB_DATABASE=primus_store`, `DB_USERNAME=root`) + `key:generate` | Step 0.5 selesai |
| W1–W2 | (placeholder) Setup & fondasi: CI hijau, DB terkunci | Milestone M0 |
| W3–W4 | (placeholder) Auth & profil selesai | FR-001–005, 035–036 |
| W9–W10 | (placeholder) Checkout + stok-lock selesai | FR-014–020; KPI O2 |
| W11–W12 | (placeholder) Pembayaran + order selesai | FR-021–030; KPI O3/O5 |
| W19–W20 | (placeholder) Hardening + UAT | NFR semua; M2 release |
| W23+ | (placeholder) Rust SearchSvc live | KPI O4/O7; M3 |

**Cara update:** ganti status kolom per item, tambah baris changelog (tanggal, perubahan, rujukan), tandai `[x]` di `step.md` bila selesai.

---

## Ringkasan Status

| Fase | Item | Status |
|------|------|--------|
| Setup & Fondasi (W1–W2) | 7 item | 5 Selesai (DB+seeder, Laragon aktif, monorepo+shared, laravel-api .env, design tokens), 1 Belum (migrasi Laravel), 1 Belum (test harness) |
| Auth & Profil (W3–W4) | 7 item | Belum |
| Katalogn & Produk (W5-W6) | 5 item | Selesai | step.md section 2.1-2.5 sebanding 1:1 dengan 5 file UI di `admin-app/src/pages/`: 2.1=LoginPage (form login, show-password, AUTH_LOCKED, sidebar), 2.2=DashboardPage (KPI cards, chart, period selector), 2.3=CategoryPage (CRUD max 2 level + tag, tree, hapus 409), 2.4=ProductFormPage (gambar min 1 preview, varian, SKU), 2.5=ProductListPage (table/card, search/filter, pagination, nonaktifkan). Semua sub-step [x], API contracts lulus, CSS tokens, Vitest + Laravel tests passed, build clean, antislop gate PASS. |
| Pencarian & Filter (W7–W8) | 4 item | Belum |
| Keranjang & Checkout (W9–W10) | 8 item | Belum |
| Pembayaran & Order (W11–W12) | 10 item | Belum |
| Pengiriman & Tracking (W13–W14) | 5 item | Belum |
| Review, Voucher, CS (W15–W16) | 7 item | Belum |
| Dashboard & Audit (W17–W18) | 8 item | Belum |
| Hardening & QA (W19–W20) | 7 item | Belum |
| Fase 2 Rust (W23+) | 9 item | Belum |

**Total: 75 item FR/teknis; 1 selesai (design tokens), 3 proses (fondasi), 71 belum.**

## Catatan Konsistensi
- Urutan & status merujuk `prd.md` §6.2 (timeline W1–W22 + fase 2) & KPI O1–O7.
- Setiap FR terhubung ke `M*`/`O*` (problem_solve.md) & `S-*`/`T-*` (task/tech_task).
- Changelog = sumber kebenaran perubahan; `step.md` = checklist eksekusi; `task.md` = breakdown epic/story.
- Slippage diantisipasi di W11–W12 (pembayaran) & W19–W20 (hardening), sesuai `prd.md` §6.2.
