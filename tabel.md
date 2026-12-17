# Tabel Database — Primus Store

> Rincian tabel & kolom MySQL. Sumber: `database_design.md` (berbasis `prd.md` & `usecase.jpg`).
> DDL siap-impor: **`database.sql`** (MySQL 8, Laragon). Nama tabel plural `snake_case`, kolom singular,
> harga `DECIMAL(14,0)` Rupiah bulat (A1), stok per-SKU (A8) — sesuai `rules.md` §3.2.

**21 tabel** dalam 5 modul: User & Auth, Katalog, Transaksi, Pengiriman & Promo, Review & CS + Audit.

---

## Modul User & Auth
| Tabel | Isi singkat |
|-------|-------------|
| `users` | Customer & admin (1 super-admin, A4). `role`, `status`, `failed_login_count`, `reset_token_hash` |
| `addresses` | Alamat per-customer. `zone_id` FK, `is_default`, soft delete; HAPUS ter-order → nonaktifkan (FR-035) |
| `carts` | 1 cart aktif per user. `status`: active/converted/abandoned (FR-014) |
| `cart_items` | `qty` per SKU; UNIQUE `(cart_id, sku_id)`; validasi `qty ≤ stock` (M6) |
| `reviews` | Rating 1–5 + ulasan; UNIQUE `(user_id, sku_id)` → 1 review per customer per SKU (FR-037) |
| `cs_tickets` | Tiket CS; `order_id` opsional; `status` open→in_progress→resolved→closed (FR-046, KPI O1) |
| `audit_logs` | Append-only: `actor_id`, `action`, `entity`, `entity_id`, `before/after_snapshot` (M8, FR-050) |

## Modul Katalog
| Tabel | Isi singkat |
|-------|-------------|
| `categories` | Hierarki max 2 level (`parent_id` self-FK); hapus ber-produk ditolak (FR-008) |
| `tags` | Dimensi bebas: difficulty / material / other (FR-008, FR-012) |
| `products` | Produk induk; `price` ref (A1), `weight_grams`, FULLTEXT `name,description` (FR-011); soft delete |
| `product_images` | Min 1 gambar; `is_primary`, `sort_order` (FR-006) |
| `product_variants` | Kombinasi varian; `price` per-varian (A1); hapus ber-SKU ter-order → nonaktifkan (FR-007) |
| `variant_tags` | Join N:M varian↔tag; PK `(variant_id, tag_id)` |
| `skus` | 1 SKU = 1 kombinasi varian (A8); `stock_qty` per-SKU (O2), `hpp` opsional; ter-order hanya nonaktifkan |

## Modul Transaksi
| Tabel | Isi singkat |
|-------|-------------|
| `orders` | `order_no` unik; snapshot `address_id`, `zone_id`, `courier_id` (A3); `subtotal/shipping_cost/discount/total` terkunci; 1 `voucher_id` (A2); state machine (rules §1.6); `paid_at` (O3), `ready_at` (SLA O5) |
| `order_items` | `unit_price` & `subtotal` = **SNAPSHOT** harga saat order (rules §1.2) |
| `payments` | UNIQUE `order_id` (A2); `method` qris/transfer/cod; `verified_by` (QRIS statis / fallback R7); `paid_at` (O3) |
| `shipments` | UNIQUE `order_id` (A2); `status` ready→picked→in_transit→delivered; log update ≥ 2 (O6, via `audit_logs`) |

## Modul Pengiriman & Promo
| Tabel | Isi singkat |
|-------|-------------|
| `couriers` | Kurir Primus Send internal; `region`, `is_active` (FR-032) |
| `zones` | Zona pickup sederhana (A3); `base_rate` + `per_gram_rate` (FR-033); `is_cod_area` |
| `vouchers` | `code` unik; `type` percentage/fixed/free_shipping; aturan `min_purchase`, `min_items`, periode, `usage_limit` (FR-039) |

## Status Enum
- **orders**: `new → processing → ready → shipped → delivered`; terminal `cancelled` (dari new/processing), `refunded` (dari delivered)
- **payments**: `pending → paid → (refunded | cancelled)`
- **shipments**: `ready → picked → in_transit → delivered`
- **users.role**: customer/admin · **carts.status**: active/converted/abandoned · **vouchers.type**: percentage/fixed/free_shipping
- **reviews.status**: visible/hidden/deleted · **cs_tickets.status**: open/in_progress/resolved/closed

## Soft Delete
Tabel dengan `deleted_at`: `addresses`, `products`, `skus`, `vouchers`, `couriers`.
Tanpa soft delete (hard/sengaja): `orders`, `payments`, `order_items`, `shipments`, `reviews` (status `deleted`), `cs_tickets`, `audit_logs`, `carts`, `cart_items`, `product_images`, `product_variants`, `categories` & `tags` (via `is_active`).

## DDL
Lihat `database.sql` — CREATE TABLE lengkap + seeder awal, siap diimpor ke MySQL Laragon.

## Catatan Konsistensi
- Semua tipe & nama sesuai `rules.md` §3.2; keputusan kunci: QRIS statis (mark lunas), transfer API + fallback, wajib akun, 1 super-admin, A2 (1 pemb + 1 kirim), A3 (zona), A8 (SKU = 1 kombinasi).
- ERD visual (per modul): `erd.jpg`.
