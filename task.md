# Task Breakdown — Primus Store

> Dokumen **pekerjaan proyek** (epic → story → task) untuk membangun Primus Store, konsisten dengan
> `prd.md` (FR-001–054, KPI O1–O7), `problem_solve.md` (M1–M8, R1–R9, A1–A8), `rules.md` (§2–§7),
> `desain.md` (§1–§8, ADR-01–10), `tabel.md` (21 tabel, 5 modul), `theme.md` (design tokens).
>
> **Kunci warisan:** MVP Laravel dulu → Rust fase 2 (tanpa ubah kontrak, R3/A5).
> Estimasi: **jam** (task) & **story point** (story, skala Fibonacci 1/2/3/5/8/13).
> Prioritas: **P0** = blok MVP, **P1** = penting di MVP, **P2** = lanjutan/fase 2.
> Track: **BE** (Laravel), **RS** (Rust), **FU** (user-app), **FA** (admin-app), **QA**.

## Konvensi ID

| Prefiks | Track | Contoh |
|---------|-------|--------|
| `E-` | Epic | `E-BE` (Backend), `E-RS` (Rust), `E-FU` (Frontend User), `E-FA` (Frontend Admin), `E-QA` |
| `S-` | Story (per epic, urut) | `S-BE-01` |
| `T-` | Task (per story, urut) | `T-BE-01-01` |

Status task di §4 tabel checklist: `To Do` / `In Progress` / `Done`.

---

## Sprint 0 — Setup, Fondasi & Desain Database (Sprint 1, 2 minggu)

> Tujuan: repo siap, CI jalan, skema DB + kontrak API + design tokens terkunci.
> Jalur kritis: **skema DB & kontrak API** — tanpa ini track lain tak bisa mulai.

### E-BE · Epic Backend (Laravel)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-BE-01` | Repo & CI dasar monorepo | Buat struktur monorepo 4 workspace + `shared`, CI per workspace (PSR-12, rustfmt/clippy, tsc+ESLint), `Makefile`, `docker-compose.yml` | 8 jam | P0 | — | `make test` pass di 4 workspace; CI gate merah bila lint gagal; `kontrak-rust.json` ada di `shared` |
| `S-BE-02` | Skema database + migrasi | Implementasi `database.sql` (21 tabel, 5 modul) sebagai migrasi Laravel; seeder super-admin + data awal (zona, kategori, voucher dummy) | 16 jam | P0 | `S-BE-01` | Semua migrasi run & rollback; seed 1 super-admin; FULLTEXT index aktif; stok per-SKU, harga `DECIMAL(14,0)` |
| `S-BE-03` | Kontrak API & error code terpusat | Definisikan skema respons/error (`/api/v1`), enum status order/payment/shipment, error code terpusat (STOCK_INSUFFICIENT, dll) di `shared/status.ts` + Laravel resource | 8 jam | P0 | `S-BE-01` | Tiap endpoint punya kontrak JSON; error code 1 sumber; dipakai 2 app |
| `S-BE-04` | Auth & RBAC (Sanctum) | Endpoint register/login/logout/reset, guard `EnsureRole` (customer/admin), lock 5x→15mnt, audit log login | 16 jam | P0 | `S-BE-02,03` | `POST /auth/*` sesuai §3.1 desain.md; role ter-guard; failed_login_count → `423 AUTH_LOCKED`; audit tulis |
| `S-BE-05` | Kerangka Service & Audit | `Services/` (Checkout, StockLock, OrderStateMachine, Payment, Shipping, Voucher, Audit, Search) + `AuditService` append-only dalam transaksi | 8 jam | P1 | `S-BE-04` | Semua mutasi penting tulis `audit_logs` di transaksi; controller tipis |

### E-FA · Epic Frontend Admin (fondasi)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FA-01` | Fondasi admin-app (skeleton) | Vite + React + TS, Tailwind + design tokens, layout (sidebar/topbar), router + guard role=admin, `src/api/` axios instance | 16 jam | P0 | `S-BE-01,03` | Login admin → dashboard kosong; guard redirect non-admin; token di interceptor; dark mode via `data-theme` |

### E-FU · Epic Frontend User (fondasi)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FU-01` | Fondasi user-app (skeleton) | Vite + React + TS, Tailwind + design tokens, layout (navbar/footer), router, `src/api/` axios, guard auth | 16 jam | P0 | `S-BE-01,03` | Route utama jalan; guard checkout; axios 1 tempat; mobile-first 1 kolom < md |

### E-QA · Epic QA (fondasi)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-QA-01` | Test harness & plan | Setup PHPUnit/Pest (BE), Vitest (FU/FA), test plan per modul, test data seeder | 8 jam | P1 | `S-BE-01` | `make test` di semua workspace; coverage baseline; plan QA tertulis |

**Milestone M0 (akhir Sprint 0):** skema DB + kontrak API + auth + skeleton 2 app terkunci; CI hijau.
Jalur kritis Sprint 0: `S-BE-01 → S-BE-02 → S-BE-04`.

---

## Sprint MVP 1 — Core Belanja (Sprint 2–3, 2 minggu)

> Tujuan: alur katalog → keranjang → checkout → order selesai (tanpa pembayaran/CS).
> Jalur kritis: **pipeline checkout + stok-lock** (M3/M6, KPI O2/O5).

### E-BE · Epic Backend

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-BE-06` | Katalog & varian (CRUD) | Endpoint produk/kategori/tag/varian/SKU; validasi harga Rp bulat, gambar ≥1; nonaktifkan (tak hapus) ter-order | 16 jam | P0 | `S-BE-02,04` | CRUD sesuai §3.2; hapus ber-SKU ter-order → tolak, nonaktifkan; stok per-SKU |
| `S-BE-07` | Pencarian & filter (FULLTEXT) | `GET /products/search` + filter kategori/level/bahan/harga/stok; paginasi; FULLTEXT index | 12 jam | P0 | `S-BE-06` | Search sesuai §3.2; KPI O4 (40% klik); p95 ≤ 300 ms (MVP via DB) |
| `S-BE-08` | Keranjang | CRUD cart item (qty per-SKU), validasi `qty ≤ stok`, apply voucher (1/order), clear | 12 jam | P0 | `S-BE-06` | §3.3; `qty>stok` → `409 STOCK_INSUFFICIENT`; 1 cart aktif/user |
| `S-BE-09` | Pipeline checkout & order (stok-lock) | `POST /checkout`: stok-lock atomik (`SELECT ... FOR UPDATE`), buat order+payment, rollback bila gagal; state machine order | 24 jam | P0 | `S-BE-08,04` | Order+payment dibuat 1 transaksi; over-sell = 0 (O2); `OrderStateMachine` transisi sah |
| `S-BE-10` | Riwayat & detail order | `GET /orders`, `/orders/{no}` (item, total, payment, shipping, alamat, riwayat status) | 8 jam | P0 | `S-BE-09` | Detail lengkap; hanya order milik user (customer) |
| `S-BE-11` | Pembatalan order (customer) | `POST /orders/{no}/cancel` hanya sebelum `processing`; stok kembali; alasan | 8 jam | P0 | `S-BE-09` | FR-020; stok restored; audit |

### E-FU · Epic Frontend User

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FU-02` | Login/Register/Reset UI | Form auth + validasi (mirror Zod), simpan token, redirect intent | 16 jam | P0 | `S-BE-04, S-FU-01` | Register/login/reset jalan; lock ter-tampil; auto-fill |
| `S-FU-03` | Katalog & halaman produk | Listing + filter (sync URL, FR-010), detail produk + varian + stok real-time + harga mono | 24 jam | P0 | `S-BE-06,07, S-FU-01` | Filter tersinkron URL; stok real-time (M6); KPI O4 |
| `S-FU-04` | Keranjang & checkout | Halaman keranjang (ubah qty, hapus, voucher) + pipeline checkout (alamat, 1 pembayaran + 1 pengiriman, ringkasan) | 32 jam | P0 | `S-BE-08,09, S-FU-03` | Checkout 1 alur (M3); validasi stok; total Rupiah bulat (A1) |
| `S-FU-05` | Riwayat & detail order | Halaman `/orders` + detail + aksi batal | 12 jam | P0 | `S-BE-10,11, S-FU-04` | Riwayat + cancel sebelum processing |

### E-FA · Epic Frontend Admin

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FA-02` | Kelola produk & varian | Tabel produk, form varian (level/bahan/berat/harga), upload gambar, stok per-SKU | 24 jam | P0 | `S-BE-06, S-FA-01` | CRUD katalog terpusat (M1); gambar resize; nonaktif tak hapus |
| `S-FA-03` | Daftar & detail order | Tabel order + filter (status, tanggal, pembayaran) + detail + aksi status | 16 jam | P0 | `S-BE-09,10, S-FA-01` | FR-043; transisi status admin; SLA timer (O5) |

### E-QA · Epic QA

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-QA-02` | Tes core belanja | Test case: stok-lock race, checkout valid/gagal, voucher 1/order, cancel stok-restored | 16 jam | P0 | `S-BE-09, S-FU-04, S-FA-03` | 0 over-sell; semua edge case stok valid; bug kritis = 0 |

**Milestone M1 (akhir Sprint MVP-1):** pembeli bisa browse → checkout → order dibuat + stok terkunci.
Jalur kritis: `S-BE-09` (checkout+stok-lock) & `S-FU-04`.

---

## Sprint MVP 2 — Pembayaran, Pengiriman, Penyelesaian (Sprint 4–5, 2 minggu)

> Tujuan: order jadi "selesai": pembayaran (QRIS/Transfer/COD), tracking Primus Send, ulasan, CS, dashboard.
> Jalur kritis: **verifikasi pembayaran + tracking** (M4/M5, KPI O3/O6).

### E-BE · Epic Backend

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-BE-12` | Pembayaran QRIS statis | Tampilkan QRIS gambar; admin `mark-paid`; status `pending→paid`; KPI O3 < 5 mnt | 12 jam | P0 | `S-BE-09` | FR-021/052; mark lunas tercatat; audit |
| `S-BE-13` | Pembayaran Transfer (RCON API + fallback) | Webhook verifikasi transfer; queue retry; fallback admin manual; idempotent | 20 jam | P0 | `S-BE-09` | FR-022; O3 < 30 mnt; R2 retry; fallback tak hilang order |
| `S-BE-14` | Pembayaran COD | Lunas saat delivered; status otomatis saat `delivered` | 6 jam | P0 | `S-BE-11` | FR-023; tak bayar 2x (U8) |
| `S-BE-15` | Refund | `POST /admin/payments/{id}/refund` → `refunded`; stok kembali | 8 jam | P0 | `S-BE-12,13` | FR-025; audit |
| `S-BE-16` | Pengiriman Primus Send & tracking | Zona, kurir, update status (siap-pickup→di-kurir→dikirim→diterima), log update ≥2; ongkir f(zona,berat) | 24 jam | P0 | `S-BE-09` | FR-031–034; O6 ≥2 update; zona tak dikenal → tolak checkout |
| `S-BE-17` | Ulasan & rating | Rating 1–5 hanya order delivered; 1 review/customer/SKU; distribusi | 12 jam | P1 | `S-BE-10` | FR-037/038 |
| `S-BE-18` | CS ticket | Buat & pantau tiket; admin respon & tutup; SLA | 12 jam | P1 | `S-BE-10` | FR-046; KPI O1 |
| `S-BE-19` | Voucher & promo | CRUD voucher (%/nominal/free-ongkir, aturan); apply 1/order | 8 jam | P1 | `S-BE-08` | FR-039 |
| `S-BE-20` | Dashboard & laporan | KPI (omzet, margin, best-seller, status, CS, kurir), export CSV, report stok | 20 jam | P1 | `S-BE-10` | FR-047–049; M7 |
| `S-BE-21` | Pengaturan toko & audit | Profil toko, upload QRIS, zona, audit log terfilter | 12 jam | P0 | `S-BE-04` | FR-050–053; M8 |
| `S-BE-22` | Notifikasi status (email) | Queue `NotifyOrderStatusJob`; email transisi status | 8 jam | P2 | `S-BE-09` | Ombak: email MVP; WA fase 2 |

### E-FU · Epic Frontend User

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FU-06` | Halaman pembayaran & QRIS | Tampilkan QRIS + status menunggu; info transfer; COD info | 16 jam | P0 | `S-BE-12,13, S-FU-04` | U6/U7; status real-time |
| `S-FU-07` | Lacak order (tracking) | Timeline Primus Send + log update (≥2) | 12 jam | P0 | `S-BE-16` | FR-034; O6 |
| `S-FU-08` | Ulasan & wishlist | Form ulasan (delivered), wishlist + riwayat | 16 jam | P1 | `S-BE-17` | U4/U10 |
| `S-FU-09` | CS ticket | Buat & pantau tiket | 12 jam | P1 | `S-BE-18` | U11 |
| `S-FU-10` | Profil & alamat | Edit profil, CRUD alamat, hapus ter-order → nonaktif | 12 jam | P0 | `S-BE-02` | FR-035 |

### E-FA · Epic Frontend Admin

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FA-04` | Verifikasi pembayaran | Daftar payment, `mark-paid` (QRIS), monitor webhook transfer, refund, fallback | 24 jam | P0 | `S-BE-12,13,15` | O3; fallback R7 |
| `S-FA-05` | Manajemen pengiriman | Kurir, zona, update tracking | 16 jam | P0 | `S-BE-16` | O6 |
| `S-FA-06` | Voucher | CRUD voucher | 8 jam | P1 | `S-BE-19` | FR-039 |
| `S-FA-07` | CS & audit | Kelola tiket, lihat audit log terfilter | 12 jam | P1 | `S-BE-18,21` | KPI O1, M8 |
| `S-FA-08` | Dashboard & laporan | Kartu KPI, chart, tabel status, export CSV | 24 jam | P1 | `S-BE-20` | M7 |
| `S-FA-09` | Pengaturan toko | Profil, upload QRIS, zona, kurir | 12 jam | P0 | `S-BE-21` | FR-051–053 |

### E-QA · Epic QA

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-QA-03` | Tes pembayaran & tracking | Webhook idempotent, retry, fallback, COD saat delivered, tracking ≥2 update | 20 jam | P0 | `S-BE-12–16, S-FA-04,05` | O3/O6 tercapai; 0 order stuck; R2 mitigasi |
| `S-QA-04` | Tes ulasan, CS, dashboard | Ulasan gated delivered, SLA CS, angka dashboard akurat | 12 jam | P1 | `S-BE-17,18,20` | M7; KPI O1 |

**Milestone M2 (akhir Sprint MVP-2):** order selesai penuh: dibayar, dikirim, diterima, ulasan + dashboard. MVP siap release.

---

## Sprint Lanjutan / Fase 2 — Rust & Peningkatan (Sprint 6+, setelah MVP)

> Tujuan: performa & skalabilitas (Rust), tanpa ubah kontrak API (R3). Jalur kritis: **kontrak Rust + contract-test** (R3/A5).

### E-RS · Epic Rust Service

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-RS-01` | Skeleton Rust + kontrak | Axum server HTTP lokal (`127.0.0.1:PORT`), kontrak serde mirror `kontrak-rust.json`, `#![deny(unsafe_code)]`, thiserror/anyhow | 24 jam | P1 | `S-BE-03` (MVP) | Kontrak di-test 2 sisi; flag `USE_RUST_SEARCH` |
| `S-RS-02` | SearchSvc (in-memory) | Index + ranking + filter kaya (kategori, level, bahan, harga, stok); p95 ≤ 300 ms | 40 jam | P1 | `S-RS-01` | KPI O4/O7; fallback ke MySQL bila down |
| `S-RS-03` | OrderPipeline berat | Orkestrasi multi-langkah, validasi batch (dipanggil Laravel) | 32 jam | P2 | `S-RS-01` | Kontrak sama; tak ubah frontend |
| `S-RS-04` | Payment webhook receiver | Terima callback RCON, retry queue, idempotent dedup | 24 jam | P2 | `S-RS-01` | R2; fallback admin tetap |
| `S-RS-05` | Contract test & integrasi | Test Rust↔Laravel skema; CI contract-test; benchmark p95 | 16 jam | P1 | `S-RS-02` | R3; gate CI |
| `S-RS-06` | Deploy Rust (fase 2) | Binary, process terpisah, limit memori 256 MB, monitoring | 16 jam | P2 | `S-RS-02` | NFR-P4 |

### E-BE · Epic Backend (fase 2)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-BE-23` | Route pencarian ke Rust | `SearchService` pilih backend (flag); timeout + fallback FULLTEXT | 12 jam | P1 | `S-RS-02` | O7; degradation graceful |
| `S-BE-24` | Multi-role (CS/Finance) | Permission per modul; RBAC diperluas | 24 jam | P2 | `S-BE-04` | Fase 2; tanpa ubah auth inti |
| `S-BE-25` | Notifikasi WA | Kanal WA untuk status order | 16 jam | P2 | `S-BE-22` | Ombak fase 2 |
| `S-BE-26` | Import data customer (R6) | Import WA/Marketplace, peta field, validasi, staging | 24 jam | P1 | `S-BE-02` | R6; uji staging |
| `S-BE-27` | CDN & cache HTTP | Varnish/CDN untuk asset & gambar; cache-control | 12 jam | P2 | `S-BE-07` | NFR-P2 |

### E-FU / E-FA · Frontend (fase 2)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-FU-11` | Wishlist & repeat purchase UX | Wishlist + saran ulang (repeat 90 hari) | 16 jam | P1 | `S-FU-08` | KPI bisnis |
| `S-FA-10` | Performa kurir & analitik lanjutan | Chart kurir, margin detail | 16 jam | P2 | `S-BE-20` | M7 |

### E-QA · Epic QA (fase 2)

| ID | Story | Deskripsi | Estimasi | Prioritas | Dependen | Acceptance Criteria |
|----|-------|-----------|----------|-----------|----------|---------------------|
| `S-QA-05` | Tes performa & contract | Benchmark p95, contract-test, load stok-lock | 24 jam | P1 | `S-RS-02,05` | O7 ≥99% uptime |
| `S-QA-06` | Regression MVP + fase 2 | Regression full setelah Rust masuk | 24 jam | P1 | `S-BE-23` | 0 regression |

---

## Jalur Kritis (Critical Path)

```
Sprint 0:  S-BE-01 → S-BE-02 → S-BE-04 (auth) ─────────────────┐
            S-BE-01 → S-BE-03 (kontrak) → S-FA-01 / S-FU-01    │
            S-BE-02 → S-BE-04 → [SEED super-admin]             │
                                                               ▼
Sprint 1:  S-BE-06 → S-BE-08 → S-BE-09 (checkout+stok-lock)    │
                              └→ S-FU-04 (checkout UI)          │
                              └→ S-FA-03 (order list)          │
                                                               ▼
Sprint 2:  S-BE-09 → S-BE-12/13/14 (pembayaran) → S-BE-16 (tracking)
            └→ S-FA-04 (verifikasi) → S-FA-05 (pengiriman)      │
            └→ S-FU-06 (QRIS) → S-FU-07 (tracking)             ▼
            [MVP RELEASE]
            └→ Fase 2: S-RS-01 → S-RS-02 (SearchSvc) → S-BE-23 (route) → S-RS-05 (contract)
```

**Butle (bottleneck) utama:**
1. `S-BE-02` skema DB (21 tabel) → kunci seluruh MVP.
2. `S-BE-09` pipeline checkout + stok-lock → kunci alur beli (M3/M6, O2/O5).
3. `S-BE-12/13/14` pembayaran + `S-BE-16` tracking → kunci "order selesai" (O3/O6).
4. `S-RS-02` SearchSvc → kunci performa fase 2 (O4/O7, R3).

Risiko jalur kritis (mitigasi dari `problem_solve.md`):
- **R1** over-sell → `S-BE-09` stok-lock atomik + test race (QA).
- **R2** webhook gagal → `S-BE-13` queue retry + fallback admin.
- **R3** Rust delay → kontrak dari Sprint 0, Rust fase 2 tak ubah frontend.
- **R5** super-admin bottleneck → audit trail sejak `S-BE-04` + SLA O5 di dashboard.

---

## Estimasi Agregat & Sprint Plan

| Sprint | Track | Story | Total Jam | Point |
|--------|-------|-------|-----------|-------|
| **Sprint 0** | BE | S-BE-01–05 | 56 | 13 |
| | FA | S-FA-01 | 16 | 5 |
| | FU | S-FU-01 | 16 | 5 |
| | QA | S-QA-01 | 8 | 2 |
| **Sprint 1 (MVP-1)** | BE | S-BE-06–11 | 76 | 13 |
| | FU | S-FU-02–05 | 84 | 13 |
| | FA | S-FA-02–03 | 40 | 8 |
| | QA | S-QA-02 | 16 | 3 |
| **Sprint 2 (MVP-2)** | BE | S-BE-12–22 | 132 | 21 |
| | FU | S-FU-06–10 | 68 | 13 |
| | FA | S-FA-04–09 | 96 | 13 |
| | QA | S-QA-03–04 | 32 | 5 |
| **Sprint 3+ (Fase 2)** | RS | S-RS-01–06 | 152 | 13 |
| | BE | S-BE-23–27 | 88 | 13 |
| | FU/FA | S-FU-11, S-FA-10 | 32 | 5 |
| | QA | S-QA-05–06 | 48 | 8 |
| **Total** | | | **~880 jam** | **~119 point** |

> Kapasitas asumsi: 1 BE + 1 FU + 1 FA + 1 QA + 0.5 RS, 1 sprint = 2 minggu.
> MVP (Sprint 0–2) ≈ 3 bulan sesuai `prd.md` target. Rust masuk Sprint 3 (fase 2), tak blokir MVP.

### Timeline Sprint

| Sprint | Minggu | Fokus | Deliverable |
|--------|--------|-------|-------------|
| Sprint 0 | 1–2 | Setup + DB + kontrak + auth + skeleton | M0: CI hijau, skema terkunci |
| Sprint 1 | 3–4 | Katalog + keranjang + checkout + order | M1: alur beli selesai |
| Sprint 2 | 5–6 | Pembayaran + tracking + ulasan + CS + dashboard | M2: MVP release |
| Sprint 3 | 7–8 | Rust SearchSvc + contract-test | Performa O4/O7 |
| Sprint 4 | 9–10 | Rust pipeline/webhook + multi-role + import + CDN | Fase 2 stabil |

---

## 4. Tabel Checklist Progres

> Status per story: `To Do` / `In Progress` / `Done`. Update tiap akhir sprint.

### Sprint 0
| ID | Story | Track | Status | Catatan |
|----|-------|-------|--------|---------|
| `S-BE-01` | Repo & CI monorepo | BE | To Do | |
| `S-BE-02` | Skema DB + migrasi | BE | To Do | Jalur kritis |
| `S-BE-03` | Kontrak API & error code | BE | To Do | Jalur kritis |
| `S-BE-04` | Auth & RBAC Sanctum | BE | To Do | |
| `S-BE-05` | Service & Audit kerangka | BE | To Do | |
| `S-FA-01` | Fondasi admin-app | FA | To Do | |
| `S-FU-01` | Fondasi user-app | FU | To Do | |
| `S-QA-01` | Test harness & plan | QA | To Do | |

### Sprint 1 (MVP-1)
| ID | Story | Track | Status | Catatan |
|----|-------|-------|--------|---------|
| `S-BE-06` | Katalog & varian CRUD | BE | To Do | |
| `S-BE-07` | Pencarian & filter | BE | To Do | KPI O4 |
| `S-BE-08` | Keranjang | BE | To Do | |
| `S-BE-09` | Checkout & order (stok-lock) | BE | To Do | **Jalur kritis** |
| `S-BE-10` | Riwayat & detail order | BE | To Do | |
| `S-BE-11` | Pembatalan order | BE | To Do | |
| `S-FU-02` | Login/Register/Reset UI | FU | To Do | |
| `S-FU-03` | Katalog & halaman produk | FU | To Do | KPI O4 |
| `S-FU-04` | Keranjang & checkout UI | FU | To Do | **Jalur kritis** |
| `S-FU-05` | Riwayat & detail order UI | FU | To Do | |
| `S-FA-02` | Kelola produk & varian | FA | To Do | M1 |
| `S-FA-03` | Daftar & detail order | FA | To Do | |
| `S-QA-02` | Tes core belanja | QA | To Do | 0 over-sell |

### Sprint 2 (MVP-2)
| ID | Story | Track | Status | Catatan |
|----|-------|-------|--------|---------|
| `S-BE-12` | Pembayaran QRIS | BE | To Do | KPI O3 |
| `S-BE-13` | Pembayaran Transfer (RCON) | BE | To Do | Jalur kritis, R2 |
| `S-BE-14` | Pembayaran COD | BE | To Do | |
| `S-BE-15` | Refund | BE | To Do | |
| `S-BE-16` | Pengiriman & tracking | BE | To Do | **Jalur kritis**, KPI O6 |
| `S-BE-17` | Ulasan & rating | BE | To Do | P1 |
| `S-BE-18` | CS ticket | BE | To Do | KPI O1 |
| `S-BE-19` | Voucher & promo | BE | To Do | P1 |
| `S-BE-20` | Dashboard & laporan | BE | To Do | M7 |
| `S-BE-21` | Pengaturan & audit | BE | To Do | M8 |
| `S-BE-22` | Notifikasi email | BE | To Do | P2 |
| `S-FU-06` | Halaman pembayaran & QRIS | FU | To Do | |
| `S-FU-07` | Lacak order (tracking) | FU | To Do | KPI O6 |
| `S-FU-08` | Ulasan & wishlist | FU | To Do | P1 |
| `S-FU-09` | CS ticket UI | FU | To Do | P1 |
| `S-FU-10` | Profil & alamat | FU | To Do | |
| `S-FA-04` | Verifikasi pembayaran | FA | To Do | KPI O3 |
| `S-FA-05` | Manajemen pengiriman | FA | To Do | |
| `S-FA-06` | Voucher admin | FA | To Do | P1 |
| `S-FA-07` | CS & audit admin | FA | To Do | |
| `S-FA-08` | Dashboard & laporan admin | FA | To Do | M7 |
| `S-FA-09` | Pengaturan toko admin | FA | To Do | |
| `S-QA-03` | Tes pembayaran & tracking | QA | To Do | KPI O3/O6 |
| `S-QA-04` | Tes ulasan/CS/dashboard | QA | To Do | P1 |

### Sprint 3+ (Fase 2)
| ID | Story | Track | Status | Catatan |
|----|-------|-------|--------|---------|
| `S-RS-01` | Skeleton Rust + kontrak | RS | To Do | R3/A5 |
| `S-RS-02` | SearchSvc in-memory | RS | To Do | KPI O4/O7, jalur kritis |
| `S-RS-03` | OrderPipeline berat | RS | To Do | P2 |
| `S-RS-04` | Payment webhook receiver | RS | To Do | P2, R2 |
| `S-RS-05` | Contract test & integrasi | RS | To Do | R3 |
| `S-RS-06` | Deploy Rust | RS | To Do | P2 |
| `S-BE-23` | Route pencarian ke Rust | BE | To Do | |
| `S-BE-24` | Multi-role (CS/Finance) | BE | To Do | P2 |
| `S-BE-25` | Notifikasi WA | BE | To Do | P2 |
| `S-BE-26` | Import data customer | BE | To Do | P1, R6 |
| `S-BE-27` | CDN & cache HTTP | BE | To Do | P2 |
| `S-FU-11` | Wishlist & repeat UX | FU | To Do | P1 |
| `S-FA-10` | Analitik lanjutan | FA | To Do | P2 |
| `S-QA-05` | Tes performa & contract | QA | To Do | KPI O7 |
| `S-QA-06` | Regression MVP + fase 2 | QA | To Do | |

### Ringkasan Status
| Status | Jumlah Story |
|--------|--------------|
| To Do | 64 |
| In Progress | 0 |
| Done | 0 |
| **Total** | **64** |

---

## Milestone

| Milestone | Target | Kriteria Selesai |
|-----------|--------|------------------|
| **M0** Fondasi | Akhir Sprint 0 | Skema DB + kontrak API + auth + skeleton 2 app; CI hijau; `kontrak-rust.json` terkunci |
| **M1** Core Belanja | Akhir Sprint 1 | Browse → checkout → order dibuat + stok terkunci; 0 over-sell |
| **M2** MVP Release | Akhir Sprint 2 | Order selesai: dibayar (QRIS/Transfer/COD), dikirim, diterima, ulasan, CS, dashboard; KPI O1–O7 terukur |
| **M3** Fase 2 Performa | Akhir Sprint 3 | Rust SearchSvc live, p95 ≤ 300 ms, contract-test lulus; KPI O4/O7 tercapai |
| **M4** Fase 2 Stabil | Akhir Sprint 4 | Pipeline berat + webhook Rust, multi-role, import, CDN; 0 regression; uptime ≥99% |

## Catatan Konsistensi
- Semua story merujuk `FR-*` (prd.md), `M*/O*/R*/A*` (problem_solve.md), `§` (rules.md, desain.md).
- Jalur kritis & bottleneck selaras `desain.md` §7 (deployment) & ADR-01/08 (Laravel dulu, FULLTEXT MVP → Rust fase 2).
- Estimasi & point asumsi awal; revisi tiap sprint review (skala Fibonacci, tak rata).
- Status checklist diupdate manual tiap sprint; sumber kebenaran = `task.md` ini + board CI.
