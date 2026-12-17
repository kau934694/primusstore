<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CatalogService;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 24), 100);
        $q = Product::query()->with(['category:id,name', 'images', 'variants.skus']);

        if ($request->filled('q')) {
            $term = '%'.substr(trim((string) $request->query('q')), 0, 100).'%';
            $q->where(function ($w) use ($term) {
                $w->where('products.name', 'like', $term)
                    ->orWhere('products.description', 'like', $term)
                    ->orWhereHas('skus', fn ($s) => $s->where('skus.code', 'like', $term));
            });
        }
        if ($request->filled('category_id')) $q->where('products.category_id', $request->query('category_id'));
        if ($request->filled('status')) $q->where('products.status', $request->query('status'));
        if ($request->query('active_only', '1') === '1') $q->where('products.is_active', true);

        $p = $q->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $p->items(),
            'meta' => ['pagination' => [
                'page' => $p->currentPage(), 'per_page' => $p->perPage(),
                'total' => $p->total(), 'last_page' => $p->lastPage(),
            ]],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $product = Product::with(['category:id,name,parent_id', 'images', 'variants.tags', 'variants.skus'])
            ->find($id);

        if (! $product || ($request->query('active_only', '1') === '1' && ! $product->is_active)) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);
        }

        // stok real-time per SKU (sudah ada di skus.stock_qty; tampilkan apa adanya)
        return response()->json(['data' => $product]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'max:2048'],
        ]);

        $path = $data['image']->store('product-images', 'public');

        return response()->json(['data' => ['url' => '/storage/'.$path]], 201);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price'       => ['required', 'integer', 'min:0'], // Rp bulat (A1)
            'weight_grams'=> ['required', 'integer', 'min:0'],
            'status'      => ['nullable', 'in:active,inactive'],
            'is_active'   => ['nullable', 'boolean'],
            'images'      => ['required', 'array', 'min:1'],
            'images.*.url'        => ['required', 'string', 'max:255'],
            'images.*.is_primary' => ['nullable', 'boolean'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $images = $data['images'];
        unset($data['images']);
        $product = $this->catalog->createProduct($data, $images);

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);
        }

        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'price'       => ['sometimes', 'required', 'integer', 'min:0'],
            'weight_grams'=> ['sometimes', 'required', 'integer', 'min:0'],
            'status'      => ['nullable', 'in:active,inactive'],
            'is_active'   => ['nullable', 'boolean'],
            'images'      => ['nullable', 'array', 'min:1'],
            'images.*.url'        => ['required_with:images', 'string', 'max:255'],
            'images.*.is_primary' => ['nullable', 'boolean'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $images = $data['images'] ?? null;
        unset($data['images']);
        $product = $this->catalog->updateProduct($product, $data, $images);

        return response()->json(['data' => $product]);
    }

    public function search(Request $request, SearchService $search): JsonResponse
    {
        $p = $search->search([
            'q'          => $request->query('q'),
            'category'   => $request->query('category'),
            'difficulty' => $request->query('difficulty'),
            'material'   => $request->query('material'),
            'min_price'  => $request->query('min_price'),
            'max_price'  => $request->query('max_price'),
            'in_stock'   => $request->boolean('in_stock'),
            'per_page'   => $request->query('per_page', 24),
            'page'       => $request->query('page', 1),
        ]);

        return response()->json([
            'data' => $p->items(),
            'meta' => ['pagination' => [
                'page' => $p->currentPage(),
                'per_page' => $p->perPage(),
                'total' => $p->total(),
                'last_page' => $p->lastPage(),
            ]],
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::find($id);
        if (! $product) {
            return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Produk tidak ditemukan.']], 404);
        }
        $this->catalog->deleteProduct($product);
        return response()->json(['data' => null]);
    }
}
