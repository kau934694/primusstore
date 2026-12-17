# Pengguna & Role — Primus Store

> Dokumen ini mendefinisikan **role pengguna**, **persona detail**, **user journey**, **matriks hak akses**, dan **user stories** untuk Primus Store. Semua item konsisten dengan `problem_solve.md`: **QRIS statis (manual), verifikasi transfer via API, wajib akun, 1 super-admin, MVP Laravel dulu → Rust menyusul.**

---

## 1. Daftar Role

| Role | Sisi Aplikasi | Deskripsi Singkat | Akses (ringkas) |
|------|---------------|-------------------|-----------------|
| **Customer** | `user-app` | Pembeli (akun wajib) | Lihat katalog, keranjang, checkout, lacak order, profil |
| **Admin (Super)** | `admin-app` | Pengelola toko (1 akun) | CRUD produk/kategori, order, pembayaran, pengiriman, dashboard, audit log |

> Catatan: Role tambahan (CS, Finance) **di luar scope MVP**, masuk fase 2 (lihat `problem_solve.md` §5.1).

---

## 2. Persona Detail per Role

### 2.1 Persona 1 — Customer

| Aspek | Detail |
|-------|--------|
| **Nama (fiktif)** | Raka, 9 tahun (digunakan oleh orang tua) / 25 tahun (kolektor) |
| **Profil** | Dua segmen: **(a)** anak 6–12 th yang memilih mainan edukatif, diwakili orang tua untuk checkout; **(b)** penggemar/kolektor 16–40 th, paham istilah puzzle (speedcube, burr, gear), transaksi bernilai menengah-tinggi, repeat buyer |
| **Tujuan** | Menemukan puzzle sesuai level/bahan, order tanpa ribet, lacak pengiriman, tahu status pembayaran (QRIS/transfer/COD) secara transparan |
| **Pain Point** | (1) Stok tidak sinkron → order dibatalkan (M6). (2) Pencarian/filter minim → sulit filter level & bahan (M2). (3) Verifikasi transfer lambat → order "stuck" (M4). (4) Tracking Primus Send tidak jelas → CS membanjiri (M5). (5) Tidak tahu riwayat order (M7) |
| **Perilaku** | (a) Masuk `user-app`, browse kategori, filter level/bahan, simpan wishlist, checkout pakai 1 pembayaran + 1 pengiriman (A2). (b) Cek status payment (QRIS statis = scan manual; transfer = tunggu verifikasi API; COD = lunas saat diterima). Lacak tracking minimal 2 update (KPI O6). Repeat purchase via wishlist & riwayat |
| **Perangkat** | Mobile (Android/iOS, 70–80%) + Desktop (kolektor). Browser: Chrome/Safari. Layar mobile-first |

### 2.2 Persona 2 — Admin (Super)

| Aspek | Detail |
|-------|--------|
| **Nama (fiktif)** | Ibu Sari, 32, pemilik Primus Store |
| **Profil** | Pelaku usaha e-commerce menengah-besar; 1 super-admin (keputusan `problem_solve.md` §5.1); bertanggung jawab untuk seluruh operasional toko (produk, stok, order, pembayaran, pengiriman, CS) |
| **Tujuan** | (1) Kelola katalog & varian dengan cepat (M1). (2) Memproses order baru → siap-pickup dalam ≤ 15 mnt (KPI O5). (3) Verifikasi pembayaran (QRIS statis di-*mark* lunas; transfer via API; COD saat diterima) (M4). (4) Pantau dashboard & analitik (M7). (5) Memastikan tidak ada over-sell (KPI O2) |
| **Pain Point** | (1) Stok di spreadsheet, input lambat (M1). (2) Verifikasi transfer manual & lambat (M4). (3) Tracking kurir internal tidak terpusat (M5). (4) Tidak ada data untuk keputusan bisnis (M7). (5) 1 admin = bottleneck (R5) → butuh audit trail sejak awal |
| **Perilaku** | Masuk `admin-app`, cek dashboard (best-seller, omzet, margin, status order), proses order baru (mark "lunas", update tracking Primus Send), kelola produk & varian, pantau CS ticket, review audit log |
| **Perangkat** | Desktop (Chrome/Edge), monitor wide-screen untuk dashboard |

---

## 3. User Journey per Persona

> Format: **Tahap → Aksi → Emosi → Peluang**.

### 3.1 Journey 1 — Customer (Pembeli)

| Tahap | Aksi | Emosi (−…+) | Peluang |
|-------|------|-------------|---------|
| **1. Awareness** | Raka (anak) / kolektor melihat iklan WA / komunitas, klik link `user-app` | 0 (netral) | Landing page harus langsung menampilkan kategori & filter level/bahan |
| **2. Discovery** | Browse kategori, filter level kesulitan & bahan | +1 (antusias) / −1 (jika filter lambat) | KPI O4: % pengguna yang pakai pencarian & filter → klik produk ≥ 40% |
| **3. Evaluasi** | Buka halaman produk, lihat varian (level/bahan), cek stok & harga | +2 (tertarik) / −2 (stok tak jelas) | Halaman produk menampilkan stok real-time (M6) |
| **4. Login / Register** | Buat akun (wajib, A6) atau login; simpan data customer terpusat | +1 / −1 (proses panjang) | Alur login minimal 3 klik; auto-fill jika sudah ada akun |
| **5. Keranjang** | Tambah varian ke keranjang, ubah qty, simpan | +2 / −1 (qty > stok) | Validasi stok-lock saat masuk keranjang (M6) |
| **6. Checkout** | Pilih 1 metode pembayaran (QRIS/transfer/COD) + 1 pengiriman (Primus Send) (A2) | +1 / −2 (jika ongkir tak jelas) | Pipeline checkout terstandar (M3) |
| **7. Pembayaran** | QRIS statis: scan & tagih manual; Transfer: tunggu verifikasi API (M4); COD: lunas saat diterima | +2 (cepat) / −3 (stuck) | KPI O3: QRIS < 5 mnt; Transfer < 30 mnt; COD saat diterima |
| **8. Tracking** | Lacak status Primus Send (siap-pickup → di-kurir → di-kirim → diterima) | +2 (transparan) / −2 (tak update) | KPI O6: ≥ 2 update status per order |
| **9. Konfirmasi** | Order diterima, beri rating / wishlist untuk repeat purchase | +3 (puas) / −3 (produk rusak) | Wishlist & riwayat (M7) untuk repeat purchase 90 hari |
| **10. CS (opsional)** | Buat CS ticket jika ada masalah (KPI O1: ≥ 80% tanpa CS) | −1 (perlu CS) / +1 (CS responsif) | CS ticket terpusat di dashboard admin (M7) |

### 3.2 Journey 2 — Admin (Super)

| Tahap | Aksi | Emosi (−…+) | Peluang |
|-------|------|-------------|---------|
| **1. Login** | Super-admin login ke `admin-app` (1 akun, A4) | 0 | Audit trail sejak login (R5, R8) |
| **2. Dashboard** | Cek KPI: omzet, margin, best-seller, status order, CS ticket, performa kurir | +1 / −2 (jika order stuck) | KPI O5: order baru → siap-pickup ≤ 15 mnt |
| **3. Proses Order Baru** | Lihat order masuk, verifikasi pembayaran (QRIS statis = *mark* lunas; Transfer = tunggu API; COD = lunas saat diterima) | +2 / −3 (jika verifikasi manual) | Hook API bank/verificator otomatis (M4, R7) |
| **4. Update Tracking** | Update status Primus Send (siap-pickup → di-kurir → di-kirim → diterima) | +1 / −1 (jika lupa update) | KPI O6: ≥ 2 update per order |
| **5. Kelola Katalog** | CRUD produk, varian, SKU (level, bahan, berat, harga) | +1 / −2 (jika input lambat) | M1: model produk–varian terpusat |
| **6. Stok & Harga** | Update stok per-SKU; diskon terpusat | +1 / −3 (over-sell) | KPI O2: % order dibatalkan karena stok ≤ 1% |
| **7. CS & Analitik** | Review CS ticket, best-seller, margin; ambil keputusan (upsell, stok) | +2 / −1 (data tersebar) | M7: dashboard terpusat |
| **8. Audit** | Cek log aktivitas (siapa mengubah apa, kapan) | +1 / −2 (tidak bisa audit) | R5 & R8: audit trail sejak awal |

---

## 4. Matriks Hak Akses Role vs Fitur

> ✅ = akses penuh; ⚠️ = akses terbatas / read-only; ✖️ = tidak ada akses.

| Fitur | Customer | Admin (Super) |
|-------|:--------:|:-------------:|
| **Katalog & Pencarian** | ✅ Lihat, filter, cari | ⚠️ Read-only (untuk cek stok) |
| **Halaman Produk & Varian** | ✅ Lihat, tambah ke keranjang | ⚠️ Read-only |
| **Keranjang** | ✅ Kelola sendiri (tambah/hapus/ubah qty) | ✖️ |
| **Checkout (1 pembayaran + 1 pengiriman)** | ✅ Eksekusi sendiri | ✖️ |
| **Pembayaran (QRIS statis / Transfer / COD)** | ✅ Pilih metode | ⚠️ Verifikasi & *mark* lunas |
| **Lacak Order & Tracking** | ✅ Riwayat sendiri | ✅ Semua order |
| **Profil & Data Pribadi** | ✅ Edit sendiri | ⚠️ Read-only (untuk CS) |
| **Wishlist & Riwayat Order** | ✅ Kelola sendiri | ⚠️ Read-only |
| **CS Ticket** | ✅ Buat & follow up | ✅ Semua CS ticket |
| **CRUD Produk & Varian** | ✖️ | ✅ Penuh |
| **Kategori & Tag** | ✖️ | ✅ Penuh |
| **Stok & Harga (per-SKU)** | ✖️ | ✅ Penuh |
| **Order & Pembayaran (semua)** | ✖️ | ✅ Penuh |
| **Pengiriman & Kurir (Primus Send)** | ✖️ | ✅ Penuh |
| **Dashboard & Analitik** | ✖️ | ✅ Penuh |
| **Audit Log** | ✖️ | ✅ Penuh |
| **Pengaturan Toko (profil, QRIS statis, zona pickup)** | ✖️ | ✅ Penuh |

> Catatan: Admin super = **akses penuh di semua fitur admin-app** (keputusan `problem_solve.md` §5.1: 1 super-admin di MVP, multi-role di fase 2).

---

## 5. User Stories (min. 20)

> Format: **Sebagai <role>, saya ingin <aksi>, agar <manfaat>.** Setiap story merujuk ke masalah (`problem_solve.md` M#) atau KPI (O#).

### 5.1 Role: Customer

| # | User Story | Referensi |
|---|-----------|-----------|
| U1 | Sebagai **Customer**, saya ingin **mencari produk dengan filter level kesulitan & bahan**, agar **cepat menemukan puzzle yang sesuai kemampuan** | M2, KPI O4 |
| U2 | Sebagai **Customer**, saya ingin **melihat stok real-time per varian**, agar **tidak order produk yang habis** | M6, KPI O2 |
| U3 | Sebagai **Customer**, saya ingin **login / register sekali dan gunakan untuk semua order**, agar **riwayat & wishlist terpusat** | A6, M7 |
| U4 | Sebagai **Customer**, saya ingin **menyimpan wishlist**, agar **mudah repeat purchase 90 hari** | M7, KPI Bisnis |
| U5 | Sebagai **Customer**, saya ingin **memilih 1 metode pembayaran (QRIS/transfer/COD) + 1 pengiriman**, agar **checkout sederhana** | A2, M3 |
| U6 | Sebagai **Customer**, saya ingin **scan QRIS statis & tahu status "menunggu scan"**, agar **tidak ragu apakah pembayaran diterima** | M4, KPI O3 |
| U7 | Sebagai **Customer**, saya ingin **melihat status verifikasi transfer via API (otomatis)**, agar **tidak menunggu manual lama** | M4, KPI O3 |
| U8 | Sebagai **Customer** (COD), saya ingin **status "lunas" hanya saat paket diterima**, agar **tidak dibayar dua kali** | M4, M5 |
| U9 | Sebagai **Customer**, saya ingin **melacak tracking Primus Send (siap-pickup → di-kurir → di-kirim → diterima)**, agar **tahu kapan paket sampai** | M5, KPI O6 |
| U10 | Sebagai **Customer**, saya ingin **melihat riwayat order & varian yang dibeli**, agar **repeat purchase lebih cepat** | M7, KPI Bisnis |
| U11 | Sebagai **Customer**, saya ingin **buat CS ticket via `user-app`**, agar **tidak perlu chat WA terpisah** | M7, KPI O1 |
| U12 | Sebagai **Customer**, saya ingin **lihat harga & diskon dalam Rupiah bulat**, agar **tidak salah hitung** | A1 |
| U13 | Sebagai **Customer**, saya ingin **ubah qty di keranjang dengan validasi stok**, agar **tidak order melebihi stok** | M6 |
| U14 | Sebagai **Customer**, saya ingin **order tetap valid meskipun stok berubah saat checkout**, agar **tidak dibatalkan mendadak** | M6, KPI O2 |
| U15 | Sebagai **Customer**, saya ingin **lihat status order secara transparan (baru → diproses → dikirim → diterima)**, agar **tidak menebak-nebak** | M5, M4 |

### 5.2 Role: Admin (Super)

| # | User Story | Referensi |
|---|-----------|-----------|
| U16 | Sebagai **Admin**, saya ingin **CRUD produk & varian (level, bahan, berat, harga) di satu tempat**, agar **katalog terpusat & cepat** | M1 |
| U17 | Sebagai **Admin**, saya ingin **proses order baru → siap-pickup dalam ≤ 15 mnt**, agar **SLA terjaga** | KPI O5 |
| U18 | Sebagai **Admin**, saya ingin **verifikasi QRIS statis = *mark* lunas**, agar **order tidak stuck** | M4, KPI O3 |
| U19 | Sebagai **Admin**, saya ingin **verifikasi transfer via API bank/verificator (otomatis)**, agar **tidak cek manual** | M4, KPI O3, R7 |
| U20 | Sebagai **Admin**, saya ingin **update tracking Primus Send (siap-pickup → di-kurir → di-kirim → diterima)**, agar **customer tahu status** | M5, KPI O6 |
| U21 | Sebagai **Admin**, saya ingin **lihat dashboard (omzet, margin, best-seller, status order, CS ticket, performa kurir)**, agar **ambil keputusan berbasis data** | M7 |
| U22 | Sebagai **Admin**, saya ingin **lihat audit log (siapa mengubah apa, kapan)**, agar **bisa trace keputusan & keamanan** | M8, R5, R8 |
| U23 | Sebagai **Admin**, saya ingin **update stok per-SKU dengan transaksi DB**, agar **tidak over-sell** | M6, KPI O2 |
| U24 | Sebagai **Admin**, saya ingin **kelola zona pickup sederhana (MVP)**, agar **ongkir & area COD tercatat** | A3, M5 |
| U25 | Sebagai **Admin**, saya ingin **review CS ticket & respon dalam SLA**, agar **KPI O1 (≥ 80% tanpa CS) terjaga** | M7, KPI O1 |

---

## Catatan Konsistensi

- **Role** sesuai `problem_solve.md` §5.1: **Customer + 1 super-admin** di MVP; CS & Finance di fase 2.
- **Asumsi A1–A8** (`problem_solve.md` §5.2) sudah tercermin: A2 (1 pembayaran + 1 pengiriman per order), A3 (zona pickup sederhana), A4 (1 super-admin + audit trail), A6 (wajib akun).
- **KPI O1–O7** (`problem_solve.md` §4) menjadi target di user journey & user stories (referensi di tabel).
- **Masalah M1–M8** (`problem_solve.md` §2) sudah dipetakan ke fitur di matriks hak akses & user stories.
