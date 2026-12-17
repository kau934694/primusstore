<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SearchService
{
    /**
     * Cari produk (MVP: MySQL FULLTEXT). Fase 2: Rust via USE_RUST_SEARCH.
     * @param array{q?:?string,category?:?int,difficulty?:?string,material?:?string,min_price?:?int,max_price?:?int,in_stock?:?bool,per_page?:int,page?:int} $f
     */
    public function search(array $f): LengthAwarePaginator
    {
        $useRust = filter_var(env('USE_RUST_SEARCH', false), FILTER_VALIDATE_BOOL);
        if ($useRust) {
            $result = $this->searchRust($f);
            if ($result !== null) {
                return $result;
            }
            // fallback ke MySQL (rules/desain: fallback)
        }

        return $this->searchMysql($f);
    }

    /** @param array<string,mixed> $f */
    private function searchMysql(array $f): LengthAwarePaginator
    {
        $perPage = max(1, min((int) ($f['per_page'] ?? 24), 100));

        $q = DB::table('products')
            ->select('products.id', 'products.name', 'products.price', 'products.weight_grams', 'products.category_id', 'products.status', 'products.is_active')
            ->where('products.is_active', true)
            ->where('products.status', 'active');

        $term = trim((string) ($f['q'] ?? ''));
        if ($term !== '') {
            // FULLTEXT (ft_products_search) + fallback LIKE untuk kata pendek
            $q->where(function ($w) use ($term) {
                $w->whereRaw('MATCH(products.name, products.description) AGAINST (? IN NATURAL LANGUAGE MODE)', [$term])
                  ->orWhere('products.name', 'like', '%' . $term . '%');
            });
        }

        if (! empty($f['category'])) {
            $q->where('products.category_id', (int) $f['category']);
        }
        if (isset($f['min_price']) && $f['min_price'] !== '' && $f['min_price'] !== null) {
            $q->where('products.price', '>=', (int) $f['min_price']);
        }
        if (isset($f['max_price']) && $f['max_price'] !== '' && $f['max_price'] !== null) {
            $q->where('products.price', '<=', (int) $f['max_price']);
        }

        $this->applyTagFilter($q, 'difficulty', $f['difficulty'] ?? null);
        $this->applyTagFilter($q, 'material', $f['material'] ?? null);

        if (! empty($f['in_stock'])) {
            $q->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('skus')
                    ->whereColumn('skus.product_id', 'products.id')
                    ->where('skus.is_active', true)
                    ->where('skus.stock_qty', '>', 0)
                    ->whereNull('skus.deleted_at');
            });
        }

        // Lampirkan info stok agregat + gambar utama
        $q->addSelect([
            'in_stock' => DB::table('skus')
                ->selectRaw('CASE WHEN COALESCE(SUM(stock_qty),0) > 0 THEN 1 ELSE 0 END')
                ->whereColumn('skus.product_id', 'products.id')
                ->where('skus.is_active', true)
                ->whereNull('skus.deleted_at'),
            'primary_image' => DB::table('product_images')
                ->select('url')
                ->whereColumn('product_images.product_id', 'products.id')
                ->orderByDesc('is_primary')
                ->orderBy('sort_order')
                ->limit(1),
        ]);

        return $q->orderByDesc('products.id')->paginate($perPage)->withQueryString();
    }

    private function applyTagFilter($q, string $type, mixed $value): void
    {
        $val = trim((string) ($value ?? ''));
        if ($val === '') {
            return;
        }
        $q->whereExists(function ($sub) use ($type, $val) {
            $sub->select(DB::raw(1))
                ->from('product_variants')
                ->join('variant_tags', 'variant_tags.variant_id', '=', 'product_variants.id')
                ->join('tags', 'tags.id', '=', 'variant_tags.tag_id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('tags.type', $type)
                ->where('tags.name', $val)
                ->where('tags.is_active', true);
        });
    }

    /**
     * Fase 2: panggil Rust SearchSvc. Return null untuk fallback.
     * shortcut: belum diimplementasi — USE_RUST_SEARCH=false di MVP.
     */
    private function searchRust(array $f): ?LengthAwarePaginator
    {
        return null;
    }
}
