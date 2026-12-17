# PRD — Primus Store (MVP)

> **Product Requirements Document**. Konsisten dengan `problem_solve.md` & `user_pengguna.md`. Keputusan kunci: **QRIS statis (manual), verifikasi transfer via API, wajib akun, 1 super-admin, 1 pembayaran + 1 pengiriman per order, kurir internal Primus Send, zona pickup sederhana, MVP Laravel dulu → Rust fase 2.**

---

## 1. Ringkasan Produk, Visi, Sasaran

### 1.1 Ringkasan Produk
Primus Store adalah platform e-commerce web (2 aplikasi: `user-app` untuk pembeli, `admin-app` untuk pengelola) yang menjual mainan anak bertema **mechanical puzzle & brain teaser** (speedcube, burr-wood, gear puzzle, wooden mechanical set). Sistem mendukung katalog ber-varian (level kesulitan, bahan, aksesori), checkout dengan **3 metode pembayaran (QRIS statis, transfer, COD)** + **kurir internal Primus Send**, serta panel admin untuk kelola produk, stok, order, pembayaran, dan analitik. Bahasa antarmuka: **Indonesia**; mata uang: **Rupiah (bulat)**.

### 1.2 Visi
Menjadi e-commerce utama untuk komunitas puzzle mekanik & brain teaser di Indonesia, dengan **proses belanja tanpa CS (KPI O1 ≥ 80%)**, **tanpa over-sell (KPI O2 ≤ 1%)**, dan **keputusan operasional berbasis data (M7)**.

### 1.3 Sasaran
| Sasaran | Target (3 bln MVP) | Referensi |
|---------|--------------------|-----------|
| Order selesai tanpa CS | ≥ 80% | KPI O1 |
| Order dibatalkan karena stok | ≤ 1% | KPI O2 |
| Waktu order → "lunas" | QRIS < 5 mnt; Transfer < 30 mnt; COD saat diterima | KPI O3 |
| Pengguna yang pakai pencarian/filter → klik produk | ≥ 40% | KPI O4 |
| Order baru → siap-pickup | ≤ 15 mnt | KPI O5 |
| Order dengan ≥ 2 update tracking | ≥ 95% | KPI O6 |
| Uptime; p95 latensi pencarian | ≥ 99%; ≤ 300 ms | KPI O7 |
| Repeat purchase 90 hari | +15% QoQ | KPI Bisnis |

---

## 2. Ruang Lingkup

### 2.1 In-Scope (MVP)
**Sisi `user-app` (Customer)**
- Autentikasi: register, login (email + password), logout, pemulihan kata sandi. Akun **wajib** untuk checkout (A6).
- Katalog: daftar kategori, daftar produk, halaman produk dengan varian (level, bahan, aksesori), stok real-time per-SKU.
- Pencarian & filter: keyword, kategori, level kesulitan, bahan, rentang harga, ketersediaan stok.
- Keranjang: tambah/hapus/ubah qty dengan validasi stok (M6).
- Checkout: 1 metode pembayaran (QRIS/transfer/COD) + 1 pengiriman (Primus Send) per order (A2). Zona pickup sederhana (A3).
- Pembayaran: QRIS statis (scan manual, admin *mark* lunas), transfer (verifikasi via API bank/verificator, hook manual bila gagal), COD (lunas saat diterima).
- Tracking: lacak status Primus Send (siap-pickup → di-kurir → di-kirim → diterima) dengan log update (KPI O6).
- Alamat pengiriman: CRUD alamat (nama, kontak, alamat, zona).
- Review: rating & ulasan per produk (customer yang sudah beli).
- Promo/Voucher: terapkan kode voucher di keranjang/checkout.
- Wishlist & riwayat order.
- CS ticket: buat & pantau tiket.
- Profil: data pribadi, kelola alamat.

**Sisi `admin-app` (Super-Admin)**
- Autentikasi admin (1 super-admin, A4) + audit trail (M8).
- Manajemen produk: CRUD produk, varian, SKU, kategori, tag (level, bahan).
- Manajemen stok & harga: update stok per-SKU (transaksi DB, KPI O2), diskon terpusat.
- Manajemen order: proses order baru (KPI O5), verifikasi pembayaran (QRIS statis *mark* lunas; transfer via API; COD saat diterima), batalkan/kembalikan order.
- Pengiriman: kelola kurir Primus Send, update tracking (KPI O6), zona pickup (A3).
- Alamat pengiriman (read-only untuk CS).
- Review: moderasi rating & ulasan.
- Promo/Voucher: CRUD voucher & aturan.
- Laporan & dashboard: omzet, margin, best-seller, status order, CS ticket, performa kurir, audit log (M7, M8).
- Pengaturan: profil toko, QRIS statis, zona pickup.

**Backend**
- API REST Laravel (auth, produk, kategori, keranjang, order, admin) — MVP penuh.
- Service Rust **tidak wajib** di MVP; menyusul fase 2 tanpa mengubah kontrak API (R3).
- Verifikasi transfer via API bank/verificator pihak ketiga (mis. RCON) — hook admin bila gagal (R7).
- 1 database MySQL.

### 2.2 Out-of-Scope (MVP)
- Role tambahan (CS, Finance, multi-admin) — fase 2.
- Aggregator pembayaran dinamis (Midtrans/Xendit) — QRIS statis hanya.
- Integrasi kurir pihak ketiga — hanya Primus Send internal.
- Aplikasi mobile & POS — web only.
- Multi-tenant / multi-currency / multi-bahasa — Indonesia & Rupiah fixed.
- Multi-pembayaran & multi-pengiriman per order — 1+1 (A2).
- Geo-fine-grained pickup — zona pickup sederhana (A3).
- Service Rust (pencarian, pipeline order berat, webhook pembayaran) — fase 2.
- Marketplace / seller pihak ketiga — toko tunggal.
- Email marketing otomatis, SMS OTP, notifikasi push — fase 2.
- Live chat CS — CS ticket hanya.

### 2.3 Fase MVP vs Fase Lanjut

| Aspek | MVP (Fase 1) | Fase 2+ |
|-------|--------------|---------|
| Backend | Laravel full (auth, produk, order, admin) | + Service Rust (pencarian, pipeline order, webhook) |
| Role | 1 super-admin + customer | Multi-role (CS, Finance, operator) |
| Pembayaran | QRIS statis + transfer(API) + COD | Aggregator dinamis, multi-pembayaran |
| Kurir | Primus Send internal, zona pickup sederhana | Integrasi kurir pihak ketiga, geo-fine-grained |
| Katalog | CRUD produk–varian–SKU, stok per-SKU | Marketplace / seller pihak ketiga |
| Pencarian | Endpoint Laravel + indeks DB | Service Rust terdedikasi (KPI O4 lebih tajam) |
| CS | CS ticket | Live chat, auto-reply |
| Multi | 1 DB MySQL, Indonesia, Rupiah | Multi-tenant, multi-currency, multi-bahasa |
| Marketing | Voucher sederhana | Email/SMS otomatis, notifikasi push |

---

## 3. Functional Requirements per Modul

> **Prioritas MoSCoW**: M = Must, S = Should, C = Could, W = Won't (MVP). Setiap FR punya **Acceptance Criteria (AC)** yang terukur.

### 3.1 Modul: Auth

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-001 | Customer register dengan email + password + nama | M | (1) Email unik (valid format). (2) Password ≥ 8 char, 1 huruf + 1 angka. (3) Data disimpan terenkripsi (bcrypt). (4) Sukses → auto-login, redirect ke halaman awal. (5) Gagal → pesan error jelas, tanpa bocor data. |
| FR-002 | Customer login / logout | M | (1) Login dengan email + password. (2) Sukses → token valid (berumur). (3) Gagal → pesan generik "email/password salah". (4) Logout membatalkan token. |
| FR-003 | Pemulihan kata sandi (reset via email) | S | (1) Link reset (berumur, satu kali pakai). (2) Setelah reset, password lama tidak berlaku. (3) Login lama dicabut. |
| FR-004 | Login admin (super-admin) | M | (1) Separasi penuh dari auth customer (endpoint & role berbeda). (2) 1 akun super-admin (A4). (3) Audit log mencatat login. (4) Gagal 5x → lock 15 mnt. |
| FR-005 | Akun wajib untuk checkout | M | (1) Tambah ke keranjang bisa tanpa login; **checkout wajib login**. (2) Jika belum login saat checkout → redirect ke login + simpan intent. |

### 3.2 Modul: Katalog

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-006 | CRUD produk (admin) | M | (1) Field wajib: nama, deskripsi, harga (Rp bulat, A1), berat, kategori, gambar ≥ 1. (2) Validasi input. (3) Audit log tercatat. (4) Status: aktif/nonaktif. |
| FR-007 | CRUD varian produk (level, bahan, aksesori) | M | (1) 1 SKU = 1 kombinasi varian (A8). (2) Varian punya harga & stok sendiri. (3) Hapus varian dengan SKU yang ter-order → tolak, harus nonaktifkan. |
| FR-008 | CRUD kategori & tag | M | (1) Hierarki kategori maksimal 2 level. (2) Tag bebas (level kesulitan, bahan). (3) Hapus kategori dengan produk → tolak. |
| FR-009 | Halaman produk (customer) menampilkan varian, stok, harga | M | (1) Tampilkan semua varian aktif. (2) Stok real-time per-SKU. (3) Harga & diskon dalam Rupiah bulat. (4) Produk nonaktif → 404 atau "tidak tersedia". |
| FR-010 | Daftar produk (katalog) dengan paginasi | M | (1) Default 12–24 item/halaman. (2) Urutkan: terbaru, harga ↑/↓, popular. (3) Filter & sort tersinkronkan di URL (shareable). |

### 3.3 Modul: Pencarian

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-011 | Pencarian keyword (nama, deskripsi, tag) | M | (1) Hasil relevan dalam < 1 detik. (2) Toleransi typo ringan. (3) Highlight keyword. (4) Kosong → usulan populer. |
| FR-012 | Filter: kategori, level kesulitan, bahan, rentang harga, stok tersedia | M | (1) Kombinasi filter AND. (2) Hasil update tanpa reload penuh. (3) Reset filter 1 klik. (4) Filter tersinkronkan di URL (KPI O4). |
| FR-013 | Urutan hasil pencarian (relevansi) | S | (1) Default: relevansi, then popularitas. (2) Bisa diurutkan harga/terbaru. (3) Service Rust menyusul tanpa ubah kontrak (M2). |

### 3.4 Modul: Keranjang

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-014 | Tambah item (varian) ke keranjang | M | (1) Qty default 1. (2) Qty > stok → tolak, pesan jelas. (3) Varian yang sama → qty dijumlahkan. (4) Keranjang persisten per-akun (tanpa login: per-sesi). |
| FR-015 | Ubah qty di keranjang | M | (1) Validasi stok (qty ≤ stok). (2) Qty ≤ 0 → hapus. (3) Hapus item. (4) Total otomatis update. |
| FR-016 | Tahan keranjang (wishlist / simpan) | C | (1) Simpan untuk nanti. (2) Stok yang berubah → tandai. |

### 3.5 Modul: Checkout

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-017 | Checkout terstandar: konfirmasi item, alamat, pengiriman, pembayaran | M | (1) Akun login. (2) 1 pengiriman + 1 pembayaran per order (A2). (3) Validasi alamat & zona pickup (A3). (4) Ringkasan total (subtotal, ongkir, diskon, pajak bila ada, total). |
| FR-018 | Buat order atomik dengan stok-lock | M | (1) Stok per-SKU di-lock di transaksi DB saat order dibuat. (2) Gagal (stok habis) → rollback, pesan jelas (KPI O2). (3) Order id unik & persisten. (4) Total di-kunci saat dibuat. |
| FR-019 | Validasi stok saat checkout (perubahan stok) | M | (1) Stok turun di tengah checkout → order tetap valid sampai submit; bila stok habis saat submit → tolak, tawarkan pilih ulang (KPI O2). |
| FR-020 | Batalkan order (customer, sebelum diproses) | S | (1) Hanya sebelum status "diproses". (2) Stok dikembalikan. (3) Audit log. |

### 3.6 Modul: Pembayaran

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-021 | Bayar via QRIS statis | M | (1) Tampilkan QRIS statis toko + nominal (Rp bulat). (2) Status: "menunggu scan". (3) Admin *mark* lunas → status "lunas" (KPI O3 < 5 mnt). |
| FR-022 | Bayar via transfer (verifikasi API) | M | (1) Tampilkan rekening + instruksi. (2) Verifikasi via API bank/verificator (hook); sukses → "lunas" otomatis (KPI O3 < 30 mnt). (3) API gagal → fallback admin manual (R7). |
| FR-023 | Bayar via COD | M | (1) Status "lunas" hanya saat kurir menerima pembayaran (KPI O3 saat diterima). (2) Zona COD tercatat (A3). |
| FR-024 | Status pembayaran terpusat | M | (1) Status: `pending`, `paid`, `refunded`, `cancelled`. (2) Timestamp `paid_at` tercatat (KPI O3). (3) Perubahan status via audit log. |
| FR-025 | Refund (admin) | S | (1) Alasan wajib. (2) Stok dikembalikan. (3) Audit log. (4) Notifikasi ke customer. |

### 3.7 Modul: Order

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-026 | Status order terpusat | M | (1) Status: `new`, `processing`, `ready`, `shipped`, `delivered`, `cancelled`, `refunded`. (2) Transisi sah hanya antar status berurutan. (3) Timestamp tiap transisi. |
| FR-027 | Detail order (customer & admin) | M | (1) Item (varian, qty, harga), subtotal, ongkir, diskon, total, pembayaran, pengiriman, alamat, riwayat status. |
| FR-028 | Riwayat order (customer) | M | (1) Semua order customer (urutan terbaru). (2) Filter status. (3) Lacak order individual. |
| FR-029 | Order baru → siap-pickup ≤ 15 mnt (SLA) | M | (1) Timer SLA di dashboard admin (KPI O5). (2) Order lewat SLA → tandai "telat" + notifikasi admin. |
| FR-030 | Pembatalan order (admin) | S | (1) Alasan wajib (stok, pelanggan, sistem). (2) Stok dikembalikan (KPI O2). (3) Refund sesuai kebijakan. |

### 3.8 Modul: Pengiriman

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-031 | Tracking Primus Send (internal) | M | (1) Status: `ready` → `picked` → `in_transit` → `delivered`. (2) Log update tiap transisi (KPI O6: ≥ 2 update per order). (3) Customer lihat timeline. |
| FR-032 | Kelola kurir & zona pickup | M | (1) Daftar kurir (nama, wilayah). (2) Zona pickup sederhana (A3) → ongkir per zona. (3) Area COD tercatat. |
| FR-033 | Perhitungan ongkir per zona | M | (1) Ongkir = f(zona, berat, jenis). (2) Tampil di checkout sebelum submit. (3) Zona tak dikenal → tolak checkout, ajukan CS. |
| FR-034 | Update tracking oleh admin/kurir | M | (1) Update via admin-app (kurir internal). (2) Timestamp tercatat. (3) Audit log. |

### 3.9 Modul: Alamat Pengiriman

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-035 | CRUD alamat pengiriman (customer) | M | (1) Field: penerima, kontak, alamat, kota, zona. (2) Alamat default. (3) Hapus alamat yang ter-order → tolak, hanya nonaktifkan. |
| FR-036 | Pilih alamat di checkout | M | (1) Pilih dari daftar. (2) Validasi zona tersedia. (3) Alamat tak valid → tolak checkout. |

### 3.10 Modul: Review

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-037 | Customer beri rating & ulasan (produk yang sudah dibeli) | S | (1) Hanya customer dengan order `delivered` untuk varian tsb. (2) Rating 1–5 + teks opsional. (3) 1 review per varian per customer. |
| FR-038 | Tampilkan review di halaman produk | S | (1) Rata-rata rating + distribusi. (2) Urutan terbaru / rating tinggi. (3) Moderasi admin (hapus / sembunyikan). |

### 3.11 Modul: Promo/Voucher

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-039 | CRUD voucher (admin) | M | (1) Tipe: persentase / nominal tetap / free-ongkir. (2) Aturan: min. belanja, min. item, kategori, periode, batas pakai. (3) Kode unik. |
| FR-040 | Terapkan voucher di keranjang/checkout (customer) | M | (1) Validasi aturan voucher. (2) Diskon tercatat di total. (3) Voucher tidak valid → pesan jelas. (4) 1 voucher per order (A2). |

### 3.12 Modul: Manajemen Produk (Admin)

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-041 | CRUD produk, varian, SKU, kategori, tag (admin) | M | (1) Validasi input lengkap. (2) Hapus SKU ter-order → tolak (nonaktifkan). (3) Audit log tiap perubahan (M8). (4) Batch update harga/stok. |
| FR-042 | Update stok per-SKU dengan transaksi DB | M | (1) `SELECT ... FOR UPDATE` saat ubah (KPI O2). (2) Gagal transaksi → rollback. (3) Log perubahan stok. |

### 3.13 Modul: Manajemen Order (Admin)

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-043 | Daftar & filter order (admin) | M | (1) Filter status, tanggal, pembayaran, pengiriman. (2) Urutan terbaru. (3) Aksi cepat: verifikasi bayar, update tracking, batalkan. |
| FR-044 | Verifikasi pembayaran (QRIS statis mark lunas; transfer API; COD saat diterima) | M | (1) QRIS: admin *mark* lunas (KPI O3 < 5 mnt). (2) Transfer: API otomatis; gagal → manual (R7). (3) COD: lunas saat kurir terima. (4) Audit log. |
| FR-045 | Proses order (new → processing → ready) | M | (1) Validasi stok saat proses (KPI O2). (2) Timer SLA 15 mnt (KPI O5). (3) Aksi: ready, batalkan, kembalikan. |
| FR-046 | Kelola CS ticket (admin) | S | (1) Daftar & detail ticket. (2) Respon & tutup. (3) SLA respon (KPI O1). (4) Audit log. |

### 3.14 Modul: Laporan & Dashboard (Admin)

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-047 | Dashboard utama (omzet, margin, best-seller, status order, CS, kurir) | M | (1) Kartu KPI (omzet hari/bulan, order, margin). (2) Chart best-seller. (3) Tabel order berdasar status. (4) Filter periode. |
| FR-048 | Laporan omzet & margin per periode | M | (1) Harian / mingguan / bulanan. (2) Export CSV. (3) Margin per produk (harga – HPP bila ada). |
| FR-049 | Laporan stok & performa kurir | S | (1) Stok rendah per-SKU. (2) Performa kurir (order diantar, rata-rata waktu). |
| FR-050 | Audit log (siapa, apa, kapan) | M | (1) Catat CRUD produk, order, pembayaran, voucher, setting. (2) Filter per modul & periode. (3) Tak bisa dihapus (M8, R8). |

### 3.15 Modul: Pengaturan

| ID | Requirement | Prioritas | Acceptance Criteria |
|----|-------------|-----------|---------------------|
| FR-051 | Profil toko (nama, logo, kontak) | M | (1) Tampil di `user-app` & invoice. (2) Validasi input. |
| FR-052 | Kelola QRIS statis (upload gambar, nominal template) | M | (1) Upload gambar QRIS. (2) Template nominal (Rp bulat). (3) Tampil di halaman checkout (FR-021). |
| FR-053 | Kelola zona pickup & ongkir | M | (1) CRUD zona + tarif. (2) Area COD tercatat (A3). (3) Validasi zona saat checkout (FR-036). |
| FR-054 | Kelola akun admin (1 super-admin) | S | (1) Ganti password. (2) (Fase 2: multi-role, out-of-scope MVP.) |

---

## 4. Non-Functional Requirements

### 4.1 Performa
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-P1 | Waktu respons API (p95) | ≤ 300 ms untuk pencarian/list; ≤ 500 ms untuk mutasi (KPI O7) |
| NFR-P2 | Waktu render halaman `user-app` (mobile, 4G) | FCP ≤ 2 s; LCP ≤ 2.5 s |
| NFR-P3 | Uptime MVP | ≥ 99% (KPI O7) |
| NFR-P4 | Konsumsi memori service Rust (fase 2) | ≤ 256 MB per proses |

### 4.2 Keamanan
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-S1 | Autentikasi | Email + password (bcrypt/argon2); token berumur; pembatasan percobaan login |
| NFR-S2 | Autorisasi | Role-based (customer/admin); endpoint terpisah; admin tak bisa akses `user-app` write |
| NFR-S3 | Audit trail | Semua mutasi penting (produk, order, pembayaran, voucher, setting) tercatat tak bisa dihapus (M8, R8) |
| NFR-S4 | Data sensitif | Hash password; token terenkripsi; data customer (alamat, kontak) tidak terekspos ke pihak ketiga |
| NFR-S5 | OWASP Top 10 | Mitigasi XSS, CSRF, SQLi, injection; input validation di server |
| NFR-S6 | HTTPS | Wajib di produksi; HSTS; certificate valid |

### 4.3 Skalabilitas
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-SC1 | Kontrak API stabil | Frontend tak berubah saat service Rust menyusul (R3, A5) |
| NFR-SC2 | Horizontal scale | API stateless; session/token di DB/Redis |
| NFR-SC3 | DB indexing | Indeks di kolom pencarian (kategori, level, bahan, harga, stok) untuk KPI O4 |
| NFR-SC4 | Antrean | Webhook pembayaran & verifikasi via queue (retry, R2) |

### 4.4 SEO & Konten
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-SEO1 | Metadata per halaman produk | Title, description, Open Graph |
| NFR-SEO2 | URL bersih & shareable | Filter/sort tersinkronkan di URL (FR-010, FR-012) |
| NFR-SEO3 | Sitemap & robots.txt | Sitemap dinamis; robots.txt standar |
| NFR-SEO4 | Mobile-first | Responsif; Lighthouse SEO ≥ 90 |

### 4.5 Backup & Keandalan
| ID | Requirement | Target |
|----|-------------|--------|
| NFR-B1 | Backup DB | Harian (incremental) + mingguan (full); retensi 30 hari |
| NFR-B2 | RPO / RTO | RPO ≤ 24 jam; RTO ≤ 4 jam |
| NFR-B3 | Monitor & alerting | Uptime, error rate, latency (KPI O7); alert via channel internal |
| NFR-B4 | Logging terpusat | Log API & admin terpusat; retensi 90 hari |

---

## 5. Integrasi Pihak Ketiga

| Integrasi | Kegunaan | Status MVP | Keterangan / Risiko |
|-----------|----------|------------|---------------------|
| **QRIS statis (internal)** | Pembayaran scan & tagih manual | ✅ In-scope (FR-021, FR-052) | Tanpa aggregator; admin *mark* lunas |
| **API bank / verificator (mis. RCON)** | Verifikasi transfer otomatis | ⚠️ Hook (fallback manual) | Biaya API & setup (R7); MVP pakai hook + admin manual bila gagal |
| **Kode Voucher (internal)** | Diskon / promo | ✅ In-scope (FR-039, FR-040) | Tanpa integrasi e-commerce pihak ketiga |
| **Primus Send (kurir internal)** | Pengiriman & tracking | ✅ In-scope (FR-031–034) | Tanpa kurir pihak ketiga di MVP |
| **Zona pickup sederhana (internal)** | Ongkir per zona, area COD | ✅ In-scope (FR-032, FR-033, FR-053) | Tanpa geo-fine-grained (A3) |
| **Google Maps** | Visualisasi zona / alamat | ❌ Out-of-scope MVP | Fase 2 (bila zona perlu peta) |
| **Email (SMTP / SES)** | Reset password, notifikasi | ⚠️ Parsial | Reset password (FR-003) wajib; notifikasi otomatis fase 2 |
| **WhatsApp (WA)** | CS / notifikasi | ❌ Out-of-scope MVP | CS ticket internal; WA fase 2 |
| **SMS OTP** | Verifikasi nomor | ❌ Out-of-scope MVP | Fase 2 |
| **Aggregator dinamis (Midtrans/Xendit)** | QRIS dinamis, multi-pembayaran | ❌ Out-of-scope MVP | QRIS statis hanya |

> Catatan: MVP fokus ke **aliran internal + 1 hook API bank/verificator** untuk transfer; integrasi lain ditunda ke fase 2 (lihat §2.3).

---

## 6. Metrik Keberhasilan & Timeline Tingkat Tinggi

### 6.1 Metrik Keberhasilan
Mengacu ke KPI `problem_solve.md` §4 & `user_pengguna.md` §3:

| KPI | Target | Cara Ukur |
|-----|--------|-----------|
| O1 | Order selesai tanpa CS ≥ 80% | `order.status=delivered` tanpa `cs_ticket_id` |
| O2 | Order dibatalkan karena stok ≤ 1% | `order.cancellation_reason=stok` |
| O3 | Waktu order → "lunas": QRIS < 5 mnt; Transfer < 30 mnt; COD saat diterima | `payment.paid_at - created_at` |
| O4 | Pengguna yang pakai pencarian/filter → klik produk ≥ 40% | Analytics `user-app` |
| O5 | Order baru → siap-pickup ≤ 15 mnt | `order.status=ready - created_at` |
| O6 | Order dengan ≥ 2 update tracking ≥ 95% | `shipping_updates.count ≥ 2` |
| O7 | Uptime ≥ 99%; p95 pencarian ≤ 300 ms | Monitoring endpoint |
| Bisnis | Repeat purchase 90 hari +15% QoQ; revenue per order naik | Analitik transaksi |

### 6.2 Timeline Tingkat Tinggi (3 Bulan MVP)

| Minggu | Fase | Milestone | Deliverable Utama |
|--------|------|-----------|-------------------|
| **W1–W2** | Setup & Fondasi | Arsitektur, DB schema, CI/CD | Repository, skema MySQL, konfigurasi Laravel & admin-app/user-app skeleton, pipeline CI |
| **W3–W4** | Auth & Profil | Autentikasi customer & admin | FR-001–005, FR-054, profil & alamat (FR-035–036) |
| **W5–W6** | Katalog & Produk | CRUD produk, varian, SKU, kategori | FR-006–010, FR-041–042 |
| **W7–W8** | Pencarian & Filter | Keyword, filter, URL sync | FR-011–013 (endpoint Laravel + indeks DB) |
| **W9–W10** | Keranjang & Checkout | Keranjang, checkout, stok-lock | FR-014–020 |
| **W11–W12** | Pembayaran & Order | QRIS statis, transfer(API), COD, status order | FR-021–030, hook RCON (fallback manual) |
| **W13–W14** | Pengiriman & Tracking | Primus Send, zona pickup, update tracking | FR-031–034 |
| **W15–W16** | Review, Voucher, CS | Rating, voucher, CS ticket | FR-037–040, FR-046 |
| **W17–W18** | Dashboard, Laporan, Pengaturan, Audit | KPI, omzet, stok, kurir, audit log | FR-047–053 |
| **W19–W20** | Hardening & QA | Uji end-to-end, keamanan, performa, backup | NFR (P, S, SC, B), RPO/RTO |
| **W21–W22** | UAT & Go-Live | Penerimaan, peluncuran MVP | UAT sign-off, deployment produksi, monitoring (KPI O7) |
| **W23+ (Fase 2)** | Rust Service | Pencarian terdedikasi, pipeline order berat, webhook pembayaran | Tanpa ubah kontrak API (R3, A5) |

> **Catatan**: Timeline mengasumsikan tim kecil (backend Laravel, frontend 2 aplikasi, QA). Slippage utama diantisipasi di W11–W12 (hook pembayaran) dan W19–W20 (hardening). Service Rust (W23+) **tidak memblokir** go-live MVP.

---

## Catatan Konsistensi

- **Keputusan kunci** sudah masuk: QRIS statis, transfer via API, wajib akun, 1 super-admin, 1 pembayaran + 1 pengiriman (A2), zona pickup sederhana (A3), kurir internal, MVP Laravel dulu (R3, A5).
- **Prioritas MoSCoW**: semua modul inti (auth, katalog, checkout, pembayaran, order, pengiriman) = **Must**; review/voucher/CS = **Should/Could**; multi-role & aggregator = **Won't (MVP)** (fase 2).
- **FR merujuk ke M# (masalah) & O# (KPI)** `problem_solve.md`, serta user stories U# `user_pengguna.md` (mis. U6 ↔ FR-021, U19 ↔ FR-044).
- **NFR** selaras dengan KPI O7 (uptime, p95) dan R2, R5, R7, R8 (webhook queue, audit trail, fallback API bank, keamanan).
- **Integrasi pihak ketiga** di MVP terbatas ke hook API bank/verificator & QRIS statis; Google Maps, WA, SMS, aggregator = out-of-scope (fase 2).
