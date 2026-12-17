# Theme — Identitas Visual Primus Store

> Panduan identitas visual (design system) untuk `user-app` (pembeli) & `admin-app` (pengelola).
> Sumber: `user_pengguna.md` (persona & journey), `prd.md` (NFR-P2 mobile-first, KPI O4/O6/O7),
> `rules.md` (§5 aksesibilitas), `desain.md` §6 (front-end & token), `desain-token.json` (token machine-readable).
>
> Produk: e-commerce mainan anak bertema **puzzle mekanik & brain teaser**
> (speedcube, burr-wood, gear, set mekanik kayu). Audiens: (a) anak 6–12 & orang tuanya, (b) kolektor 16–40.
> Bahasa UI: Indonesia. Perangkat utama: mobile 70–80% (user-app), desktop wide (admin-app).

## Design Read

> Membaca ini sebagai: **e-commerce puzzle mekanik untuk anak + kolektor** dengan karakter
> **teknis-taktis, hangat-kayu, jelas**, gaya visual **crafted-tool (bukan glassmorphism/gradient)**,
> dial **ENERGY 2 / RHYTHM 2 / MOTION 2** (user-app lebih hangat 2/2/2; admin-app lebih tenang 1/2/1).

Setiap keputusan di bawah ditulis dengan alasannya satu baris (keystone: satu alasan per keputusan).
Alasan dicantumkan di tiap seksi, bukan diulang di akhir.

---

## 1. Konsep Brand, Karakter, Tone

### 1.1 Konsep

Primus Store bukan toko mainan generik. Ia menjual **peralatan berpikir**: puzzle yang bisa
dibongkar, dirakit, diputar. Karakternya datang dari benda itu sendiri:

| Sisi | Karakter | Asal |
|------|----------|------|
| **Teknis-taktis** | Presisi, grid rapi, monospace untuk data, angka jelas | Produk = mekanisme: burr, gear, cube; kolektor paham spec |
| **Hangat-kayu** | Nada kayu, aksen copper, background hangat netral | Bahan fisik: burr-wood, set mekanik kayu |
| **Jelas-transparan** | Status selalu terlihat, stok real-time, tracking jelas | KPI O2 (tak over-sell), O3 (status pembayaran), O6 (tracking) |

### 1.2 Persona → Tone

| Persona (user_pengguna.md) | Tone yang dibutuhkannya | Dampak visual |
|---|---|---|
| **Anak 6–12 & orang tua** | Ramah, tak mengintimidasi, tombol besar | Tap target ≥ 44 px, tipografi besar, ikon + label, warna status jelas |
| **Kolektor 16–40** | Spesifik, data-rich, tak "anak-anak" | Mode detail: tabel SKU, berat, level; monospace untuk angka; filter kaya |

Tone copy: **ringkas, konkret, tanpa jargon bertele-tele**. Contoh:
"Siap-pickup dalam 15 mnt" (bukan "Proses kilat yang mulus"). Harga selalu "Rp149.000"
(Rupiah bulat, A1). Status selalu kata benda: `Baru`, `Diproses`, `Siap-pickup`, `Dikirim`, `Diterima`.

### 1.3 Motif Identitas (yang diulang)

Motif tunggal: **garis-garis teknis (drafting) + sudut membulat kayu + titik aksen copper**.
Diulang di: (a) header, (b) divisi kartu, (c) watermark ilustrasi puzzle, (d) ikon.
Alasan: motif yang sama muncul di dua elemen berbeda membuat desain "milik" produk, bukan template.

---

## 2. Palet Warna

Prinsip: **2 warna inti + 1 aksen** (R-29). Warna inti = navy + kayu-copper. Aksen = biru (informasi).
Netral hangat. Warna status dipisahkan agar KPI O3/O6 terbaca.

### 2.1 Warna Inti & Aksen (user-app & admin-app sama)

| Token | Light | Dark | Fungsi & alasan |
|-------|-------|------|------------------|
| `--color-brand-primary` | `#B45309` (copper-kayu) | `#C9660A` | CTA utama, link aktif, highlight. Alasan: warna kayu = bahan fisik puzzle, hangat tak "tech" |
| `--color-brand-secondary` | `#0F2447` (navy) | `#16325C` | Header, sidebar, heading. Alasan: navy = teknis-teknis, kontras kuat dengan background terang |
| `--color-brand-accent` | `#1D4ED8` (biru) | `#2F5FE8` | Informasi, link sekunder, elemen tracking. Alasan: biru = "informasi" universal, tak konflik dengan aksen kayu |

### 2.2 Netral (varian)

Netral punya **varian per aplikasi** karena karakter berbeda (user hangat, admin tenang).

| Token | user-app (hangat) | admin-app (netral-tenang) | Dark (kedua) | Alasan |
|-------|-------------------|---------------------------|--------------|--------|
| `--color-neutral-50` | `#F8F9FB` | `#F8FAFC` | `#0F1725` | Background halaman |
| `--color-neutral-100` | `#EEF2F8` | `#F1F5F9` | `#151E2E` | Surface / kartu |
| `--color-neutral-200` | `#DBE3EE` | `#E2E8F0` | `#223047` | Border |
| `--color-neutral-400` | `#94A3B8` | `#94A3B8` | `#5B6B82` | Ikon / divider |
| `--color-neutral-600` | `#475569` | `#475569` | `#94A3B8` | Teks sekunder |
| `--color-neutral-900` | `#1E293B` | `#1E293B` | `#E2E8F0` | Teks utama (dark: dibalik) |

Alasan varian: user-app pakai netral hangat (rasa "kayu") untuk anak/orang tua; admin-app
pakai netral dingin-tenang untuk fokus kerja desktop. Keduanya dark ke `#0F1725` (dark navy, bukan hitam murni).

### 2.3 Warna Status (dipakai kedua app, sama)

Status = inti KPI O3 (pembayaran) & O6 (tracking). Tiap status punya teks (dark) + background (light).

| Token | Teks | Background | Dipakai untuk |
|-------|------|------------|---------------|
| `--status-new` | `#1D4ED8` | `#DBEAFE` | order.status `new`, payment `pending` |
| `--status-processing` | `#B45309` | `#FEF3C7` | order `processing`, verifikasi |
| `--status-ready` | `#166534` | `#DCFCE7` | siap-pickup (SLA O5) |
| `--status-shipped` | `#1D4ED8` | `#DBEAFE` | dikirim (Primus Send) |
| `--status-delivered` | `#166534` | `#DCFCE7` | diterima, order selesai |
| `--status-paid` | `#166534` | `#DCFCE7` | payment.status `paid` (KPI O3) |
| `--status-cancelled` | `#991B1B` | `#FEE2E2` | dibatalkan |
| `--status-refunded` | `#991B1B` | `#FEE2E2` | refund (FR-025) |
| `--status-success` | `#166534` | `#DCFCE7` | toast sukses |
| `--status-error` | `#991B1B` | `#FEE2E2` | toast error, validasi |
| `--status-warning` | `#B45309` | `#FEF3C7` | stok rendah, SLA hampir lewat |
| `--status-info` | `#1D4ED8` | `#DBEAFE` | info netral |

Alasan: warna status dipisahkan dari palet inti agar "siap / belum" terbaca satu瞥;
background pastel untuk badge agar teks gelap di atasnya tetap kontras (R-25).

### 2.4 Contoh Penggunaan (per app)

**user-app:**
- Button utama ("Beli Sekarang", "Checkout") = `--color-brand-primary` (copper) + teks putih.
- Header/Navbar = `--color-brand-secondary` (navy) + teks putih.
- Badge status order = pasangan teks+background dari §2.3.
- Link / info = `--color-brand-accent` (biru).
- Highlight hover / selected = copper 8% opacity.

**admin-app:**
- Sidebar = navy (`--color-brand-secondary`), item aktif = copper di kiri + teks terang.
- KPI card / tabel = netral-tenang; angka besar monospace; baris status pakai badge §2.3.
- Tombol aksi destruktif (refund, batal) = merah `--status-error`.
- Tombol utama ("Simpan", "Proses") = copper; sekunder = outline navy.

---

## 3. Tipografi

| Token | Font | Alasan |
|-------|------|--------|
| `--font-sans` | `'Inter', system-ui, -apple-system, sans-serif` | Alasan: Inter = netral-teknis, terbaca di data-rich UI; dipilih karena kolektor butuh kejelasan, bukan karena AI default |
| `--font-mono` | `'JetBrains Mono', ui-monospace, monospace` | Alasan: angka harga / stok / berat pakai monospace agar rata & mudah dibandingkan (spesifikasi puzzle) |

### 3.1 Skala (size / weight / line-height)

| Nama | Ukuran | Bobot | Line-height | Kegunaan & alasan |
|------|--------|-------|-------------|-------------------|
| `display` | 2rem (32 px) | 700 | 1.2 | Hero, KPI besar |
| `h1` | 1.5rem (24 px) | 700 | 1.3 | Judul halaman |
| `h2` | 1.25rem (20 px) | 600 | 1.35 | Judul section / kartu |
| `h3` | 1rem (16 px) | 600 | 1.4 | Judul kartu / tabel / form |
| `body` | 0.875rem (14 px) | 400 | 1.5 | Teks utama |
| `body-lg` | 1rem (16 px) | 400 | 1.6 | Teks produk / deskripsi |
| `small` | 0.75rem (12 px) | 400 | 1.4 | Meta, caption, badge |
| `price` | 1rem (16 px) | 600, **mono** | 1.3 | Harga, total (Rp bulat, A1) |

Mobile (user-app): `body` dinaikkan ke 16 px (hindari zoom iOS), `h1` 22 px. Alasan: mobile-first (NFR-P2), tap target & keterbacaan.

---

## 4. Spacing, Grid, Radius, Shadow, Ikon

### 4.1 Spacing & Grid

| Token | Nilai | Alasan |
|-------|-------|--------|
| `--space-1` | 4 px | Langkah dasar |
| `--space-2` | 8 px | Antara elemen kecil |
| `--space-3` | 12 px | Padding dalam form |
| `--space-4` | 16 px | Padding kartu (user) |
| `--space-6` | 24 px | Gap antar kartu / section |
| `--space-8` | 32 px | Margin section |
| `--space-12` | 48 px | Section besar (admin) |
| Grid | 12 kolom, gutter 24 px, max-width 1280 px | Alasan: 12 kolom = fleksibel tabel admin & kartu produk |

Breakpoints: `sm 640` / `md 768` / `lg 1024` / `xl 1280`. Mobile-first: layout 1 kolom < md,
2 kolom md–lg, grid penuh xl. Alasan: user 70–80% mobile.

### 4.2 Radius

| Token | Nilai | Dipakai | Alasan |
|-------|-------|---------|--------|
| `--radius-sm` | 6 px | Badge, input | Sudut tegas = teknis |
| `--radius-md` | 10 px | Button, kartu | Membulat kayu, tak pill |
| `--radius-lg` | 16 px | Modal | |
| `--radius-full` | 9999 px | Avatar, indikator | Hanya lingkaran (ikon), bukan tombol |

Alasan: radius **bervariasi** (R-11): input/badge kecil 6, kartu 10, modal 16; tidak semua pill.

### 4.3 Shadow

| Token | Nilai | Dipakai | Alasan |
|-------|-------|---------|--------|
| `--shadow-sm` | `0 1px 2px rgba(15,36,71,.08)` | Kartu, input | Elevasi dasar |
| `--shadow-md` | `0 4px 12px rgba(15,36,71,.10)` | Popover, hover kartu | |
| `--shadow-lg` | `0 12px 32px rgba(15,36,71,.16)` | Modal, dropdown | |

Alasan: shadow **selektif** (R-12) hanya penanda elevasi; bukan semua komponen melayang.

### 4.4 Ikon

- Set: **outline konsisten, stroke 1.5–2 px** (bukan satu library tebal-identik). Alasan: relevan dengan konten (produk, status, aksi), tak template.
- Ukuran: `sm 16 / md 20 / lg 24`. Selalu **ikon + label** (R-04 relevan).
- Ikon status memakai warna status §2.3. Ikon aksi memakai `--color-neutral-600`.
- Target touch: ikon interaktif dalam tombol ≥ 44 px (R-03).

---

## 5. Komponen Dasar + State

Tiap komponen: default, hover, active, focus, disabled, loading (bila ada).
Focus = ring `2 px` warna aksen + offset 2 px (R-32). Semua tombol `cursor: pointer` (R-39).

### 5.1 Button

| State | Aksi | Tampilan |
|-------|------|----------|
| Primary | `--color-brand-primary`, teks putih, radius-md, shadow-sm | |
| Primary hover | copper gelap 10% | |
| Primary active | copper gelap 18% | |
| Primary focus | ring `--color-brand-accent` 2 px, offset 2 px | |
| Primary disabled | opacity 40%, `cursor: not-allowed` | |
| Secondary | outline navy, teks navy, bg transparan | hover: bg navy 8% |
| Ghost | teks navy tanpa border | hover: bg netral-100 |
| Destructive | merah `--status-error` (refund/batal) | hover gelap |
| Size | sm (36 px tinggi) / md (44 px) / lg (48 px) | md default mobile |

### 5.2 Input / Text Field

- Tinggi 44 px, radius-sm, border `--color-neutral-200`, bg `--color-neutral-50`.
- **State:**
  - default: border netral-200, label visible di atas.
  - focus: border `--color-brand-primary`, ring 2 px copper 15%.
  - error: border merah, pesan error `--status-error` di bawah (FR validasi).
  - disabled: bg netral-100, teks netral-400, tak bisa klik.
  - loading (button submit): spinner + teks "Menyimpan...", tombol kunci.
- Setiap field punya `<label>` visible (R-39). Checkbox/radio label wrap.

### 5.3 Card

| Varian | Isi | Alasan |
|--------|-----|--------|
| Product card | Gambar, nama, level, bahan, harga (mono), stok, button "Tambah" | Hierarki: gambar > nama > harga (R-14 variasi) |
| Order card | Nomor, tanggal, total, badge status, "Lihat detail" | Status = fokus (KPI O6) |
| KPI card (admin) | Angka besar (mono), label, delta | Angka = fokus (KPI O5/O7) |

Alasan: **tidak semua kartu identik** (R-14): KPI card angka-dominan, product card gambar-dominan.

### 5.4 Badge

- Radius-sm (bukan pill penuh), padding 4 8, teks `small`. Warna dari §2.3.
- **State:** solid (status aktif), outline (status netral), disabled (abu).
- Alasan: badge = label status fungsional (R-09), bukan dekorasi "New/AI".

### 5.5 Tabel (admin)

- Header: bg netral-100, teks `h3`, sticky. Sel: padding 12, divider netral-200.
- Kolom angka: monospace, rata-kanan. Kolom status: badge §5.4.
- **State:**
  - loading: skeleton baris (3 baris abu).
  - empty: pesan "Belum ada data" + aksi (R-27 empty state).
  - error: pesan + "Coba lagi".
  - row hover: bg netral-100; row selected: bg netral-100 + border kiri 3 px copper (alasan: penanda seleksi, bukan dekorasi).

### 5.6 Modal / Dialog

- Overlay `rgba(15,36,71,.5)`, panel bg netral-50, radius-lg, shadow-lg, max-width 480–560 px.
- Header: judul `h2` + tombol tutup (X, ≥ 44 px). Body: konten + form. Footer: tombol secondary + primary.
- **State:** open (fokus ke modal), close (Escape, klik overlay untuk non-form). Loading: tombol submit spinner.
- Alasan: modal bisa ditutup Escape & focus trap (R-32).

### 5.7 Toast / Notifikasi

- Posisi: atas-kanan (desktop), bawah (mobile). Otomatis hilang 5 s.
- Varian: sukses (hijau), error (merah), info (biru), warning (copper). Ikon + teks + opsional aksi.
- **State:** masuk (slide-in), visible, keluar (fade). Tak boleh memblokir scroll.
- Alasan: umpan balik form/aksi (R-26), bukan hiasan.

---

## 6. Dark Mode & Aksesibilitas

### 6.1 Dark Mode

- Strategi: **class `data-theme`**, token berpasangan light/dark (§2). Default: light (user-app),
  admin-app ikut preferensi sistem. Toggle tersimpan di `localStorage`.
- Dark bg bukan hitam: `--color-neutral-50` dark = `#0F1725` (dark navy, alasan: hangat-netral, tak menyilaukan).
- Teks utama dark = `#E2E8F0` (kontras tinggi di atas `#0F1725`). Aksen copper dinaikkan ke `#C9660A`
  agar tetap kontras di dark (R-25).
- **Kedua mode wajib jalan penuh** (R-34): kontras, komponen, layout diverifikasi di tiap mode.
- Alasan: produk tak "tech" sehingga light default lebih ramah anak; dark untuk kolektor/admin desktop malam.

### 6.2 Aksesibilitas (WCAG 2.1 AA)

| Kriteria | Nilai | Bukti |
|----------|-------|-------|
| Kontras teks normal | ≥ 4.5 : 1 | Teks `#1E293B` di `#F8F9FB` ≈ 13.9 : 1; dark `#E2E8F0` di `#0F1725` ≈ 13.4 : 1 |
| Kontras teks besar / UI | ≥ 3 : 1 | Aksen copper `#B45309` di putih ≈ 4.6 : 1 (memenuhi) |
| Badge status | teks gelap di bg pastel | `#1D4ED8` di `#DBEAFE` ≈ 5.4 : 1 |
| Target touch | ≥ 44 px | Tombol md 44, ikon dalam 44 (R-03) |
| Keyboard | Tab, Enter/Space, Escape; focus ring visible | Ring 2 px aksen, offset 2 px (R-32) |
| Semantik | Landmarks, 1 h1, `label` visible, `alt` gambar, `lang=id` | (R-39) |
| Motion | Hormati `prefers-reduced-motion`; animasi ≤ 5 s punya jeda | (R-39) |

Alasan: aksesibilitas adalah Hard Gate (R-25/R-32/R-39), bukan opsi. Mobile-first berarti kontras
& tap target diuji di layar kecil.

---

## 7. Design Tokens

### 7.1 CSS Variables (light default; `data-theme="dark"` memuat pasangan)

```css
:root {
  /* brand */
  --color-brand-primary: #B45309;
  --color-brand-secondary: #0F2447;
  --color-brand-accent: #1D4ED8;

  /* neutral (user-app hangat) */
  --color-neutral-50: #F8F9FB;
  --color-neutral-100: #EEF2F8;
  --color-neutral-200: #DBE3EE;
  --color-neutral-400: #94A3B8;
  --color-neutral-600: #475569;
  --color-neutral-900: #1E293B;

  /* status */
  --status-new: #1D4ED8;          --status-new-bg: #DBEAFE;
  --status-processing: #B45309;   --status-processing-bg: #FEF3C7;
  --status-ready: #166534;       --status-ready-bg: #DCFCE7;
  --status-shipped: #1D4ED8;     --status-shipped-bg: #DBEAFE;
  --status-delivered: #166534;   --status-delivered-bg: #DCFCE7;
  --status-paid: #166534;        --status-paid-bg: #DCFCE7;
  --status-cancelled: #991B1B;   --status-cancelled-bg: #FEE2E2;
  --status-refunded: #991B1B;    --status-refunded-bg: #FEE2E2;
  --status-success: #166534;     --status-success-bg: #DCFCE7;
  --status-error: #991B1B;      --status-error-bg: #FEE2E2;
  --status-warning: #B45309;    --status-warning-bg: #FEF3C7;
  --status-info: #1D4ED8;       --status-info-bg: #DBEAFE;

  /* type */
  --font-sans: 'Inter', system-ui, -apple-system, sans-serif;
  --font-mono: 'JetBrains Mono', ui-monospace, monospace;
  --font-display: 2rem;   --font-h1: 1.5rem; --font-h2: 1.25rem;
  --font-h3: 1rem;        --font-body: 0.875rem; --font-body-lg: 1rem; --font-small: 0.75rem;

  /* layout */
  --space-1: 4px; --space-2: 8px; --space-3: 12px; --space-4: 16px;
  --space-6: 24px; --space-8: 32px; --space-12: 48px;
  --radius-sm: 6px; --radius-md: 10px; --radius-lg: 16px; --radius-full: 9999px;
  --shadow-sm: 0 1px 2px rgba(15,36,71,.08);
  --shadow-md: 0 4px 12px rgba(15,36,71,.10);
  --shadow-lg: 0 12px 32px rgba(15,36,71,.16);
  --max-width: 1280px; --touch-target: 44px;
}

[data-theme="dark"] {
  --color-brand-primary: #C9660A;
  --color-brand-secondary: #16325C;
  --color-brand-accent: #2F5FE8;
  --color-neutral-50: #0F1725;
  --color-neutral-100: #151E2E;
  --color-neutral-200: #223047;
  --color-neutral-400: #5B6B82;
  --color-neutral-600: #94A3B8;
  --color-neutral-900: #E2E8F0;
}

/* admin-app netral-tenang (light) */
[data-surface="admin"] {
  --color-neutral-50: #F8FAFC;
  --color-neutral-100: #F1F5F9;
  --color-neutral-200: #E2E8F0;
}
```

### 7.2 JSON (sumber tunggal, lihat `desain-token.json`)

Tokens di atas di-generate dari `desain-token.json` (machine-readable) ke CSS variables +
Tailwind config di `user-app` & `admin-app`. Satu sumber, dua keluaran, tak drift (R3/NFR-SC1).

---

## Catatan Konsistensi

- Palet = 2 inti (navy, copper) + 1 aksen (biru) + netral + status (R-29 tak kelebihan warna).
- Status color-mapped ke KPI O3/O6; harga pakai monospace (A1 Rupiah bulat).
- Mobile-first: body 16 px, tap 44 px, 1 kolom < md (NFR-P2).
- Dark mode via `data-theme`, kedua mode jalan penuh (R-34), kontras AA (R-25).
- Token tunggal di `desain-token.json` → CSS + Tailwind; konsisten dengan `desain.md` §6.4 & `desain.md` §3 (API error code memakai warna status yang sama).
