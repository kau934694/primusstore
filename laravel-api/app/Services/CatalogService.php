<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogService
{
    /** @param array<int, array{url:string,is_primary?:bool,sort_order?:int}> $images */
    public function createProduct(array $data, array $images): Product
    {
        $this->assertImages($images);

        return DB::transaction(function () use ($data, $images) {
            $product = Product::create($data);
            $this->syncImages($product, $images);
            return $product->load('images', 'category');
        });
    }

    /** @param array<int, array{url:string,is_primary?:bool,sort_order?:int}>|null $images */
    public function updateProduct(Product $product, array $data, ?array $images): Product
    {
        return DB::transaction(function () use ($product, $data, $images) {
            $product->update($data);
            if ($images !== null) {
                $this->assertImages($images);
                $product->images()->delete();
                $this->syncImages($product, $images);
            }
            return $product->load('images', 'category');
        });
    }

    public function deleteProduct(Product $product): void
    {
        // ter-order → 409, nonaktifkan (FR-035 / 1.2.6)
        $hasOrder = DB::table('order_items')
            ->join('skus', 'skus.id', '=', 'order_items.sku_id')
            ->where('skus.product_id', $product->id)
            ->exists();

        if ($hasOrder) {
            abort(response()->json([
                'error' => ['code' => 'PRODUCT_HAS_ORDERS', 'message' => 'Produk sudah pernah di-order. Nonaktifkan, bukan hapus.'],
            ], 409));
        }

        $product->delete(); // soft delete
    }

    public function assertCategoryLevel(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }
        $parent = Category::find($parentId);
        if (! $parent) {
            abort(response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Kategori induk tidak ditemukan.']], 404));
        }
        // max 2 level: parent tidak boleh punya parent
        if ($parent->parent_id !== null) {
            abort(response()->json([
                'error' => ['code' => 'CATEGORY_DEPTH_EXCEEDED', 'message' => 'Kategori maksimal 2 level.'],
            ], 422));
        }
    }

    public function deleteCategory(Category $category): void
    {
        $hasProducts = $category->products()->exists();
        $hasChildrenWithProducts = $category->children()->whereHas('products')->exists();
        if ($hasProducts || $hasChildrenWithProducts) {
            abort(response()->json([
                'error' => ['code' => 'CATEGORY_HAS_PRODUCTS', 'message' => 'Kategori masih punya produk. Nonaktifkan, bukan hapus.'],
            ], 409));
        }
        $category->delete();
    }

    public function deleteSku(Sku $sku): void
    {
        $ordered = DB::table('order_items')->where('sku_id', $sku->id)->exists();
        if ($ordered) {
            abort(response()->json([
                'error' => ['code' => 'SKU_HAS_ORDERS', 'message' => 'SKU sudah pernah di-order. Nonaktifkan, bukan hapus.'],
            ], 409));
        }
        $sku->delete();
    }

    /** @param array<int, array{url:string,is_primary?:bool,sort_order?:int}> $images */
    private function assertImages(array $images): void
    {
        if (count($images) < 1) {
            abort(response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Produk harus punya minimal 1 gambar.'],
            ], 422));
        }
    }

    /** @param array<int, array{url:string,is_primary?:bool,sort_order?:int}> $images */
    private function syncImages(Product $product, array $images): void
    {
        $rows = [];
        foreach (array_values($images) as $i => $img) {
            $rows[] = [
                'product_id' => $product->id,
                'url'        => $img['url'],
                'is_primary' => (bool) ($img['is_primary'] ?? ($i === 0)),
                'sort_order' => (int) ($img['sort_order'] ?? $i),
                'created_at' => now(),
            ];
        }
        DB::table('product_images')->insert($rows);
    }
}
