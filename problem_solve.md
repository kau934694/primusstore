# Problem & Solution — Primus Store

> Dokumen ini merumuskan masalah bisnis & teknis e-commerce Primus Store (mainan anak bertema mechanical puzzle & brain teaser), lalu memetakannya ke solusi arsitektur yang akan dibangun. Semua item konsisten dengan keputusan: **QRIS statis (manual), verifikasi transfer via API, wajib akun, 1 super-admin, MVP Laravel dulu → Rust bertahap.**

---

## 1. Latar Belakang Masalah

### 1.1 Pasar
- Mainan puzzle mekanik & brain teaser (mis. Rubik's cube, gear puzzle, burr-wood, wooden mechanical set) adalah segmen **niche namun loyal**: pembeli berulang (kolektor), komunitas (turning, speedcubing, puzzle convention), dan orang tua yang mencari mainan edukatif.
- Tren mainan "edukatif + mekanik" terus naik; produk fisik (puzzle kayu, gear) punya **nilai kolektor** sehingga transaksi sering **bertingkat tinggi** dibanding mainan anak rata-rata → butuh proses pembayaran & pengiriman yang tepercaya.
- Produk fisik yang rapuh/kompleks (gear, susunan mekanik) memerlukan **pengiriman hati-hati** dan **CS responsif**; pembeli mudah goyah kalau proses tidak transparan.

### 1.2 Pelaku Usaha (Toko)
- Primus Store saat ini (asumsi) berjualan lewat kanal terbatas (WA/Marketplace), tanpa sistem terpusat: **stok & harga tersebar di spreadsheet**, CS menangani order via chat, pembayaran (QRIS statis, transfer) dan COD **manual**.
- Akibat: **error stok (over-sell)**, **catatan order berantakan**, **verifikasi pembayaran lambat**, dan **tidak ada data untuk ambil keputusan** (best-seller, margin, churn).
- Skala target menengah-besar: beban kerja CS & admin akan meledak kalau masih manual → butuh **otomasi** sejak awal.

### 1.3 Pembeli
- Pembeli wajib **akun** untuk checkout → kebutuhan: riwayat order, lacak pengiriman, preferensi CS.
- Produk puzzle punya **varian** (level kesulitan, bahan kayu/bahan sintetis, aksesori) → catalog harus fleksibel.
- Metode pembayaran campuran: **QRIS statis (scan & tagih manual), transfer (diperiksa via API bank/verificator), COD** → sistem harus menandai status "lunas" yang akurat & otomatis di mana bisa.
- Pengiriman internal **Primus Send (nama sendiri)** → butuh **tracking internal** yang jelas di sisi user.

---

## 2. Daftar Masalah Utama

| # | Masalah | Dampak | Penyebab |
|---|---------|--------|----------|
| M1 | **Katalog tidak terpusat & tidak fleksibel**: varian puzzle (level, bahan, warna) tak tercatat rapi | Stok salah hitung, produk sulit dicari, admin input lambat | Tidak ada model data produk-varian yang konsisten; spreadsheet |
| M2 | **Pencarian & filtrasi produk lambat & minim** (kategori, level kesulitan, bahan, harga, stok) | Pembeli kesulitan menemukan produk, bounce tinggi, CS keban pertanyaan | Tanpa mesin pencari yang terindeks; query ad-hoc |
| M3 | **Keranjang & checkout tidak satu alur**: guest checkout, multi-pembayaran, multi-ongkir tak terdefinisi | Error order, duplikasi, pembayaran tak tercatat | Tidak ada pipeline checkout yang terstandar & validasi |
| M4 | **Pembayaran semi-manual**: QRIS statis (tagihan manual), transfer (cek manual), COD (status tak jelas) | Order "stuck" berhari-hari, salah catat "lunas", sengketa pelanggan | Verifikasi tak otomatis; tanpa status payment terpusat |
| M5 | **Pengiriman internal (Primus Send) tak terintegras**: tracking manual, ongkir tak konsisten, area COD tak tercatat | Lambat update, salah ongkir, CS membalas "kurang jelas" | Kurir internal tanpa sistem tracking & zone |
| M6 | **Stok & harga bisa over-sell / tidak sinkron antar kanal** | Order dibatalkan, refund, reputasi rusak | Stok per-SKU tidak real-time; tanpa transaksi & lock |
| M7 | **Tidak ada analitik & keputusan berbasis data**: best-seller, margin, CS ticket, performa kurir | Kehilangan peluang upsell & perbaikan operasional | Data tersebar; tanpa dashboard admin terpusat |
| M8 | **Keamanan & akses admin minim**: 1 super-admin tanpa log, rahasia (harga/CS) tersebar | Risiko kebocoran data, tidak bisa audit siapa mengubah apa | Tanpa RBAC/log aktivitas terpusat |

---

## 3. Solusi untuk Tiap Masalah & Fitur yang Menjawabnya

> Prinsip solusi: **1 fitur menjawab 1 masalah**, dan fitur ini masuk ke **satu sisi aplikasi** (user-app / admin-app / backend). Tidak menulis kode di dokumen ini, hanya spesifikasi fitur.

| Masalah | Solusi | Fitur (Sisi) |
|---------|--------|--------------|
| M1 Katalog tidak terpusat & rigid | **Model data produk–varian–SKU terpusat** dengan field fleksibel (level kesulitan, bahan, berat, harga satuan) yang dikelola satu tempat | `Admin: CRUD Produk & Varian (admin-app)`, `User: Halaman Produk dengan Varian (user-app)` |
| M2 Pencarian & filtrasi lambat | **Service pencarian (Rust) terpisah** yang mem-index produk (kategori, level, bahan, harga, stok) dan bisa di-*warm* untuk kecepatan; MVP pakai endpoint Laravel, Rust menyusul tanpa ubah kontrak | `User: Pencarian & Filter (user-app)`, `Backend: Service Pencarian (Rust, phase 2)` |
| M3 Checkout tidak satu alur | **Pipeline checkout terstandar**: validasi akun, pilih varian, keranjang, pilih 1 pembayaran + 1 pengiriman, buat order atomik dengan stok-lock | `User: Checkout (user-app)`, `Backend: Pipeline Order (Laravel→Rust)` |
| M4 Pembayaran semi-manual | **Status payment terpusat** + **webhook/verifikator transfer via API bank/verificator**; QRIS statis = "menunggu scan" lalu di-*mark* lunas oleh admin (hook); COD = lunas saat diterima | `Admin: Daftar Payment & Verifikasi (admin-app)`, `Backend: Webhook Pembayaran (Rust)` |
| M5 Pengiriman internal tak terintegras | **Tracking Primus Send internal**: zona pickup, kurir, status (siap-pickup, di-kurir, di-kirim, diterima), log update; integrasi ringan ke order | `Admin: Manajemen Pengiriman & Kurir (admin-app)`, `User: Lacak Order (user-app)` |
| M6 Stok & harga over-sell | **Transaksi stok-lock saat order dibuat**, decrement stok per-SKU di transaction DB; rollback otomatis jika gagal; harga & diskon terpusat | `Backend: Stok & Transaksi Order (Laravel→Rust)` |
| M7 Tidak ada analitik | **Dashboard admin terpusat** (best-seller, omzet, margin, status order, CS ticket, performa kurir) dengan filter periode; data dari tabel terpusat | `Admin: Dashboard & Laporan (admin-app)` |
| M8 Keamanan & log minim | **1 super-admin + log aktivitas (audit trail)**; API key/token terpusat; akses CS ke data sensitif via permission (fase 2) | `Backend: Auth & Audit (Laravel)` |

### Catatan Fase (konsisten dengan keputusan "MVP Laravel dulu")
- **MVP (Laravel)**: semua fitur `admin-app` & `user-app`, endpoint order & stok di Laravel, verifikasi transfer via API bank/verificator (fase MVP pakai admin manual + hook API), tracking Primus Send internal.
- **Phase 2 (Rust)**: service pencarian, pipeline order berat (batch, validasi), webhook pembayaran → dipanggil Laravel via HTTP lokal; kontrak API tidak berubah.

---

## 4. Tujuan Terukur (KPI / OKR)

> Angka target **asumsi awal** untuk MVP 3 bulan; revisi setelah data riil masuk.

| Objective | Key Result | Target (3 bln) | Cara Ukur |
|-----------|------------|----------------|-----------|
| O1: Pembeli dapat belanja tanpa CS | % order selesai tanpa chat CS | ≥ 80% | `order.status=delivered` tanpa `cs_ticket_id` |
| O2: Tidak ada over-sell | % order dibatalkan karena stok | ≤ 1% | `order.cancellation_reason=stok` |
| O3: Pembayaran cepat | Waktu rata-rata order jadi "lunas" | QRIS: < 5 mnt; Transfer(API): < 30 mnt; COD: di-scan saat diterima | Timestamp `payment.paid_at - created_at` |
| O4: Pencarian berguna | % pengguna yang pakai pencarian & filter → klik produk | ≥ 40% | Analytics user-app |
| O5: Admin produktif | Waktu rata-rata proses order baru → siap-pickup | ≤ 15 mnt | `order.status=ready - created_at` |
| O6: Kualitas tracking | % order dengan status pengiriman update ≥ 2 titik | ≥ 95% | `shipping_updates.count ≥ 2` |
| O7: Stabilitas sistem | Uptime MVP; p95 latensi pencarian | ≥ 99%; p95 ≤ 300 ms | Monitoring endpoint |

**OKR tambahan**: `Revenue per order` & `Repeat purchase 90 hari` sebagai KPI bisnis (target: +15% QoQ).

---

## 5. Batasan & Asumsi

### 5.1 Batasan
- **Lingkup MVP**: hanya kanal web (user-app, admin-app); tidak termasuk aplikasi mobile & POS.
- **Kurir**: hanya **Primus Send (internal)** di MVP; integrasi kurir pihak ketiga (fase 2).
- **Pembayaran**: QRIS statis (manual), transfer (verifikasi API bank/verificator, hook admin jika gagal), COD; **tanpa** aggregator dinamis (Midtrans/Xendit) di MVP.
- **Role**: 1 super-admin; permission multi-role (CS, finance) di fase 2.
- **Rust**: tidak wajib di MVP; service Rust menyusul tanpa mengubah kontrak API.
- **Data**: 1 database MySQL; multi-tenant tidak di MVP.
- **Bahasa & mata uang**: Indonesia, Rupiah (fixed) di MVP.

### 5.2 Asumsi (ditulis jelas, bisa dipatahkan)
- A1: Stok per-SKU, harga & diskon dalam Rupiah bulat (tanpa koma).
- A2: 1 order = 1 metode pembayaran + 1 metode pengiriman (multi-pembayaran di fase 2).
- A3: Zona pickup/kurir diwakili field `pickup_zone` sederhana di MVP; geo-fine-grained di fase 2.
- A4: Admin super tunggal dengan log aktivitas (audit trail) sejak awal.
- A5: Service Rust berjalan sebagai proses terpisah, HTTP lokal (port internal) agar testable & mudah di-deploy; bukan in-process PHP.
- A6: User wajib akun untuk checkout (sesuai keputusan); data customer terpusat di tabel `users`.
- A7: Webhook/verifikator transfer memakai API bank/verificator pihak ketiga (mis. RCON) → biaya & setup di luar scope MVP, ditandai "hook" di admin.
- A8: Produk puzzle memiliki varian (level/bahan) — 1 SKU = 1 kombinasi varian.

---

## 6. Risiko & Mitigasi

| Risiko | Kemungkinan | Dampak | Mitigasi |
|--------|------------|--------|----------|
| R1 | Over-sell karena stok race-condition | Tinggi | Transaksi DB + `SELECT ... FOR UPDATE` pada stok per-SKU saat order dibuat; rollback otomatis; KPI O2 |
| R2 | Webhook/verifikator transfer gagal / delay | Sedang | Timeout + retry (queue), fallback "mark lunas" oleh admin; monitor latensi (KPI O3) |
| R3 | Rust service tak selesai → delay MVP | Sedang | Kontrak API tetap di Laravel dulu; Rust sebagai phase 2 tanpa ubah frontend; contract-test sejak awal |
| R4 | Pencarian tak optimal (query ad-hoc) | Sedang | MVP pakai endpoint Laravel + indeks DB; Rust index menyusul; KPI O4 |
| R5 | Admin satu jadi bottleneck (super-admin) | Tinggi | Log aktivitas (audit trail) sejak MVP; permission multi-role di fase 2; SLA waktu proses order (KPI O5) |
| R6 | Data customer (WA/Marketplace) migrasi berantakan | Sedang | Import terstruktur + validasi; peta field lama → model baru; uji di staging |
| R7 | Biaya API bank/verificator | Sedang | Hook admin untuk verifikasi manual bila API down; biaya tracked di dashboard (O6) |
| R8 | Keamanan: kebocoran harga/CS | Rendah–Sedang | 1 super-admin + audit trail; token API terpusat; permission multi-role di fase 2 |
| R9 | Performa tracking kurir | Rendah | `pickup_zone` sederhana + log update; KPI O6; integrasi fine-grained di fase 2 |

---

## Catatan Konsistensi
- Dokumen ini **belum menyebut kode implementasi** sesuai aturan kerja; hanya spesifikasi masalah → solusi → fitur → KPI.
- Semua keputusan (QRIS statis, verifikasi API, wajib akun, 1 super-admin, MVP Laravel dulu) **sudah masuk** dan tidak kontradiktif dengan arsitektur target.
- Asumsi A1–A8 dapat dipatahkan; jika ada yang berubah, dokumen ini akan di-update di bagian **5.2** dan tabel **6** (Risiko & Mitigasi).
