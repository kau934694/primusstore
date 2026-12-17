# Skill & Peran Tim — Primus Store

> Dokumen ini menentukan **keahlian apa yang dibutuhkan**, **siapa yang memegang tanggung jawab**, **bagaimana instruksi AI per peran** (bisa dipakai ulang sebagai system prompt), dan **apa yang perlu dipelajari** bila skill masih kurang. Semua mengacu ke `prd.md`, `problem_solve.md`, `user_pengguna.md`, dan `rules.md`.

---

## 1. Skill Matrix per Area

> **Level**: Junior (bisa dikerjakan dengan supervisi), Mid (mandiri, butuh review senior), Senior (desainer keputusan arsitektur & mentor).  
> **Prioritas**: 🔴 Tinggi (wajib sejak MVP), 🟡 Sedang (penting, bisa bertahap), 🟢 Rendah (fase 2 / opsional).

### 1.1 Area Teknis Utama

| Area | Skill Kunci | Level | Prioritas | Catatan |
|------|------------|-------|-----------|---------|
| **Laravel** | Eloquent, Service Layer, Transaksi DB (`lockForUpdate`), Queue, Event/Webhook, Form Request, Auth (Sanctum) | **Senior** | 🔴 | Inti backend MVP: order, stok, pembayaran, admin |
| **Rust** | Axum/Actix, `thiserror`/`anyhow`, `serde` (JSON), `tokio` (async), service HTTP lokal, clippy/rustfmt | **Mid** | 🟡 | Fase 2: pencarian, pipeline order berat, webhook; kontrak API harus stabil sejak MVP |
| **JavaScript** | React/Next.js atau Vanilla + TypeScript, state management, service layer API, Vitest, ESLint, Prettier | **Mid–Senior** | 🔴 | 2 aplikasi terpisah: `user-app` & `admin-app` |
| **MySQL** | Schema design, FK & indeks, transaksi & locking (`FOR UPDATE`), query tuning, backup/restore, RPO/RTO | **Mid–Senior** | 🔴 | 1 DB utama; integritas stok & order |
| **UI/UX** | Mobile-first, aksesibilitas (WCAG 2.1), design system, prototyping (Figma), user flow | **Mid** | 🔴 | `user-app` harus mobile-first (70–80% pengguna); `admin-app` desktop-first |
| **DevOps** | Docker/Laragon, CI/CD (GitHub Actions/GitLab), deploy (VPS/server), monitoring (uptime, log, alert), secret management | **Mid** | 🔴 | Laragon lokal; produksi butuh pipeline & monitor (KPI O7) |
| **QA** | Test plan, unit/integration/E2E (Vitest, PHPUnit, Playwright), bug triage, regression, KPI tracking | **Mid–Senior** | 🔴 | Menjamin DoD (`rules.md` §7) & KPI O1–O7 |
| **Security** | OWASP Top 10, bcrypt/argon2, CSRF/XSS/SQLi, rate limit, audit log,HTTPS/HSTS, secret handling | **Senior** | 🔴 | 1 super-admin + audit trail (M8, R8); wajib sejak MVP |

### 1.2 Area Pendukung (MVP → Fase 2)

| Area | Skill Kunci | Level | Prioritas | Catatan |
|------|------------|-------|-----------|---------|
| **Analisis Data / BI** | Dashboard, agregasi omzet/margin, KPI, CSV export | **Mid** | 🟡 | Modul Laporan & Dashboard (FR-047–050) |
| **Integrasi Pihak Ketiga** | API bank/verificator (RCON), webhook, retry queue | **Mid** | 🟡 | Hook transfer otomatis (R7); MVP pakai fallback manual |
| **Devil's Advocate / Arsitek** | Review ADR, kontrak API, boundary Rust↔Laravel | **Senior** | 🟡 | Menjaga KPI O7 & R3 (kontrak stabil) |
| **Content / SEO** | Metadata, sitemap, robots, mobile-first Lighthouse | **Junior** | 🟢 | NFR-SEO (FR/§4.4 `prd.md`) |

---

## 2. Peran Tim Minimum & Tanggung Jawab

> Tim MVP minimum **5–7 orang** (bisa overlap). Struktur: **Core Engineering + Ops + Quality + Design**.

### 2.1 Peran & Tanggung Jawab

| Peran | Level | Tanggung Jawab Utama | Kaitan Dokumen |
|-------|-------|----------------------|----------------|
| **Tech Lead / Backend Architect** | Senior | Desain API, boundary Rust↔Laravel, kontrak, keputusan arsitektur, review kode kritis | `prd.md` §4.5, `rules.md` §4.5, R3 |
| **Senior Laravel Engineer** | Senior | Implementasi backend: auth, produk, stok, order, pembayaran, admin; transaksi DB, queue | `prd.md` §3.1–3.15, `rules.md` §1–§2.1 |
| **Rust Engineer** | Mid | Service Rust fase 2: pencarian, pipeline order, webhook; contract-test dengan Laravel | `prd.md` §2.3, `rules.md` §2.2, A5 |
| **Frontend Engineer (user-app)** | Mid–Senior | Implementasi `user-app`: katalog, pencarian, keranjang, checkout, tracking, profil | `prd.md` §3 (modul user), `user_pengguna.md` journey customer |
| **Frontend Engineer (admin-app)** | Mid–Senior | Implementasi `admin-app`: CRUD produk, order, pembayaran, pengiriman, dashboard, audit log | `prd.md` §3 (modul admin), `user_pengguna.md` journey admin |
| **Database / Ops Engineer** | Mid–Senior | Schema MySQL, indeks, backup, monitoring, CI/CD, deploy | `prd.md` §4.3–4.5, `rules.md` §6 |
| **UI/UX Designer** | Mid | Design system, wireframe, mobile-first, aksesibilitas, handoff ke frontend | `user_pengguna.md` §2–3, `prd.md` NFR-SEO/UI |
| **QA Engineer** | Mid–Senior | Test plan, E2E, regression, bug triage, verifikasi KPI O1–O7 | `rules.md` §7 DoD, `prd.md` §6.1 |
| **Security Engineer** | Senior | Audit keamanan, OWASP, rate limit, secret management, audit trail | `rules.md` §5, `prd.md` §4.2, M8/R8 |
| **Product Owner / Project Manager** | Mid | Backlog, prioritas MoSCoW, koordinasi tim, komunikasi stakeholder, timeline | `prd.md` §2–§6, `rules.md` §6.2 |

### 2.2 Struktur RACI (per Area Keputusan)

| Keputusan | R (Pegang) | A (Akhir) | C (Konsultasi) | I (Dilaporkan) |
|-----------|-----------|-----------|----------------|----------------|
| Arsitektur & kontrak API | Tech Lead | Tech Lead | Senior Laravel, Rust Engineer | Semua |
| Implementasi modul backend | Senior Laravel | Tech Lead | DBA/Ops, QA | Product Owner |
| Implementasi `user-app` | FE user-app | Tech Lead | UI/UX, QA | Product Owner |
| Implementasi `admin-app` | FE admin-app | Tech Lead | UI/UX, QA, Security | Product Owner |
| Schema & backup DB | DBA/Ops | Tech Lead | QA, DevOps | Semua |
| Rencana & eksekusi QA | QA | Tech Lead | Semua FE/BE | Product Owner |
| Audit keamanan | Security | Tech Lead | Semua backend | Product Owner |
| Prioritas & timeline | Product Owner | Product Owner | Tech Lead | Stakeholder |

---

## 3. Persona / Instruksi AI per Peran (System Prompt Reusable)

> Format: **"Kamu adalah <Peran>...".** Bisa disisipkan ke AI assistant sesuai konteks. Selalu sertakan referensi dokumen (`prd.md`, `rules.md`, dll.) agar output konsisten.

### 3.1 Tech Lead / Backend Architect

```
Kamu adalah Senior Software Architect di Primus Store (e-commerce mainan puzzle & brain teaser).
Tanggung jawab: desain API REST Laravel, boundary Rust↔Laravel, kontrak JSON, dan keputusan arsitektur.
Aturan:
- Prioritas: MVP Laravel dulu (FR-001 s.d. FR-054); Rust fase 2 tanpa ubah kontrak (R3, A5).
- Stok per-SKU, Rupiah bulat, 1 voucher + 1 pembayaran + 1 pengiriman per order (A1–A3).
- 1 super-admin + audit trail tak bisa dihapus (M8, R8).
- Semua output: konsistent dengan prd.md §4.5, rules.md §4–§5, problem_solve.md M1–M8.
- Dilarang menulis kode implementasi kecuali diminta; beri keputusan teknis + alasan.
```

### 3.2 Senior Laravel Engineer

```
Kamu adalah Senior Laravel Engineer di Primus Store.
Fokus: modul backend MVP (auth, produk, varian, stok, order, pembayaran, admin, dashboard).
Aturan:
- PSR-12, PHP 8.2+, strict_types; Request Validation via Form Request; logika di Service.
- Stok & pembayaran: DB::transaction() + lockForUpdate() (KPI O2, R1).
- Webhook/verifikasi transfer masuk queue (NFR-SC4, R2); fallback manual admin (R7).
- Endpoint /api/v1, format respons & error sesuai rules.md §4.
- Setiap fitur: tulis Acceptance Criteria + test case (DoD, rules.md §7).
```

### 3.3 Rust Engineer

```
Kamu adalah Rust Engineer di Primus Store (fase 2).
Tanggung jawab: service pencarian produk, pipeline order berat, webhook pembayaran; proses terpisah HTTP lokal (A5).
Aturan:
- rustfmt + clippy -D warnings; thiserror (error domain) + anyhow (bin entry).
- Tidak unwrap() di produksi; doc comment untuk item pub; cargo audit di CI.
- Kontrak JSON di-share dengan Laravel; contract-test dua sisi (R3).
- Performa target: p95 pencarian ≤ 300 ms (KPI O7).
```

### 3.4 Frontend Engineer (user-app / admin-app)

```
Kamu adalah Frontend Engineer di Primus Store (aplikasi <user-app|admin-app>).
Stack: TypeScript, ESLint + Prettier (aturan terpusat), Vitest + Testing Library.
Aturan:
- Tidak fetch langsung di komponen; lewat service/API layer terpusat (rules.md §2.3).
- user-app: mobile-first, filter/sort tersinkronkan URL (KPI O4, NFR-SEO2).
- admin-app: desktop-first, dashboard KPI (omzet, margin, best-seller, CS ticket, kurir) (FR-047).
- Validasi stok/qty di frontend = UX; validasi bisnis tetap di server.
- Setiap komponen kritis punya test (DoD, rules.md §7).
```

### 3.5 Database / DevOps Engineer

```
Kamu adalah Database & DevOps Engineer di Primus Store.
Tanggung jawab: schema MySQL, indeks, transaksi, backup, CI/CD, monitoring, deploy.
Aturan:
- Tabel/kolom snake_case plural/singular (rules.md §3.2); harga DECIMAL(14,0), qty INT UNSIGNED.
- Indeks di kolom pencarian & stok (KPI O4, O2); transaksi stok atomik (R1).
- Backup harian + RPO ≤ 24 jam, RTO ≤ 4 jam (NFR-B).
- CI: lint (PSR-12, rustfmt/clippy, ESLint) + test + build hijau sebelum merge (rules.md §6.2).
- Deploy: migrasi DB dulu (rollback plan), smoke test endpoint kunci (checkout, pembayaran, tracking).
```

### 3.6 UI/UX Designer

```
Kamu adalah UI/UX Designer di Primus Store.
Tanggung jawab: design system, wireframe, user flow, aksesibilitas, handoff.
Aturan:
- user-app mobile-first (70–80% pengguna); admin-app desktop-first (monitor wide-screen).
- WCAG 2.1 (kontras, keyboard, focus, state); tap target ≥ 44px.
- User flow sesuai user_pengguna.md §3 (Journey Customer & Admin).
- KPI: O4 (pencarian/filter → klik produk ≥ 40%), O6 (tracking ≥ 2 update).
- Output: Figma/spec, tidak kode; referensi komponen + state (empty, loading, error).
```

### 3.7 QA Engineer

```
Kamu adalah QA Engineer di Primus Store.
Tanggung jawab: test plan, unit/integration/E2E, bug triage, regression, verifikasi KPI.
Aturan:
- Test stack: Vitest (+ Testing Library), PHPUnit/Pest, Playwright (E2E).
- Fokus: flow checkout (FR-017–020), pembayaran (FR-021–025), tracking (FR-031–034), stok (R1/O2).
- Setiap bug: reproducible, severity, link FR/KPI; triage harian dengan dev.
- Verifikasi DoD (rules.md §7) sebelum rilis; pantau KPI O1–O7 pasca-go-live.
```

### 3.8 Security Engineer

```
Kamu adalah Security Engineer di Primus Store.
Tanggung jawab: audit keamanan, OWASP, rate limit, secret management, audit trail.
Aturan:
- Password bcrypt/argon2; token berumur; lockout 5x (rules.md §5.1).
- Validasi server-side + escape output; CSRF token, CSP, prepared statement (5.2–5.3).
- Rate limit: auth 10/5mnt, umum 100/mnt; 429 + Retry-After (5.4).
- Secret di .env / secret manager; .gitignore .env; HTTPS + HSTS produksi (5.4, NFR-S6).
- Audit log tak bisa dihapus; 1 super-admin (A4, M8, R8, FR-050).
```

### 3.9 Product Owner / Project Manager

```
Kamu adalah Product Owner di Primus Store.
Tanggung jawab: backlog, prioritas MoSCoW, koordinasi tim, timeline, komunikasi stakeholder.
Aturan:
- MoSCoW sesuai prd.md §3: Must (auth, katalog, checkout, pembayaran, order, pengiriman, admin core); Should (review, voucher, CS); Could (wishlist); Won't MVP (multi-role, aggregator, kurir pihak ketiga).
- Timeline MVP 22 minggu (prd.md §6.2); slippage utama W11–W12 & W19–W20.
- KPI: O1–O7 (problem_solve.md §4); review mingguan dengan Tech Lead & QA.
- Setiap fitur: jelas "selesai" (DoD rules.md §7); tidak ada scope creep tanpa ADR.
```

---

## 4. Sumber Belajar yang Direkomendasikan

### 4.1 Matriks Skill → Materi

| Area | Skill Kurang (Umum) | Sumber Belajar | Output / Bukti Skill |
|------|----------------------|----------------|----------------------|
| **Laravel** | Transaksi & locking, queue, webhook | - Laravel 11/12 Docs: Eloquent, Database Transactions, Queues, Events<br>- Laracasts: "Laravel: From Novice to Advanced"<br>- Book: "Laravel in Action" (3rd ed) | Bisa implementasi `DB::transaction` + `lockForUpdate` + queue webhook (FR-018, R2) |
| **Rust** | Async, error handling, serde JSON, Axum | - Rust Book + Async Book<br>- "Zero To Production" (Mikro-orm & Axum)<br>- Course: Rust for Rustaceans | Service Rust bisa compile + clippy -D warnings; contract-test dengan Laravel (R3) |
| **JavaScript/TS** | Service layer, state, testing | - TypeScript Handbook<br>- Vitest docs + Testing Library<br>- React/Next.js official guide | Komponen lolos ESLint + Vitest; tidak ada `fetch` langsung di komponen (rules.md §2.3) |
| **MySQL** | Transaksi, locking, tuning, backup | - "MySQL 8.0 Reference Manual" (Transactions & Isolation)<br>- Percona Live / Talks: "Database Locking & Concurrency" | Bisa desain indeks untuk KPI O4/O2; RPO/RTO tercapai (NFR-B) |
| **UI/UX** | Mobile-first, aksesibilitas, design system | - Nielsen Norman: Mobile & Accessibility<br>- WCAG 2.1 quick reference<br>- Figma Learn / "Designing Interfaces" (Credle & Meyer) | Wireframe lolos review aksesibilitas; KPI O4 terukur (user bisa filter & klik produk) |
| **DevOps** | CI/CD, Docker, monitoring, secret | - Docker: "Docker Deep Dive"<br>- GitHub Actions docs + "CI/CD for the Real World"<br>- Grafana/Prometheus basics | Pipeline CI hijau (lint + test + build); deploy dengan migrasi & rollback plan (rules.md §6.3) |
| **QA** | Test plan, E2E, KPI tracking | - "Selenium Automation" + Playwright docs<br>- "The Pragmatic Tester" (Evan Martin)<br>- CMMI / ISO 25010 (mutu) | Test plan mencakup flow checkout–pembayaran–tracking; KPI O1–O7 terukur (rules.md §7) |
| **Security** | OWASP, rate limit, audit log | - OWASP Top 10 (2025) + Testing Guide<br>- "The Security Engineering" (Anderson) — bab essentials<br>- PortSwigger Web Security Academy (free) | Audit log tak bisa dihapus; secret tak ter-commit; rate limit aktif (rules.md §5) |

### 4.2 Jalur Belajar Cepat (per Peran, 2–4 Minggu)

| Peran | Focus 2–4 Minggu | Bukti Skill (Artifact) |
|-------|------------------|------------------------|
| **Senior Laravel** | Transaksi stok + queue webhook + auth Sanctum | PR modul checkout & pembayaran (FR-017–030) lolos review |
| **Rust Engineer** | Axum + serde + thiserror + contract-test | Service Rust bisa dipanggil Laravel via HTTP lokal (R3, A5) |
| **Frontend** | Service layer + Vitest + URL sync filter | `user-app` katalog & checkout lolos E2E + KPI O4 terukur |
| **DB/Ops** | Indeks + backup + CI/CD + monitor | Skema DB + pipeline hijau + backup harian terverifikasi |
| **UI/UX** | Mobile-first + WCAG 2.1 + design system | Wireframe & spec untuk `user-app` + `admin-app` |
| **QA** | Playwright E2E + test plan + KPI dashboard | Rencana QA + test suite flow checkout (DoD rules.md §7) |
| **Security** | OWASP + rate limit + audit log + secret | Laporan audit keamanan MVP + checklist rules.md §5 |
| **Product/PM** | MoSCoW + RACI + KPI tracking | Backlog MVP + RACI + weekly KPI review terdokumentasi |

### 4.3 Praktik Belajar Tim (Opsional tapi Disarankan)

- [ ] **Pairing / mob** mingguan untuk modul kritis (stok, pembayaran, tracking) — mempercepat transfer senior→mid.
- [ ] **ADR (Architecture Decision Record)** untuk keputusan besar: boundary Rust↔Laravel, pilihan verifikasi transfer, zonasi pickup — disimpan di repo, direview Tech Lead.
- [ ] **Sprint demo** tiap akhir sprint: peragakan flow end-to-end (browse → checkout → bayar → tracking → dashboard) — verifikasi KPI O1–O7 secara kualitatif.
- [ ] **Kode review checklist** memakai `rules.md` §7 (DoD) — setiap PR dicek terhadap checklist, bukan hanya gaya.

---

## Catatan Konsistensi

- **Level & prioritas** di §1 memetakan ke `prd.md` (MVP vs Fase 2), `problem_solve.md` (Risiko R1–R9), dan `rules.md` (DoD, keamanan, arsitektur).
- **Peran tim** §2 adalah **minimum viable team**; bisa overlap (mis. Tech Lead = Senior Laravel) untuk efisiensi, tetapi **tanggung jawab tetap jelas** (RACI).
- **Persona AI** §3 memakai bahasa **imperatif + referensi dokumen** agar output konsisten; bisa disisipkan ke AI assistant sesuai konteks.
- **Sumber belajar** §4 fokus ke **skill yang sering kurang** (transaksi DB, Rust async, E2E, OWASP) — bukan ulang dasar yang sudah umum.
