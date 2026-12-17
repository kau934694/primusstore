# Desain Teknis — Primus Store

> Dokumen **desain teknis** (technical design) untuk arsitektur, struktur repo, API, autentikasi, cache/queue/upload/logging, frontend, deployment, dan ADR. Konsisten dengan `prd.md` (FR-001–054, NFR), `rules.md` (§2–§7), `problem_solve.md` (M1–M8, R1–R9, A1–A8), `database_design.md`/`tabel.md` (21 tabel, 5 modul), `user_pengguna.md` (role, user stories).
>
> Keputusan kunci yang diwariskan: **MVP Laravel dulu → Rust fase 2 (tanpa ubah kontrak API, R3/A5)**, QRIS statis, verifikasi transfer via API + fallback manual, wajib akun, 1 super-admin + audit trail, stok per-SKU, Rupiah bulat.

---

## 1. Arsitektur Keseluruhan & Pembagian Peran Laravel vs Rust

### 1.1 Gambaran Sistem

```
                       ┌──────────────────────────────────────────────────────┐
                       │                    LAYER KLIEN                       │
   [Mobile / Browser]  │  user-app (TS/React)      admin-app (TS/React)     │
                       └─────────────────────────────┬───────────────────────┘
                                                     │ HTTPS (REST /api/v1)
                       ┌─────────────────────────────▼───────────────────────┐
                       │            LAYER APLIKASI (Laravel API)            │
                       │  Controller → Service → Eloquent → MySQL           │
                       │  Sanctum Auth · Queue Worker · Audit · Validasi    │
                       └───────────────┬───────────────────────┬────────────┘
                                       │                       │ HTTP lokal (fase 2, A5)
                                       │                       ▼
                                       │        ┌─────────────────────────────┐
                                       │        │   Rust Service (fase 2)     │
                       ┌───────────────┼────────┤   - SearchSvc (M2, O4,O7)  │
                       │               │        │   - OrderPipeline (M3, berat)│
                       │               │        │   - Payment Webhook (M4, R2)│
                       │               │        └─────────────────────────────┘
                       │               │
                       │  ┌────────────▼──────────────────────────────────┐
                       │  │              MySQL 8 (1 DB, InnoDB)          │
                       │  │  21 tabel, 5 modul (tabel.md)               │
                       │  │  FULLTEXT index · stok per-SKU · audit log   │
                       │  └───────────────────────────────────────────────┘
                       │
                       │  ┌────────────────────────────────────────────────┐
                       │  │  Redis (cache + queue + session)             │
                       │  │  Local: file/DB driver · Prod: Redis         │
                       │  └───────────────────────────────────────────────┘
                       │
                       │  ┌────────────────────────────────────────────────┐
                       │  │  Object Storage / Local disk (upload gambar)  │
                       │  └───────────────────────────────────────────────┘
                       │
                       └───────────────────────────────────────────────────
                                    │
                       ┌───────────▼────────────────────────────────────────┐
                       │  Payment Verifier (RCON, pihak ketiga) — HOOK     │
                       │  verifikasi transfer otomatis (A7, R7)            │
                       └────────────────────────────────────────────────────┘
                       │  (Primus Send = kurir internal, data di DB, bukan
                       │   layanan eksternal)
```

### 1.2 Pembagian Peran & Alasan

| Aspek | Laravel (MVP penuh) | Rust (Fase 2, opsional) |
|-------|---------------------|--------------------------|
| **Alasan utama** | Ekosistem matang, tim kecil, cepat ship, validasi/transaksi siap | Performa tinggi, memori deterministik, cocok workload CPU/latensi |
| **Autentikasi** | Sanctum (SPA token), guard `sanctum` | Tidak — mendelegasikan ke Laravel; token di-verify via API internal |
| **Katalog & CRUD** | 100% (produk, varian, SKU, kategori, tag, voucher, zona, kurir) | — (read-only index saja, lihat 2.1) |
| **Checkout & Order** | Pipeline utama + stok-lock (`SELECT ... FOR UPDATE`) | OrderPipeline berat: validasi batch, orkestrasi multi-langkah — dipanggil Laravel, **kontrak sama** |
| **Pencarian** | Endpoint + FULLTEXT MySQL (R4 mitigasi MVP) | SearchSvc: in-memory index, ranking, filter kaya (M2, KPI O4/O7) |
| **Pembayaran** | QRIS statis (mark lunas), transfer (hubungi RCON, fallback admin), COD | Payment webhook: terima callback RCON, retry queue, idempotency |
| **Audit & State** | `audit_logs` append-only, state machine order/payment | — (audit tetap di DB, Rust hanya memicu) |
| **Testing** | PHPUnit/Pest (Service, checkout, stok, pembayaran) | cargo unit + integration, contract-test bersama Laravel (R3) |

**Mengapa Laravel dulu, bukan in-process Rust (A5):**
1. **Kontrak stabil (R3/NFR-SC1)**: semua logika bisnis di Laravel. Rust fase 2 dipanggil **via HTTP lokal** sebagai proses terpisah — frontend & API Laravel tidak berubah saat migrasi.
2. **Isolasi & testability**: proses terpisah → memori dibatasi (NFR-P4 ≤ 256 MB/proses), crash Rust tidak menjatuhkan API, mudah di-deploy & di-scale terpisah.
3. **Port internal**: Rust listening di `127.0.0.1:PORT_RUST` (A5) — tidak expose ke publik; hanya Laravel yang boleh panggil (network segmen internal).
4. **KPI O7**: Rust meng-handle workload pencarian (p95 ≤ 300 ms) & pipeline berat tanpa membebani proses PHP.

### 1.3 Alur Permintaan (Request Flow)

```
Browser user-app
   │  GET /api/v1/products/search?q=...&difficulty=Expert
   ▼
Laravel Controller (thipis, validasi input)
   │
   ├─(MVP)──► Eloquent + MySQL FULLTEXT ──► respons JSON
   │
   └─(Fase 2)► Rust SearchSvc (HTTP lokal, 127.0.0.1:PORT) ──► ranked results
                                                        │
                                          Laravel transform → API resource
                                                        ▼
                                              respons JSON (kontrak sama)
```

Kunci: **alur & bentuk respons identik** antara MVP dan fase 2 — hanya internal service-nya yang berganti. Ini inti R3.

---

## 2. Struktur Folder / Monorepo

Monorepo tunggal (4 workspace + shared), CI per workspace. Alasan: kontrak Rust↔Laravel & skema API butuh sinkronisasi lintas-workspace (R3/NFR-SC1).

```
primus-store/
├── .github/workflows/            # CI: lint+test per workspace (rules §6.2)
│   ├── laravel-ci.yml
│   ├── rust-ci.yml
│   ├── frontend-ci.yml
│   └── contract-test.yml         # contract test Rust↔Laravel (R3)
├── Makefile                      # make setup / migrate / seed / test / run-*
├── docker-compose.yml            # staging/production (lihat §7)
├── .env.example                  # template env (nilai kosong) — .env di gitignore
├── docs/
│   ├── kontrak-rust.json         # skema request/response Rust (1 file, di-test 2 sisi)
│   └── api.md                    # dokumentasi endpoint (diperbarui tiap fitur)
├── laravel-api/                  # [WORKSPACE 1]
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/    # tipis, tanpa logika bisnis (rules §2.1)
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── ProductController.php
│   │   │   │   ├── CartController.php
│   │   │   │   ├── CheckoutController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   ├── PaymentController.php
│   │   │   │   ├── ShipmentController.php
│   │   │   │   ├── VoucherController.php
│   │   │   │   ├── ReviewController.php
│   │   │   │   ├── CsTicketController.php
│   │   │   │   ├── AddressController.php
│   │   │   │   └── Admin/            # panel admin (CRUD, verifikasi, dashboard)
│   │   │   │       ├── ProductAdminController.php
│   │   │   │       ├── OrderAdminController.php
│   │   │   │       ├── PaymentAdminController.php
│   │   │   │       ├── CourierAdminController.php
│   │   │   │       ├── VoucherAdminController.php
│   │   │   │       └── DashboardController.php
│   │   │   ├── Middleware/            # EnsureRole, AuditLog, RateLimitAuth, ...
│   │   │   └── Requests/              # Form Request validasi (PSR-12, rules §2.1)
│   │   ├── Services/                  # LINTAS-BISNIS (stok, checkout, payment, audit)
│   │   │   ├── CheckoutService.php
│   │   │   ├── StockLockService.php     # SELECT FOR UPDATE (O2, R1)
│   │   │   ├── OrderStateMachine.php    # transisi sah (rules §1.6)
│   │   │   ├── PaymentService.php
│   │   │   ├── ShippingService.php
│   │   │   ├── VoucherService.php
│   │   │   ├── AuditService.php         # tulis audit_logs (M8, FR-050)
│   │   │   └── SearchService.php        # route ke Laravel(FULLTEXT) atau Rust
│   │   ├── Jobs/                        # queue (webhook, notifikasi, retry)
│   │   │   ├── VerifyTransferJob.php
│   │   │   ├── NotifyOrderStatusJob.php
│   │   │   └── RetryWebhookJob.php
│   │   ├── Models/                      # Eloquent per tabel (21 model)
│   │   ├── Events/ & Listeners/         # event → audit log, notifikasi
│   │   └── Providers/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/                    # seeder super-admin + data awal
│   │   └── factories/
│   ├── tests/
│   │   ├── Unit/Service/               # StockLock, OrderStateMachine, Voucher
│   │   └── Feature/                    # checkout, pembayaran, tracking (integration)
│   ├── routes/api.php                  # /api/v1 (rules §3.3)
│   ├── routes/web.php
│   └── composer.json
├── rust-service/                     # [WORKSPACE 2] (fase 2, skeleton sejak awal)
│   ├── Cargo.toml
│   ├── contracts/                    # skema serde — disinkronkan dgn docs/kontrak-rust.json
│   ├── src/
│   │   ├── main.rs                   # bin entry (anyhow)
│   │   ├── lib.rs                    # #[deny(unsafe_code)]
│   │   ├── search/                   # SearchSvc: index, ranking, filter
│   │   ├── pipeline/                 # OrderPipeline berat
│   │   ├── webhook/                  # Payment Webhook RCON (retry, idempotent)
│   │   ├── http.rs                   # Axum/Actix server (HTTP lokal, A5)
│   │   └── error.rs                  # thiserror error domain
│   └── tests/contract/               # contract test vs kontrak (R3)
├── user-app/                         # [WORKSPACE 3] — React SPA (lihat §6)
│   ├── src/
│   │   ├── api/                      # service layer API terpusat (rules §2.3)
│   │   ├── components/
│   │   ├── features/
│   │   ├── pages/
│   │   ├── store/                    # state management ringan
│   │   └── app.tsx
│   ├── index.html
│   └── package.json
├── admin-app/                        # [WORKSPACE 4] — React SPA
│   ├── src/
│   │   ├── api/
│   │   ├── components/
│   │   ├── features/
│   │   ├── pages/
│   │   └── app.tsx
│   └── package.json
└── shared/                           # [WORKSPACE 5] kontrak & tipe bersama
    ├── api-types.ts                  # TypeScript types respons API (di-import 2 app + di-generate)
    ├── status.ts                     # enum status order/payment/shipment (satu sumber)
    └── rust-contract/               # skema Rust (mirror docs/kontrak-rust.json)
```

**Aturan workspace (konsisten rules §2–§3):**
- **Laravel** (PSR-12, `declare(strict_types=1)`): controller tipis, logika di `Services/` (MVP). Tidak ada logika bisnis di controller (rules §2.1).
- **Rust**: rustfmt + clippy `-D warnings`, `#![deny(unsafe_code)]`, `Result`+`thiserror` di lib, `anyhow` hanya di `main.rs`, tidak ada `unwrap()` produksi (rules §2.2).
- **user-app / admin-app**: TypeScript `.tsx`/`.ts` wajib, ESLint terpusat, Prettier, tidak `fetch` langsung di komponen — lewat `src/api/` (rules §2.3).
- **shared**: satu sumber tipe & status; `kontrak-rust.json` di-test dua sisi (contract-test, R3).
- **Monorepo bukan multi-repo**: CI per workspace, tapi satu repo menjaga kontrak tetap selaras saat Rust menyusul.

---

## 3. Desain API

Semua endpoint di bawah **`/api/v1`** (rules §4.1). Format respons/error sesuai §4.2–4.3 `rules.md`.
**Auth** kolom: `public` (tanpa auth), `customer` (token customer), `admin` (token super-admin).

> Konvensi response sukses: `{ "data": ... }` atau list `{ "data": [...], "meta": { "pagination": {...} } }`.
> Error: `{ "error": { "code": "SCREAMING_SNAKE", "message": "...", "details": [...] } }` + status HTTP sesuai.

### 3.1 Modul Auth (FR-001–005)

| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| POST | `/auth/register` | public | `{ name, email, password }` (≥8 char, 1 huruf+1 angka, email unik) | `201` `{ user, token }` |
| POST | `/auth/login` | public | `{ email, password }` | `200` `{ user, token }`; gagal generik `422 AUTH_FAILED` |
| POST | `/auth/logout` | customer/admin | — | `204` |
| POST | `/auth/password-reset` | public | `{ email }` | `200` (idempotent, tanpa bocor keabsahan email) |
| POST | `/auth/password-restore` | public | `{ token, password }` (link berumur, sekali pakai) | `200` `token revoked` |
| GET | `/auth/me` | customer/admin | — | `200` `{ user, role }` |

> Lock login: `failed_login_count` ≥ 5 → lock 15 mnt (`423` / `AUTH_LOCKED`, FR-004).

### 3.2 Modul Katalog (FR-006–010)

| Method | Path | Auth | Keterangan |
|--------|------|------|-----------|
| GET | `/categories` | public | daftar kategori (max 2 level) |
| GET | `/categories/{id}` | public | detail + sub |
| POST | `/admin/categories` | admin | create |
| PATCH | `/admin/categories/{id}` | admin | update; hapus ber-produk → tolak (`409`) |
| GET | `/products` | public | list, paginasi (default 24), `?sort=&page=`; filter via query tersinkron URL (FR-010) |
| GET | `/products/search` | public | `?q=&category=&difficulty=&material=&min_price=&max_price=&in_stock=` (FR-011–013) |
| GET | `/products/{id}` | public | detail + varian + SKU + stok real-time per-SKU (O2); nonaktif → `404` |
| POST | `/admin/products` | admin | create (gambar ≥1, harga Rp bulat) |
| PATCH | `/admin/products/{id}` | admin | update |
| POST | `/admin/products/{id}/variants` | admin | create varian (1 SKU = 1 kombinasi, A8) |
| PATCH | `/admin/variants/{id}` | admin | update; hapus ber-SKU ter-order → tolak, nonaktifkan |
| POST | `/admin/products/{id}/images` | admin | upload gambar (MultipartFile), `is_primary`, `sort_order` |

### 3.3 Modul Keranjang (FR-014–016)

| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| GET | `/cart` | customer | — | `200` `{ items:[{sku, qty, price, stock}], total }` |
| POST | `/cart/items` | customer | `{ sku_id, qty }` (qty ≤ stok, `qty>stok` → `409 STOCK_INSUFFICIENT`) | `201` item |
| PATCH | `/cart/items/{sku_id}` | customer | `{ qty }` (qty 0 → hapus) | `200` |
| DELETE | `/cart/items/{sku_id}` | customer | — | `204` |
| POST | `/cart/apply-voucher` | customer | `{ code }` (1 voucher/order, A2; validasi server) | `200` diskon; `422 VOUCHER_INVALID` |
| POST | `/cart/clear` | customer | — | `204` |

### 3.4 Modul Checkout & Order (FR-017–020, FR-026–030)

| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| POST | `/checkout` | customer | `{ address_id, payment_method: qris\|transfer\|cod, voucher_code? }` | `201` order + payment (`pending`). Stok-lock atomik; gagal → `409 STOCK_INSUFFICIENT` + rollback (O2) |
| GET | `/orders` | customer | `?status=&page=` | list riwayat |
| GET | `/orders/{order_no}` | customer/admin | — | detail: item, total, payment, shipping, alamat, riwayat status |
| POST | `/orders/{order_no}/cancel` | customer | `{ reason? }` | hanya sebelum `processing` (`409` bila sudah); stok kembali (FR-020) |
| POST | `/admin/orders/{id}/status` | admin | `{ action: process\|ready\|cancel, reason? }` (cancel: alasan wajib) | `200` status baru + audit |
| GET | `/admin/orders` | admin | `?status=&date_from=&date_to=&payment=` | list + filter (FR-043) |

### 3.5 Modul Pembayaran (FR-021–025)

| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| GET | `/payments/{order_no}` | customer | — | status, metode, `paid_at` (O3) |
| POST | `/admin/payments/{id}/mark-paid` | admin | `{ verified_by }` (QRIS statis / fallback RCON) | `200` status `paid` (O3 < 5 mnt) |
| POST | `/webhook/payment/verify` | (RCON, token) | `{ order_no, amount, reference }` | idempotent; sukses → `paid`; gagal → queue retry (R2) + fallback admin |
| POST | `/admin/payments/{id}/refund` | admin | `{ reason }` | status `refunded`, stok kembali (FR-025) |

> Status pembayaran: `pending → paid → (refunded | cancelled)` (FR-024). Transfer: RCON webhook (fase 2 Rust; MVP hook Laravel) → fallback admin manual (R7).

### 3.6 Modul Pengiriman (FR-031–034)

| Method | Path | Auth | Request | Response |
|--------|------|------|---------|----------|
| GET | `/orders/{order_no}/tracking` | customer | — | timeline `ready→picked→in_transit→delivered`, log update (O6 ≥2) |
| GET | `/admin/shipments` | admin | `?status=` | list |
| POST | `/admin/shipments/{id}/status` | admin | `{ status, note? }` | update tracking + audit |
| GET | `/zones` | public | — | daftar zona + tarif (ongkir, FR-033) |
| POST | `/admin/zones` / PATCH | admin | `{ name, base_rate, per_gram_rate, is_cod_area }` | CRUD zona (FR-053) |
| GET | `/admin/couriers` | admin | — | daftar kurir Primus Send |
| POST | `/admin/couriers` / PATCH | admin | `{ name, region, phone }` | CRUD kurir (FR-032) |

> Ongkir = `f(zona, berat, jenis)`; zona tak dikenal → tolak checkout, ajukan CS (FR-033).

### 3.7 Modul Alamat, Review, Voucher, CS, Dashboard, Pengaturan

| Method | Path | Auth | Keterangan |
|--------|------|------|-----------|
| GET/POST | `/addresses` | customer | CRUD alamat; hapus ter-order → nonaktifkan (FR-035) |
| GET | `/products/{id}/reviews` | public | rata-rata + distribusi (FR-038) |
| POST | `/products/{id}/reviews` | customer | rating 1–5 (hanya order `delivered` untuk SKU tsb); 1 review/customer/SKU (FR-037) |
| GET/POST/PATCH | `/admin/vouchers` | admin | CRUD voucher (persentase/nominal/free-ongkir, aturan FR-039) |
| GET/POST | `/cs/tickets` | customer | buat & pantau tiket (FR-046, O1) |
| GET/POST | `/admin/cs-tickets` | admin | respon & tutup, SLA |
| GET | `/admin/dashboard` | admin | KPI kartu, chart best-seller, tabel status (FR-047) |
| GET | `/admin/reports/sales?period=` | admin | omzet & margin, export CSV (FR-048) |
| GET | `/admin/reports/stock` | admin | stok rendah per-SKU (FR-049) |
| GET | `/admin/audit-logs?entity=&period=` | admin | append-only, tak bisa dihapus (FR-050, M8) |
| GET/PATCH | `/admin/settings` | admin | profil toko, QRIS gambar, zona (FR-051–053) |
| PUT | `/admin/settings/qris` | admin | upload gambar QRIS statis (FR-052) |

### 3.8 Error Codes Terpusat (contoh)

| code | HTTP | Kapan |
|------|------|-------|
| `STOCK_INSUFFICIENT` | 409 | qty > stok saat checkout/keranjang (O2) |
| `VOUCHER_INVALID` | 422 | aturan voucher tak terpenuhi (A2) |
| `AUTH_FAILED` | 422 | login gagal (generik, tanpa bocor) |
| `AUTH_LOCKED` | 423 | 5x gagal → lock 15 mnt |
| `ZONE_NOT_FOUND` | 422 | zona pickup tak dikenal saat checkout (FR-033) |
| `ORDER_STATE_INVALID` | 409 | transisi status tidak sah (rules §1.6) |
| `PAYMENT_UNVERIFIED` | 409 | order tak bisa `ready` sebelum `paid` |
| `RATE_LIMITED` | 429 | exceeds limit, header `Retry-After` |

---

## 4. Autentikasi, Otorisasi & Komunikasi Antar-Service

### 4.1 Autentikasi — Laravel Sanctum (SPA token)

Alasan **Sanctum** vs JWT: aplikasi web SPA (user-app/admin-app), token berumur + refresh, lebih ringan, dukungan CSRF cookie untuk first-party SPA.

```
Registrasi (FR-001)
  form ─► POST /auth/register ─► Laravel validasi (email unik, pw hash bcrypt/argon2)
  ─► INSERT users (role='customer') ─► generate personal access token (Sanctum)
  ─► 201 { token } ─► frontend simpan (localStorage / httpOnly cookie)

Login (FR-002)
  form ─► POST /auth/login ─► cek hash ─► gagal: pesan generik + failed_login_count++
  (≥5 → lock 15 mnt) ─► sukses: token Sanctum (access short-lived + refresh)

Setiap request
  frontend ─► header Authorization: Bearer {token}
  Laravel middleware 'sanctum' + EnsureRole: verifikasi token → load user + role
```

- **Token berumur**: access token pendek + refresh token; logout mencabut (NFR-S1).
- **Reset password**: link berumur, sekali pakai, sesi lama dicabut (FR-003).
- **Admin** (FR-004): endpoint terpisah, 1 super-admin di-seed, login di-audit (M8).

### 4.2 Otorisasi Role (RBAC sederhana, MVP)

MVP: **2 role** (`customer`, `admin`). Multi-role (CS/Finance) = fase 2.

```
middleware:
  Authenticate (sanctum) → load user.role
  EnsureRole('admin')     → guard endpoint /admin/* (super-admin saja)
  customer guard          → endpoint customer tak bisa admin (NFR-S2)

Prinsip: admin TIDAK menulis ke user-app; customer TIDAK akses /admin.
Endpoint terpisah per role (NFR-S2, A4).
```

> Fase 2: tambah `permission` per modul (CS, Finance) — skema RBAC bisa diperluas tanpa ubah autentikasi inti.

### 4.3 Komunikasi Antar-Service (Laravel ↔ Rust, A5/R3)

- **Proses terpisah, HTTP lokal** (A5): Rust listening `127.0.0.1:{PORT_RUST}` — tidak expose publik; hanya Laravel yang boleh panggil.
- **Kontrak JSON tunggal** (`docs/kontrak-rust.json` + `shared/rust-contract/`): di-share, di-test dua sisi (contract-test, R3). Perubahan skema = **breaking → naik versi kontrak** (R3).
- **Panggilan**: Laravel `SearchService` memilih backend:
  - `USE_RUST_SEARCH=false` (MVP) → query FULLTEXT MySQL langsung.
  - `USE_RUST_SEARCH=true` (fase 2) → HTTP ke Rust, timeout + fallback ke FULLTEXT bila Rust down (graceful degradation, KPI O7).
- **Timeout & retry**: Rust call timeout pendek (mis. 300 ms, selaras O7); gagal → fallback MySQL, tidak blokir user.
- **Webhook pembayaran**: RCON → (fase 2) Rust webhook receiver → queue → Laravel `VerifyTransferJob`; idempotent (dedup by `reference`), retry queue (R2), fallback admin manual (R7).

### 4.4 Alur Autentikasi Antar-Service

Rust tidak menyimpan token user; bila perlu memvalidasi aktor, Laravel menyertakan token internal (HMAC / service key di `.env`) di header panggilan lokal. Rust hanya memverifikasi key, bukan user. Ini menjaga **keamanan secret terpusat** (rules §5.4).

---

## 5. Cache, Queue, Upload, Logging

### 5.1 Strategi Cache

| Lapisan | Apa | Driver | TTL | Catatan |
|---------|-----|--------|-----|---------|
| **Redis** | Catalog: list produk, kategori, tag, zones (read-heavy) | Redis (prod) / file (local) | 5–15 mnt | Invalidate saat admin CRUD produk/zona (event listener) |
| **Redis** | Session/token (Sanctum) | Redis | umur token | stateless horizontal scale (NFR-SC2) |
| **Redis** | Rate-limit counters | Redis | 1 mnt | auth ketat (10/5 mnt), umum longgar (100/mnt) |
| **Redis** | Dashboard KPI (omzet, status order) | Redis | 60 dtk | refresh berkala, bukan real-time |
| **Tidak di-cache** | Stok per-SKU, pembayaran, checkout | — | — | Selalu DB (konsistensi O2); cache hanya untuk katalog |
| **HTTP** | `Cache-Control` untuk asset statis & gambar produk | — | — | Varnish/CDN opsional di staging/prod |

**Prinsip**: stok & transaksi **tidak pernah** di-cache (race-condition, O2). Cache hanya data katalog & KPI yang toleransi delay. Invalidation event-based (Listener → `Cache::forget`).

### 5.2 Strategi Queue

| Job | Antrian | Trigger | Retry | Catatan |
|-----|---------|---------|-------|---------|
| `VerifyTransferJob` | `payments` | webhook RCON / hook | 3× exponential backoff | fallback admin manual bila API down (R2, R7) |
| `NotifyOrderStatusJob` | `notifications` | transisi status order | 2× | email (MVP), WA fase 2 |
| `RetryWebhookJob` | `webhooks` (fase 2, Rust) | callback gagal | 5× | idempotent, dedup by reference |
| `ImportCustomersJob` | `migrations` (sekali) | import data lama (R6) | 1× | peta field lama → model baru, validasi |
| `ReportExportJob` | `reports` | export CSV dashboard | 1× | async, unduh setelah selesai |

- **Driver**: lokal/DB (MVP) → **Redis** (staging/prod). Worker: `php artisan queue:work` (prod: supervisor/container).
- **Stateless** (NFR-SC2): session & token di Redis, bukan file → horizontal scale.
- **Idempotency**: semua job webhook/verifikasi idempotent (dedup key).

### 5.3 Upload File

| Konten | Tujuan | Ukuran | Catatan |
|---------|--------|--------|---------|
| Gambar produk (`product_images`) | local disk (Laragon) → S3-compatible (prod) | ≤ 5 MB, jpg/png/webp | resize thumbnail (mis. 400px + 1200px), `is_primary`, `sort_order` |
| QRIS statis (setting) | local → S3 | ≤ 1 MB | display di checkout (FR-021/052) |
| Bukti retur/CS (foto) | S3 | ≤ 5 MB | attach ke `cs_tickets` (fase 2) |

- **Storage abstraction** (Laravel `Storage`): `local` di Laragon, `s3` di prod — sama kode (`.env` `FILESYSTEM_DISK`).
- **Validasi**: tipe + ukuran di server (NFR-S5), reject di luar whitelist.
- **URL**: signed URL sementara untuk asset sensitif (QRIS, bukti); gambar produk publik + cache.
- **CSRF/XSS**: escape output, CSP header (rules §5.3).

### 5.4 Logging & Audit

| Log | Tujuan | Retensi | Output |
|-----|--------|---------|--------|
| **Application log** | error, trace, request (NFR-B4) | 90 hari | file/stdout → log aggregator (prod: ELK/Loki) |
| **Audit log** (`audit_logs`) | M8, FR-050: siapa-apa-kapan, before/after snapshot | **permanen** (append-only, tak bisa dihapus) | MySQL tabel |
| **Stok log** | perubahan stok per-SKU (O2) | 90 hari | `audit_logs` (entity=`sku`) |
| **Request log** | latensi per endpoint (KPI O7, p95) | 30 hari | structured JSON, monitoring |
| **Webhook log** | callback RCON + retry | 90 hari | structured JSON |

**AuditService** (Laravel): semua mutasi penting (produk, stok, harga, order, pembayaran, voucher, setting, auth) → tulis `audit_logs` di **dalam transaksi** yang sama → konsisten & tak bisa dihapus (M8, R8, NFR-S3). Filter: per modul & periode (FR-050).

**Monitoring (NFR-B3)**: alert uptime (< 99%), error rate, p95 pencarian (> 300 ms) → channel internal.

---

## 6. Desain Frontend JS (user-app & admin-app)

### 6.1 Pilihan Framework & Alasan

| Pilihan | Keputusan | Alasan / Alternatif Ditolak |
|---------|-----------|------------------------------|
| **Framework** | **React 18 + TypeScript** (kedua app) | Ekosistem UI kaya, tim JS, komponen reusable lintas app. *Alternatif Vue 3*: lebih sederhana, tapi React dipilih untuk library chart/kanban & reuse bersama; *Svelte*: tim tak familier. *Astro*: overkill untuk SPA interaktif. |
| **Build** | Vite | HMR cepat, output kecil, target FCP/LCP (NFR-P2) |
| **State** | **Zustand** (ringan) | Minimal global store (rules §2.3). *Alternatif Redux Toolkit*: boilerplate berat untuk skala ini; *React Context*: re-render berlebihan di tabel admin. |
| **Data fetch** | **TanStack Query (React Query)** | caching, refetch, retry, mutation — cocok data order/stok yang butuh invalidation. *Alternatif: fetch manual*: duplikasi cache logic. |
| **Routing** | React Router v6 | nested routes, guard auth/role, URL-sync filter (FR-010/012, O4) |
| **Form** | React Hook Form + Zod | validasi server-mirror, performan untuk form checkout/admin |
| **UI kit** | Radix (headless) + Tailwind CSS | aksesibilitas bawaan, theming via design tokens (§6.4), ringan |
| **HTTP client** | axios instance tunggal di `src/api/` | satu tempat untuk token, intercept, error code (rules §2.3). *fetch manual*: ditolak. |
| **Admin tables** | TanStack Table | sort/filter/paginasi, virtualisasi untuk order besar |

### 6.2 Struktur Komponen

```
user-app/src/
├── api/
│   ├── client.ts               # axios instance + interceptor (token, error)
│   ├── auth.api.ts             # /auth/*
│   ├── catalog.api.ts          # /products, /categories, search
│   ├── cart.api.ts             # /cart/*
│   ├── checkout.api.ts         # /checkout, /orders
│   ├── tracking.api.ts         # /orders/{}/tracking
│   ├── reviews.api.ts
│   ├── vouchers.api.ts
│   └── cs.api.ts
├── hooks/                      # useCart, useAuth, useProductSearch (React Query)
├── store/                      # Zustand: useCartStore, useAuthStore
├── components/
│   ├── ui/                     # Button, Input, Card, Badge, Modal, Toast (design tokens)
│   ├── product/ProductCard.tsx, ProductDetail.tsx
│   ├── cart/CartLine.tsx, CartSummary.tsx
│   ├── checkout/CheckoutForm.tsx, PaymentMethod.tsx, VoucherInput.tsx
│   ├── tracking/TrackingTimeline.tsx
│   └── layout/Navbar.tsx, Footer.tsx
├── pages/                      # Home, ProductList, ProductDetail, Cart, Checkout,
│                                 OrderDetail, Tracking, Reviews, CsTicket, Profile, Login, Register, PasswordReset
└── app.tsx                     # providers (QueryClient, Router, Auth guard)

admin-app/src/
├── api/ (mirror client + modules: product, order, payment, shipping, voucher, dashboard, audit, settings)
├── features/
│   ├── dashboard/  (KpiCard, BestSellerChart, StatusTable)
│   ├── products/   (ProductTable, VariantForm, StockEditor, CategoryTree)
│   ├── orders/     (OrderList, OrderDetail, StatusActions, SlaTimer)
│   ├── payments/   (PaymentList, MarkPaidModal, RefundModal, WebhookStatus)
│   ├── shipping/   (CourierList, ZoneForm, TrackingUpdate)
│   ├── vouchers/   (VoucherList, VoucherForm)
│   ├── cs/         (TicketList, TicketDetail)
│   ├── reports/    (SalesReport, StockReport, KurirReport, ExportButton)
│   └── audit/      (AuditLogTable, filters)
├── components/ui/              # shared Button/Input/Table/Modal/Toast/Badge
├── layout/Sidebar.tsx, Topbar.tsx
└── app.tsx
```

**Prinsip komponen:**
- Komponen `ui/` = presentational, theming via design tokens (§6.4), reusable di kedua app.
- `features/*` = composite (composes ui + data hooks). Halaman tipis, logika di hook.
- **Tidak `fetch` langsung di komponen** (rules §2.3) — selalu `src/api/*`.
- **State minimal**: Zustand untuk cart/auth; React Query untuk server-state; hindari global store berlebihan.

### 6.3 Routing & Guard

```
user-app:
  /, /products, /products/:id, /cart, /checkout (auth guard),
  /orders, /orders/:order_no, /tracking/:order_no, /reviews/:product_id,
  /cs, /profile, /login, /register, /password-reset
  Guard: checkout & /orders/* require login (FR-005); simpan intent saat redirect.

admin-app:
  /dashboard, /products, /orders, /payments, /shipping, /vouchers,
  /cs, /reports, /audit, /settings
  Guard: seluruh route require role=admin (super-admin, A4); else redirect /login.
```

### 6.4 Design Tokens & Tema

Mengacu `theme.md` (identifikasi visual) + `desain-token.json` (machine-readable):

```css
:root {
  --color-primary: #B45309;      /* Accent brand (mechanical/wood) */
  --color-neutral-900: #0F2447;  /* Navy */
  --color-status-new: #1D4ED8;
  --color-status-paid: #166534;
  --color-radius: 10px;
  --font-body: 'Inter', system-ui;
  --space-4: 16px;
}
```

- Satu sumber token (`desain-token.json`) → generate CSS vars + Tailwind config di kedua app.
- Dark mode: variabel token berpasangan (lihat `theme.md` §6).
- WCAG: kontras minimum 4.5:1 (teks), fokus ring, target touch ≥ 44px.

### 6.5 Performa & Aksesibilitas (NFR-P2)

- **Mobile-first** (70–80% mobile): layout reflow, tap target ≥ 44px, LCP ≤ 2.5 s.
- **Code-splitting** per route (React.lazy) → FCP ≤ 2 s (4G).
- **A11y**: semantic HTML, ARIA di tabel/komponen, keyboard nav, kontras (WCAG AA), alt text gambar produk.
- **i18n**: Bahasa Indonesia fixed (MVP); string terpusat untuk kesiapan fase 2.

---

## 7. Strategi Deployment & Environment

### 7.1 Tiga Environment

| Aspek | **Local (Laragon)** | **Staging** | **Production** |
|-------|---------------------|-------------|----------------|
| DB | MySQL 8 Laragon, `database.sql` import + seeder | MySQL 8 (container), migrasi otomatis | MySQL 8 (RDS/self-host), backup harian |
| Queue | sync / file driver | Redis, 1 worker | Redis, N worker + supervisor |
| Cache | file / DB | Redis | Redis |
| Storage | local disk | S3 (bucket dev) | S3 (bucket prod, signed URL) |
| Rust | tidak jalan (`USE_RUST_SEARCH=false`) | jalan (fase 2, contract-test) | jalan (fase 2) |
| Payment | mock / dummy RCON | hook RCON sandbox | hook RCON produksi + fallback admin |
| Deploy | manual / `make dev` | `docker compose up` | CI pipeline (lint+test+build) → deploy |
| Env var | `.env` (gitignore) | `.env.staging` | secret manager (rules §5.4) |

### 7.2 Pipeline (CI/CD)

```
PR → develop/main
  ├─ CI (per workspace, rules §6.2):
  │    laravel-api:  composer lint (PSR-12) + PHPUnit/Pest + PHPStan
  │    rust-service: cargo fmt --check + clippy -D warnings + cargo test
  │    user/admin:   tsc + ESLint --max-warnings 0 + Vitest + build
  │    contract:     test Rust↔Laravel skema (R3)
  └─ deploy (hanya main, tag v0.x.y):
       1. migrasi DB dulu (rollback plan siap, rules §6.3)
       2. build & deploy laravel-api (PHP-FPM / Octane)
       3. build & deploy user-app + admin-app (static + CDN)
       4. (fase 2) build & deploy rust-service (binary, process terpisah)
       5. smoke test endpoint kunci: checkout, pembayaran, tracking
```

### 7.3 Konfigurasi Runtime

- **Laravel**: `APP_ENV`, `APP_DEBUG=false` (prod), `config:cache` saat deploy. PHP 8.2+ (rules §2.1).
- **Worker queue**: `php artisan queue:work --queues=payments,notifications,webhooks` (supervisor/container).
- **Rust** (fase 2): binary + `PORT_RUST` (127.0.0.1), memory limit 256 MB (NFR-P4), `cargo audit` di CI (rules §2.2).
- **HTTPS wajib + HSTS** (NFR-S6); cookie `Secure; HttpOnly; SameSite=Lax`.
- **Secret di `.env` / secret manager** — tak pernah di-commit (rules §5.4).
- **Backup (NFR-B1)**: DB harian incremental + mingguan full, retensi 30 hari; RPO ≤ 24 jam, RTO ≤ 4 jam.
- **Monitoring (NFR-B3)**: uptime, error rate, p95 (O7) → alert channel internal.

### 7.4 Strategi Rollback

- Tag `v0.x.y`; deploy migrasi ter-test di staging dulu.
- Rollback: revert kode + migrasi reversibel (rules §7 DoD: migrasi reversibel).
- DB tidak di-rollback tanpa rencana — `database.sql` + backup cadangan.

---

## 8. Keputusan Teknis (ADR Singkat)

> Format: **Keputusan → Konteks → Konsekuensi → Alternatif Ditolak.** Semua selaras `problem_solve.md` R* & `rules.md`.

### ADR-01: Laravel dulu, Rust menyusul (bukan Rust penuh)
- **Keputusan**: Semua logika bisnis MVP di Laravel; Rust hanya fase 2 (search, pipeline berat, webhook).
- **Konteks**: Tim kecil, deadline 3 bulan; Rust penuh menaikkan risiko (R3) & biaya onboarding.
- **Konsekuensi**: Kontrak API stabil sejak awal; Rust dipanggil HTTP lokal tanpa ubah frontend (R3/A5/NFR-SC1).
- **Alternatif ditolak**: Rust sejak awal (overkill untuk MVP, lambat ship); in-process Rust di PHP (crash domain, tak testable, melanggar A5).

### ADR-02: Sanctum SPA token, bukan JWT
- **Keputusan**: Autentikasi via Laravel Sanctum (personal access token berumur + refresh).
- **Konteks**: Kedua app web SPA; butuh stateless + revocable token.
- **Konsekuensi**: Logout mencabut token; session di Redis (horizontal scale); lebih ringan & terintegrasi Laravel.
- **Alternatif ditolak**: JWT (stateless tapi tak bisa dicabut cepat, complexity refresh); session cookie murni (tak cocok stateless + CSRF overhead untuk API).

### ADR-03: Stok-lock di transaksi DB (`SELECT ... FOR UPDATE`)
- **Keputusan**: Dekrement stok per-SKU dalam transaksi atomik Laravel saat order dibuat.
- **Konteks**: Over-sell = risiko tinggi (R1, O2 ≤ 1% pembatalan).
- **Konsekuensi**: Konsistensi stok terjamin; rollback otomatis bila gagal; `audit_logs` merekam perubahan.
- **Alternatif ditolak**: Lock application-level / distributed lock (kompleks, rentan); optimistic concurrency (banyak retry, UX buruk untuk checkout).

### ADR-04: QRIS statis manual + transfer API dengan fallback admin
- **Keputusan**: QRIS statis = admin *mark* lunas; transfer = verifikasi via RCON API + fallback manual; COD lunas saat diterima.
- **Konteks**: Tanpa aggregator dinamis di MVP (keputusan proyek, R7/A7).
- **Konsekuensi**: KPI O3 tercapai; fallback menjaga keandalan saat API down (R2); admin jadi titik verifikasi (R5 mitigasi via SLA O5 + audit).
- **Alternatif ditolak**: Aggregator Midtrans/Xendit QRIS dinamis (out-of-scope MVP, biaya setup); verifikasi manual penuh (KPI O3 meleset, beban CS tinggi).

### ADR-05: Monorepo 4 workspace + shared
- **Keputusan**: Satu repo, workspace `laravel-api`, `rust-service`, `user-app`, `admin-app`, `shared`.
- **Konteks**: Kontrak Rust↔Laravel & tipe API perlu sinkron (R3/NFR-SC1); tim kecil.
- **Konsekuensi**: Satu CI dengan gate per workspace; contract-test lintas layanan; `shared` satu sumber tipe/status.
- **Alternatif ditolak**: Multi-repo (kontrak gampang drift, sulit contract-test); single-repo tanpa workspace (build & lint tercampur).

### ADR-06: React + TypeScript + Zustand + TanStack Query
- **Keputusan**: React 18 + TS untuk kedua app; Zustand untuk client-state; TanStack Query untuk server-state.
- **Konteks**: Reuse komponen antar user/admin app; data order/stok butuh cache & invalidation; aturan rules §2.3 (no fetch di komponen, state minimal).
- **Konsekuensi**: Konsistensi dua app; performa baik (NFR-P2); validasi server-mirror via Zod.
- **Alternatif ditolak**: Vue 3 (library chart/kanban admin lebih terbatas, reuse antar app beda stack); Redux Toolkit (boilerplate berat untuk skala); Next.js (server-rendering tak perlu, SPA cukup).

### ADR-07: Redis untuk cache + queue + session (staging/prod)
- **Keputusan**: Redis sebagai cache, queue broker, & session store di staging/production; lokal pakai file/DB.
- **Konteks**: Horizontal scale (NFR-SC2), queue webhook/notifikasi (NFR-SC4/R2), rate-limit.
- **Konsekuensi**: Satu dependensi tambahan, tapi standar & ringan; stateless API.
- **Alternatif ditolak**: RabbitMQ (overkill untuk volume MVP); cache file di prod (tak horizontal); DB-only session (bottleneck).

### ADR-08: FULLTEXT MySQL untuk pencarian MVP, Rust SearchSvc fase 2
- **Keputusan**: MVP pakai endpoint Laravel + FULLTEXT index; Rust menyusul tanpa ubah kontrak.
- **Konteks**: KPI O4 (40% klik) & O7 (p95 ≤ 300 ms); R4 mitigasi pencarian tak optimal.
- **Konsekuensi**: Kontrak pencarian stabil; Rust di-switch via flag `USE_RUST_SEARCH` (fallback ke MySQL bila Rust down).
- **Alternatif ditolak**: Search engine eksternal (Elastic/OpenSearch) di MVP (ops beban besar); Rust sejak awal (ADR-01).

### ADR-09: Object storage (S3-compatible) untuk upload
- **Keputusan**: Laravel `Storage` abstraction; `local` di Laragon, `s3` di prod; signed URL untuk aset sensitif.
- **Konteks**: Gambar produk & QRIS & bukti CS; skalabilitas.
- **Konsekuensi**: Kode sama lintas env; validasi + resize + CSP terjaga (NFR-S5).
- **Alternatif ditolak**: Upload ke DB (bloat, performa); filesystem langsung di prod (tak portable, tak scale).

### ADR-10: Audit log append-only dalam transaksi
- **Keputusan**: `AuditService` menulis `audit_logs` di dalam transaksi mutasi; tabel tak bisa dihapus (M8/R8).
- **Konteks**: Kebutuhan akuntabilitas 1 super-admin (R5), FR-050, NFR-S3.
- **Konsekuensi**: Konsistensi (audit + mutasi satu transaksi); retensi permanen; filter per modul/periode.
- **Alternatif ditolak**: Audit via event async (risiko hilang saat crash); log application-only (tak terstruktur, sulit audit bisnis).

---

## Catatan Konsistensi

- **Arsitektur** warisi keputusan `problem_solve.md` (M1–M8, R1–R9, A1–A8) & `rules.md` §2 (PSR-12, rustfmt/clippy, ESLint/TS).
- **API** selaras `rules.md` §4 (`/api/v1`, format respons/error, paginasi) & `tabel.md` (resource per modul).
- **Auth** sesuai NFR-S1/S2 & FR-001–004/054; **stok/payment** sesuai O2/O3 & rules §1.1/1.7.
- **Cache/queue/upload/logging** sesuai NFR-SC2/SC4, NFR-B3/B4, R2/R7.
- **Frontend** sesuai NFR-P2/SEO4 (mobile-first, performa) & rules §2.3 (TS wajib, no fetch di komponen).
- **Deployment** sesuai NFR-P3 (uptime ≥99%), §7.4 backup (RPO/RTO), rules §6 (git workflow, DoD).
- **ADR** setiap keputusan merujuk risiko/KPI terkait; alternatif ditolak tercatat untuk audit keputusan.
- Visual pendukung: `uml.jpg` (class, sequence, activity, state, deployment) & `erd.jpg` (ERD per modul).
