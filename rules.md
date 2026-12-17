# Rules — Primus Store (Aturan Baku Proyek)

> Dokumen **wajib** untuk seluruh developer & AI assistant. Sesuai `prd.md`, `problem_solve.md`, `user_pengguna.md`. Keputusan kunci: **stok per-SKU, harga Rupiah bulat, 1 voucher per order, 1 pembayaran + 1 pengiriman per order, zona pickup sederhana, 1 super-admin + audit trail, MVP Laravel → Rust fase 2.**

---

## 1. Aturan Bisnis

### 1.1 Stok
- [ ] Stok dihitung **per-SKU** (1 SKU = 1 kombinasi varian, A8). Tidak ada stok di level produk induk.
- [ ] Stok hanya berubah lewat **transaksi DB atomik** (`SELECT ... FOR UPDATE` saat order dibuat / stok di-update, KPI O2).
- [ ] Stok **tidak boleh negatif**; validasi `qty ≤ stok` di semua titik (keranjang, checkout, admin).
- [ ] Stok dikembalikan otomatis saat: pembatalan (FR-020/FR-030) & refund (FR-025).
- [ ] Hapus SKU yang sudah ter-order → **dilarang**; hanya boleh nonaktifkan.

### 1.2 Harga
- [ ] Semua harga & diskon dalam **Rupiah bulat** (tanpa desimal, A1). Field integer `Rp`.
- [ ] Harga per-SKU (varian); harga induk hanya referensi tampilan.
- [ ] Harga & diskon disimpan terpusat; perubahan tercatat di audit log (M8).
- [ ] Total order di-**kunci saat order dibuat**; perubahan harga tidak mempengaruhi order lama.

### 1.3 Diskon & Voucher
- [ ] **Maksimal 1 voucher per order** (A2). Voucher tipe: persentase / nominal / free-ongkir (FR-039).
- [ ] Aturan voucher: min. belanja, min. item, kategori, periode, batas pakai; semua divalidasi server-side.
- [ ] Voucher tidak valid → tolak dengan pesan jelas (FR-040).
- [ ] HPP (jika ada) untuk perhitungan margin tidak ditampilkan ke customer.

### 1.4 Pembatalan
- [ ] Customer hanya bisa batal **sebelum status `processing`** (FR-020).
- [ ] Admin boleh batal di status `new`/`processing` dengan **alasan wajib** (stok / pelanggan / sistem, FR-030).
- [ ] Pembatalan → stok dikembalikan + refund sesuai kebijakan (FR-030).
- [ ] Batalkan setelah `shipped` → **dilarang** via sistem; harus lewat CS (retur, lihat 1.5).

### 1.5 Retur
- [ ] Retur hanya untuk order `delivered`; proses via CS ticket (FR-046).
- [ ] Kebijakan: alasan + bukti (foto), keputusan admin, refund/penarikan oleh kurir (PRD fase lanjut bila perlu).
- [ ] Retur tercatat di audit log; stok dikembalikan bila diterima.

### 1.6 Status Order (state machine)
- [ ] Status sah: `new → processing → ready → shipped → delivered`.
- [ ] Terminal: `cancelled` (dari `new`/`processing`), `refunded` (dari `delivered`).
- [ ] Transisi hanya antar status berurutan (FR-026); tiap transisi dicatat timestamp + aktor.
- [ ] **SLA**: `new → ready` ≤ 15 mnt (KPI O5, FR-029); lewat SLA → tandai + notifikasi admin.
- [ ] `shipped` hanya setelah tracking `picked` (FR-031); `delivered` hanya setelah kurir konfirmasi (+ COD lunas bila metode COD, FR-023).

### 1.7 Pembayaran
- [ ] 1 order = **1 metode pembayaran** (A2): QRIS statis, transfer, atau COD.
- [ ] Status pembayaran: `pending → paid` (→ `refunded`/`cancelled`).
- [ ] QRIS statis: admin *mark* lunas (target < 5 mnt, KPI O3). Transfer: via API verificator, fallback manual (R7, target < 30 mnt). COD: lunas saat diterima kurir.
- [ ] Order tidak masuk `ready` sebelum `paid` (kecuali COD yang lunas saat diterima).

---

## 2. Aturan Coding

### 2.1 Laravel (PHP)
- [ ] Standar **PSR-12** (indent 4 spasi, `} ` penutupan, dll).
- [ ] PHP 8.x (8.2+ disarankan); tipe `declare(strict_types=1)` di setiap file.
- [ ] **Request Validation** di Form Request (jangan di controller logic); validasi stok/aturan bisnis di Service/Domain layer.
- [ ] Transaksi stok & pembayaran: `DB::transaction()` dengan `lockForUpdate()`; rollback otomatis.
- [ ] Job/asinkron (webhook, verifikasi transfer) masuk **queue**, bukan request-sync (NFR-SC4, R2).
- [ ] Query builder/Eloquent saja untuk query biasa; raw SQL hanya bila perlu + komentar alasan.
- [ ] Tidak ada logikabisnis di route/controller; controller tipis, logika di Service.
- [ ] Konfigurasi via `.env` (jangan hardcode); `config:cache` saat deploy.
- [ ] Test: PHPUnit/Pest untuk Service & controller kritis (stok, pembayaran, checkout) — lihat §7 DoD.

### 2.2 Rust
- [ ] Format: **rustfmt** (standar, tanpa gaya custom); jalankan `cargo fmt --check` di CI.
- [ ] Lint: **clippy** tanpa error (`cargo clippy -- -D warnings` di CI).
- [ ] Doc comment (`///`) untuk semua item publik; `#![deny(unsafe_code)]` kecuali kepingan terjustifikasi.
- [ ] Error handling: `Result` + `thiserror` (error domain), `anyhow` hanya di bin entry; tidak `unwrap()` di code produksi.
- [ ] Service berjalan **proses terpisah, HTTP lokal** (A5); kontrak JSON di-share dengan Laravel (contract-test, R3).
- [ ] Depenpendensi: lockfile (`Cargo.lock`) ter-commit; audit dependensi `cargo audit` di CI.
- [ ] Unit test per modul; integration test dengan endpoint kontrak (R3).

### 2.3 JavaScript (user-app & admin-app)
- [ ] Lint: **ESLint** (konfigurasi proyek terpusat, jangan per-developer); `--max-warnings 0` di CI.
- [ ] Format: Prettier (aturan terpusat di `prettier.config`); satu style di seluruh repo.
- [ ] TypeScript **wajib** untuk codebase baru (`.ts`/`.tsx`); `.js` legacy hanya bila perlu + komentar.
- [ ] Tidak ada `fetch` langsung di komponen; lewat **service/API layer** terpusat (1 tempat, mudah di-mock untuk test).
- [ ] State management minimal: hindari global store berlebihan; gunakan hook lokal / context sesuai kebutuhan.
- [ ] Tidak ada `var`; `const` default, `let` bila perlu reassign.
- [ ] Test: Vitest (+ Testing Library untuk UI) di komponen & service kritis — lihat §7 DoD.

---

## 3. Konvensi Penamaan

### 3.1 File & Direktori
| Konteks | Konvensi | Contoh |
|---------|----------|--------|
| PHP class | `PascalCase`, 1 class per file | `OrderPaymentService.php` |
| Rust module/file | `snake_case.rs`, modul `PascalCase` bila pub | `order_pipeline.rs` |
| JS/TS file komponen | `PascalCase.tsx` | `ProductCard.tsx` |
| JS/TS file util/service | `camelCase.ts` | `checkoutService.ts` |
| Konstanta | `SCREAMING_SNAKE` | `MAX_VOUCHER_PER_ORDER` |

### 3.2 Tabel & Kolom (MySQL)
- [ ] Tabel: `snake_case`, plural (`orders`, `order_items`, `products`, `product_variants`, `skus`, `payments`, `shipping_updates`, `vouchers`, `addresses`, `reviews`, `cs_tickets`, `audit_logs`).
- [ ] Kolom: `snake_case`, singular (`unit_price`, `stock_qty`, `paid_at`, `pickup_zone`).
- [ ] ID: `id` (unsigned bigint auto-increment) + `*_id` untuk FK (`order_id`, `sku_id`, `user_id`).
- [ ] Flag boolean: `is_*` / `has_*` (`is_active`, `is_cod_area`).
- [ ] Timestamp: `created_at`, `updated_at` (auto-fill), domain-specific `*_at` (`paid_at`, `shipped_at`).
- [ ] Harga/Qty: `DECIMAL(14,0)` / `INT UNSIGNED` untuk Rupiah bulat (A1); jangan `FLOAT`.

### 3.3 Endpoint API
- [ ] REST resource-based: `GET/POST /api/v1/{resource}`, nested maksimum 2 level.
- [ ] Contoh: `/api/v1/products`, `/api/v1/products/{id}/variants`, `/api/v1/orders/{id}/payments`, `/api/v1/admin/orders`.
- [ ] Aksi non-CRUD = sub-resource: `POST /api/v1/orders/{id}/cancel`, `POST /api/v1/admin/payments/{id}/mark-paid`.
- [ ] Nama resource **lowercase snake**, plural; tidak ada kata kerja di path (kecuali sub-resource aksi).

### 3.4 Branch & Commit
- [ ] Branch: `type/short-desc` — `feature/checkout-stock-lock`, `fix/voucher-validation`, `chore/ci-lint`, `docs/prd-update`.
- [ ] Commit (Conventional Commits): `type: subject` (subject ≤ 72 char, imperatif, tanpa titik).
  - `type`: `feat | fix | docs | style | refactor | test | chore | ci | perf`.
  - Contoh: `feat: lock stock on order creation with FOR UPDATE`.
- [ ] 1 commit = 1 perubahan logis; tidak ada commit "wip" / "fix typo typo".

---

## 4. Aturan API

### 4.1 REST & Versioning
- [ ] Semua endpoint di bawah **`/api/v1`** (version di path, bukan header).
- [ ] Breaking change → `/api/v2` (v1 tetap jalan ≥ 1 kuartal; deprekasi di-umumkan di changelog).
- [ ] Method: `GET` (idempotent, tanpa side-effect), `POST` (bikin), `PATCH` (ubah sebagian), `DELETE` (hapus logis bila perlu soft-delete).
- [ ] URL tanpa trailing slash; parameter query lowercase snake (`?min_price=10000&level=expert`).

### 4.2 Format Respons
**Sukses (data):**
```
{
  "data": { ... },
  "meta": { ... }          // opsional (total, dsb.)
}
```

**List (paginasi):**
```
{
  "data": [ ... ],
  "meta": {
    "pagination": { "page": 1, "per_page": 24, "total": 132, "last_page": 6 }
  }
}
```

**Sukses tanpa body (204) atau `{ "data": null }`.**

### 4.3 Format Error (satu bentuk untuk semua error)
```
{
  "error": {
    "code": "STOCK_INSUFFICIENT",
    "message": "Stok tidak mencukupi untuk item #3.",
    "details": [ { "field": "qty", "issue": "max 4 tersedia" } ]   // opsional
  }
}
```
- [ ] `code`: string SCREAMING_SNAKE, stabil (dipakai client untuk branch).
- [ ] `message`: Bahasa Indonesia, ramah user (untuk 4xx client-visible); `details` untuk developer.
- [ ] HTTP status sesuai (400 validasi, 401/403 auth, 404 tidak ada, 409 konflik stok, 422 bisnis, 500 server).
- [ ] Tidak bocor stack trace / SQL di respons error.

### 4.4 Paginasi
- [ ] Default `per_page=24`, maks `100`. Query: `?page=1&per_page=24`.
- [ ] Response selalu menyertakan `meta.pagination` untuk list (lihat 4.2).
- [ ] Endpoint mutasi (`POST`/`PATCH`) tidak dipaginasikan.

### 4.5 Kontrak untuk Rust (fase 2, R3)
- [ ] Service Rust (pencarian, pipeline order, webhook) dipanggil Laravel via **HTTP lokal JSON**; skema request/response di-share (1 file kontrak, di-test dua sisi).
- [ ] Perubahan skema = breaking → naik versi kontrak, tidak di-slip diam-diam.

---

## 5. Aturan Keamanan

### 5.1 Autentikasi & Password
- [ ] Hash password: **bcrypt (cost ≥ 10) / argon2**; tidak pernah plain / MD5 / SHA1.
- [ ] Token berumur (access short-lived + refresh); logout mencabut session/token.
- [ ] Gagal login: pesan generik ("email atau password salah"), lock 5x → 15 mnt (FR-004, NFR-S1).
- [ ] Reset password: link **berumur + satu kali pakai**; sesi lama dicabut (FR-003).

### 5.2 Validasi & Output
- [ ] Validasi **server-side** untuk semua input (Request Validation / Rust `serde` + validator); frontend validation = UX only, bukan gate.
- [ ] Whitelist input (jenis data, panjang, range, enum status); tolak tak dikenal (FR-* AC).
- [ ] Output: escape semua (Eloquent/JS framework default); tidak ada `raw` HTML tanpa sanitasi.

### 5.3 CSRF / XSS / SQLi
- [ ] **CSRF**: token di form (Laravel default); API stateless token tidak butuh CSRF tapi validasi origin.
- [ ] **XSS**: escape output; `CSP` header (NFR-S5); tidak pakai `dangerouslySetInnerHTML`/`innerHTML` tanpa sanitasi.
- [ ] **SQLi**: hanya query builder / parameterized (Eloquent, prepared statement); tidak ada string-concat SQL.

### 5.4 Rate Limit & Secret
- [ ] **Rate limit** di API (token per user/IP): auth ketat (login, reset), umum (list, mutasi) longgar (mis. 100 req/mnt; auth 10/5 mnt).
- [ ] Limit di layer API gateway / Laravel middleware; respons 429 + `Retry-After`.
- [ ] **Secret di `.env` / secret manager** (API key bank/verificator, DB, dsb.) — **tidak pernah di-commit**.
- [ ] `.env` di `.gitignore`; contoh di `.env.example` (nilai kosong).
- [ ] HTTPS wajib produksi + HSTS (NFR-S6); cookie `Secure; HttpOnly; SameSite=Lax`.

### 5.5 Audit
- [ ] Semua mutasi penting (produk, stok, harga, order, pembayaran, voucher, setting, auth) → **`audit_logs` tak bisa dihapus** (M8, NFR-S3, FR-050): `actor`, `action`, `entity`, `before/after`, `at`.
- [ ] 1 super-admin (A4); tidak ada delete-akun-admin di MVP (FR-054 hanya ganti password).

---

## 6. Git Workflow & Code Review

### 6.1 Branching
- [ ] Model: `main` (produksi, selalu green) ← `develop` (integrasi) ← `feature/*` / `fix/*` / `chore/*`.
- [ ] Branch pendek umur (≤ 3 hari kerja); rebase ke `develop` sebelum PR (linear history).
- [ ] Tidak pernah commit langsung ke `main`/`develop`.

### 6.2 Pull Request & Review
- [ ] Setiap merge ke `develop`/`main` via **PR/merge request**; minimal **1 approver** (2 approver untuk modul stok/pembayaran/keamanan).
- [ ] PR wajib: deskripsi + link issue/FR, screenshot bila UI, checklist (§7 DoD), test hijau.
- [ ] Reviewer cek: **ketaatan rules.md** (stok transaksi, MoSCoW, konvensi), **edge case bisnis** (1.1–1.7), **keamanan** (§5), **tes** (§7).
- [ ] CI wajib hijau sebelum merge: lint (PSR-12/PHPStan, clippy, ESLint) + test + build.
- [ ] Merge: **squash merge** ke `develop`/`main` (1 commit per PR, pesan = commit type §3.4).

### 6.3 Release (MVP)
- [ ] Tag `v0.x.y` di `main`; release notes ringkas (feat/fix).
- [ ] Deploy: migrasi DB dulu (rollback plan siap), lalu build + deploy aplikasi; verifikasi smoke test endpoint kunci (checkout, pembayaran, tracking).

---

## 7. Definition of Done (Checklist)

Sebuah fitur **selesai** hanya jika SEMUA terpenuhi:

- [ ] **Fungsional**: semua Acceptance Criteria FR terkait tercapai (test case ditulis).
- [ ] **Business rule**: selaras §1 (stok per-SKU, Rupiah bulat, 1 voucher, 1 pembayaran + 1 pengiriman, state machine order, SLA O5).
- [ ] **Kode**: lolos CI (PSR-12, rustfmt+clippy, ESLint) — tanpa exception baru.
- [ ] **Tes**: unit test untuk logic bisnis kritis (stok, harga, voucher, state machine) ≥ 80% coverage pada file yang diubah; integration test untuk flow checkout/pembayaran.
- [ ] **Keamanan**: validasi server-side, escape output, rate limit bila endpoint baru, secret tak ter-commit, audit log tercatat (NFR-S*).
- [ ] **API**: format respons/error sesuai §4; kontrak Rust tak berubah tanpa versi (R3).
- [ ] **Dokumentasi**: changelog/PR menjelaskan apa & kenapa; endpoint baru tercatat di docs API.
- [ ] **Review**: minimal 1 approver (2 untuk stok/pembayaran/keamanan), komentar terselesaikan.
- [ ] **No regression**: tidak mem-broke fitur lain (smoke test alur utama: browse → keranjang → checkout → bayar → tracking).
- [ ] **Data**: migrasi (bila ada) reversibel / sudah ditest di staging; tidak ada seed data produksi di commit.

> **Prinsip**: "Bisa merge" ≠ "selesai". Selesai = checklist ini 100% tercentang + CI hijau.

---

## Catatan Konsistensi
- Aturan bisnis §1 merujuk `prd.md` (FR-*, A1–A8, KPI O2/O3/O5) & `problem_solve.md` (M1–M8, R1–R9).
- Aturan coding §2 sesuai stack: Laravel (PSR-12), Rust (rustfmt/clippy, A5 proses terpisah HTTP lokal), JS (ESLint/TS, kontrak stabil R3).
- Konvensi §3 & API §4 menjaga frontend & service Rust tak berubah saat migrasi (NFR-SC1).
- Keamanan §5 & Git §6 & DoD §7 adalah gate merge — tanpa ini, KPI O7 (stabilitas) tidak terjamin.
