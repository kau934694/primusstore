<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sku;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SkuController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(int $productId): JsonResponse
    {
        $product = Product::find($productId);
        if (! $product) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);
        return response()->json(['data' => $product->skus()->with('variant:id,name,price')->orderBy('id')->get()]);
    }

    public function store(Request $request, int $productId): JsonResponse
    {
        $product = Product::find($productId);
        if (! $product) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);

        $data = $request->validate([
            'code'       => ['required', 'string', 'max:40', 'unique:skus,code'],
            'variant_id' => ['required', 'integer'],
            'stock_qty'  => ['required', 'integer', 'min:0'], // stok per-SKU (A8/O2)
            'hpp'        => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $variant = $product->variants()->where('id', $data['variant_id'])->first();
        if (! $variant) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Varian tidak ditemukan untuk produk ini.']], 404);
        }

        $data['product_id'] = $product->id;
        $sku = Sku::create($data);
        return response()->json(['data' => $sku->load('variant:id,name,price')], 201);
    }

    public function update(Request $request, int $productId, int $id): JsonResponse
    {
        $sku = Sku::where('product_id', $productId)->find($id);
        if (! $sku) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'SKU tidak ditemukan.']], 404);

        $data = $request->validate([
            'code'       => ['sometimes', 'required', 'string', 'max:40', 'unique:skus,code,'.$sku->id],
            'variant_id' => ['sometimes', 'required', 'integer'],
            'stock_qty'  => ['sometimes', 'required', 'integer', 'min:0'],
            'hpp'        => ['nullable', 'integer', 'min:0'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        if (isset($data['variant_id'])) {
            $variant = Product::find($productId)?->variants()->where('id', $data['variant_id'])->first();
            if (! $variant) {
                return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Varian tidak ditemukan untuk produk ini.']], 404);
            }
        }

        $sku->update($data);
        return response()->json(['data' => $sku->fresh('variant:id,name,price')]);
    }

    public function destroy(int $productId, int $id): JsonResponse
    {
        $sku = Sku::where('product_id', $productId)->find($id);
        if (! $sku) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'SKU tidak ditemukan.']], 404);
        $this->catalog->deleteSku($sku); // 409 jika sudah ter-order
        return response()->json(['data' => null]);
    }
}
