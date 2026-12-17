<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(): JsonResponse
    {
        $q = Tag::query()->orderBy('type')->orderBy('name');
        if (request()->filled('type')) $q->where('type', request()->query('type'));
        return response()->json(['data' => $q->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:50'],
            'type'      => ['required', Rule::in(['difficulty', 'material', 'other'])],
            'is_active' => ['nullable', 'boolean'],
        ]);
        // unique (type,name)
        $exists = Tag::where('type', $data['type'])->where('name', $data['name'])->exists();
        if ($exists) {
            return response()->json(['error' => ['code' => 'TAG_EXISTS', 'message' => 'Tag dengan tipe dan nama ini sudah ada.']], 409);
        }
        $tag = Tag::create($data);
        return response()->json(['data' => $tag], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $tag = Tag::find($id);
        if (! $tag) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Tag tidak ditemukan.']], 404);

        $data = $request->validate([
            'name'      => ['sometimes', 'required', 'string', 'max:50'],
            'type'      => ['sometimes', 'required', Rule::in(['difficulty', 'material', 'other'])],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $type = $data['type'] ?? $tag->type;
        $name = $data['name'] ?? $tag->name;
        $dup = Tag::where('type', $type)->where('name', $name)->where('id', '!=', $tag->id)->exists();
        if ($dup) {
            return response()->json(['error' => ['code' => 'TAG_EXISTS', 'message' => 'Tag dengan tipe dan nama ini sudah ada.']], 409);
        }
        $tag->update($data);
        return response()->json(['data' => $tag->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $tag = Tag::find($id);
        if (! $tag) return response()->json(['error' => ['code' => 'NOT_FOUND', 'message' => 'Tag tidak ditemukan.']], 404);
        $tag->delete();
        return response()->json(['data' => null]);
    }
}
