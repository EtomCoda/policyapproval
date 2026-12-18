<?php

namespace App\Http\Controllers;

use App\Http\Resources\PolicyTypeResource;
use App\Models\PolicyType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PolicyTypeController extends Controller
{
    public function index()
    {
        return PolicyTypeResource::collection(
            PolicyType::orderBy('name')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $type = PolicyType::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug(Str::slug($validated['name'])),
            'description' => $validated['description'] ?? null,
        ]);

        return (new PolicyTypeResource($type))->response()->setStatusCode(201);
    }

    public function update(Request $request, PolicyType $policyType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $policyType->update([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug(Str::slug($validated['name']), $policyType->id),
            'description' => $validated['description'] ?? null,
        ]);

        return new PolicyTypeResource($policyType->fresh());
    }

    public function destroy(PolicyType $policyType)
    {
        if ($policyType->policies()->exists()) {
            return response()->json([
                'message' => 'Policy type cannot be deleted while policies use it.',
            ], 409);
        }

        $policyType->delete();

        return response()->json(null, 204);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = $base !== '' ? $base : 'policy-type';
        $candidate = $slug;
        $suffix = 2;

        while (PolicyType::query()
            ->where('slug', $candidate)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }
}
