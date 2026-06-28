<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Role::query()
            ->with('permissions')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (Role $role) => $role));
        }

        $roles = $query->get();

        return response()->json($roles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permission_names' => ['nullable', 'array'],
            'permission_names.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permission_names'] ?? []);

        return response()->json([
            'message' => 'Role created successfully.',
            'role' => $role->load('permissions'),
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json($role->load('permissions'));
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'permission_names' => ['nullable', 'array'],
            'permission_names.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update([
            'name' => $validated['name'],
        ]);

        if (array_key_exists('permission_names', $validated)) {
            $role->syncPermissions($validated['permission_names']);
        }

        return response()->json([
            'message' => 'Role updated successfully.',
            'role' => $role->fresh()->load('permissions'),
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return response()->json([
            'message' => 'Role deleted successfully.',
        ]);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_names' => ['required', 'array'],
            'permission_names.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->syncPermissions($validated['permission_names']);

        return response()->json([
            'message' => 'Role permissions synced successfully.',
            'role' => $role->fresh()->load('permissions'),
        ]);
    }
}
