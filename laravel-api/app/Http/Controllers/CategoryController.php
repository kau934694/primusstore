<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(): JsonResponse
    {
        $items = Category::query()->with('parent:id,name')->orderBy('name')->get();
        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100', 'unique:categories,name'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->catalog->assertCategoryLevel($data['parent_id'] ?? null);
        $cat = Category::create($data);
        return response()->json(['data' => $cat], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $cat = Category::find($id);
        if (! $cat) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Kategori tidak ditemukan.']], 404);

        $data = $request->validate([
            'name'      => ['sometimes', 'required', 'string', 'max:100', 'unique:categories,name,'.$cat->id],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if (array_key_exists('parent_id', $data)) {
            // jangan jadikan diri sendiri parent
            if ($data['parent_id'] == $cat->id) {
                return response()->json(['error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Kategori tidak boleh menjadi parent dirinya sendiri.']], 422);
            }
            $this->catalog->assertCategoryLevel($data['parent_id']);
        }
        $cat->update($data);
        return response()->json(['data' => $cat->fresh('parent')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $cat = Category::find($id);
        if (! $cat) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Kategori tidak ditemukan.']], 404);
        $this->catalog->deleteCategory($cat);
        return response()->json(['data' => null]);
    }
}
