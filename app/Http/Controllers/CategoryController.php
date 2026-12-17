<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\PolicyCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = PolicyCategory::with(['parent', 'children'])
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:policy_categories,id',
        ]);

        $category = PolicyCategory::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug(Str::slug($validated['name'])),
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        return (new CategoryResource($category->load(['parent', 'children'])))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, PolicyCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => [
                'nullable',
                Rule::exists('policy_categories', 'id')->where(fn ($q) => $q->whereKeyNot($category->id)),
            ],
        ]);

        if (! empty($validated['parent_id']) && $this->wouldCycle($category, (int) $validated['parent_id'])) {
            return response()->json(['message' => 'A category cannot be its own ancestor.'], 422);
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug(Str::slug($validated['name']), $category->id),
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        return new CategoryResource($category->fresh(['parent', 'children']));
    }

    public function destroy(PolicyCategory $category)
    {
        if ($category->children()->exists() || $category->policies()->exists()) {
            return response()->json([
                'message' => 'Category cannot be deleted while it has subcategories or policies.',
            ], 409);
        }

        $category->delete();

        return response()->json(null, 204);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = $base !== '' ? $base : 'category';
        $candidate = $slug;
        $suffix = 2;

        while (PolicyCategory::query()
            ->where('slug', $candidate)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function wouldCycle(PolicyCategory $category, int $proposedParentId): bool
    {
        $currentId = $proposedParentId;

        while ($currentId) {
            if ($currentId === $category->id) {
                return true;
            }

            $currentId = PolicyCategory::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }
}
