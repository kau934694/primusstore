<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VariantController extends Controller
{
    public function index(int $productId): JsonResponse
    {
        $product = Product::find($productId);
        if (! $product) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);

        $variants = $product->variants()->with('tags')->orderBy('id')->get();
        return response()->json(['data' => $variants]);
    }

    public function store(Request $request, int $productId): JsonResponse
    {
        $product = Product::find($productId);
        if (! $product) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'price'     => ['required', 'integer', 'min:0'], // Rp bulat (A1)
            'status'    => ['nullable', 'in:active,inactive'],
            'is_active' => ['nullable', 'boolean'],
            'tag_ids'   => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ]);

        $exists = ProductVariant::where('product_id', $product->id)->where('name', $data['name'])->exists();
        if ($exists) {
            return response()->json(['error' => ['code' => 'VARIANT_EXISTS', 'message' => 'Varian dengan nama ini sudah ada untuk produk ini.']], 409);
        }

        $tagIds = $data['tag_ids'] ?? [];
        unset($data['tag_ids']);
        $data['product_id'] = $product->id;
        $variant = ProductVariant::create($data);
        if ($tagIds) $variant->tags()->sync($tagIds);

        return response()->json(['data' => $variant->load('tags')], 201);
    }

    public function update(Request $request, int $productId, int $id): JsonResponse
    {
        $variant = ProductVariant::where('product_id', $productId)->find($id);
        if (! $variant) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Varian tidak ditemukan.']], 404);

        $data = $request->validate([
            'name'      => ['sometimes', 'required', 'string', 'max:100'],
            'price'     => ['sometimes', 'required', 'integer', 'min:0'],
            'status'    => ['nullable', 'in:active,inactive'],
            'is_active' => ['nullable', 'boolean'],
            'tag_ids'   => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ]);

        if (isset($data['name'])) {
            $dup = ProductVariant::where('product_id', $productId)->where('name', $data['name'])->where('id', '!=', $variant->id)->exists();
            if ($dup) return response()->json(['error' => ['code' => 'VARIANT_EXISTS', 'message' => 'Varian dengan nama ini sudah ada untuk produk ini.']], 409);
        }

        $tagIds = $data['tag_ids'] ?? null;
        unset($data['tag_ids']);
        $variant->update($data);
        if ($tagIds !== null) $variant->tags()->sync($tagIds);

        return response()->json(['data' => $variant->load('tags')]);
    }

    public function destroy(int $productId, int $id): JsonResponse
    {
        $variant = ProductVariant::where('product_id', $productId)->find($id);
        if (! $variant) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Varian tidak ditemukan.']], 404);
        // jangan hapus jika punya SKU yang ter-order? SKU adalah yang di-order; cek SKU
        $hasOrderedSku = \Illuminate\Support\Facades\DB::table('order_items')
            ->join('skus', 'skus.id', '=', 'order_items.sku_id')
            ->where('skus.variant_id', $variant->id)
            ->exists();
        if ($hasOrderedSku) {
            return response()->json(['error' => ['code' => 'VARIANT_HAS_ORDERS', 'message' => 'Varian sudah punya SKU yang di-order. Nonaktifkan, bukan hapus.']], 409);
        }
        $variant->delete();
        return response()->json(['data' => null]);
    }
}
