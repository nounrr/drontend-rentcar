<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = VehicleCategory::query()
            ->withCount('vehicles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (VehicleCategory $category) => $category));
        }

        $categories = $query->get();

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vehicle_categories,name'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = VehicleCategory::create($validated);

        return response()->json([
            'message' => 'Vehicle category created successfully.',
            'category' => $category->loadCount('vehicles'),
        ], 201);
    }

    public function show(VehicleCategory $vehicleCategory): JsonResponse
    {
        return response()->json($vehicleCategory->loadCount('vehicles'));
    }

    public function update(Request $request, VehicleCategory $vehicleCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('vehicle_categories', 'name')->ignore($vehicleCategory->id)],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $vehicleCategory->update($validated);

        return response()->json([
            'message' => 'Vehicle category updated successfully.',
            'category' => $vehicleCategory->fresh()->loadCount('vehicles'),
        ]);
    }

    public function destroy(VehicleCategory $vehicleCategory): JsonResponse
    {
        abort_if($vehicleCategory->vehicles()->exists(), 422, 'Cette categorie contient des vehicules.');

        $vehicleCategory->delete();

        return response()->json(['message' => 'Vehicle category deleted successfully.']);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:vehicle_categories,id'],
        ]);

        $blocked = VehicleCategory::query()
            ->whereIn('id', $validated['category_ids'])
            ->whereHas('vehicles')
            ->exists();

        abort_if($blocked, 422, 'Certaines categories contiennent des vehicules.');

        $deletedCount = VehicleCategory::query()
            ->whereIn('id', $validated['category_ids'])
            ->delete();

        return response()->json([
            'message' => 'Vehicle categories deleted successfully.',
            'deleted_count' => $deletedCount,
        ]);
    }
}
