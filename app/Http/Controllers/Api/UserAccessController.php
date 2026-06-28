<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserAccessController extends Controller
{
    private const MOROCCAN_PHONE_REGEX = '/^(?:(?:\\+212|0)(?:[\\s-])?[5-7](?:[\\s-]?\\d){8})$/';

    private const MOROCCAN_CIN_REGEX = '/^[A-Z]{1,2}\\d{4,8}$/i';

    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->with(['roles', 'permissions'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (User $user) => $user));
        }

        $users = $query->get();

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'regex:'.self::MOROCCAN_PHONE_REGEX],
            'cin' => ['nullable', 'regex:'.self::MOROCCAN_CIN_REGEX, 'max:20', 'unique:users,cin'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'role_names' => ['nullable', 'array'],
            'role_names.*' => ['string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'cin' => $validated['cin'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        if (! empty($validated['role_names'])) {
            $user->syncRoles($validated['role_names']);
        }

        return response()->json([
            'message' => 'User created successfully.',
            'user' => $user->fresh()->load(['roles', 'permissions']),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->load(['roles', 'permissions']));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'regex:'.self::MOROCCAN_PHONE_REGEX],
            'cin' => [
                'nullable',
                'regex:'.self::MOROCCAN_CIN_REGEX,
                'max:20',
                Rule::unique('users', 'cin')->ignore($user->id),
            ],
            'job_title' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (array_key_exists('password', $validated) && empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user->fresh()->load(['roles', 'permissions']),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $deletedCount = User::query()
            ->whereIn('id', $validated['user_ids'])
            ->delete();

        return response()->json([
            'message' => 'Users deleted successfully.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function syncRoles(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role_names' => ['required', 'array'],
            'role_names.*' => ['string', 'exists:roles,name'],
        ]);

        $user->syncRoles($validated['role_names']);

        return response()->json([
            'message' => 'User roles synced successfully.',
            'user' => $user->fresh()->load(['roles', 'permissions']),
        ]);
    }

    public function syncPermissions(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'permission_names' => ['required', 'array'],
            'permission_names.*' => ['string', 'exists:permissions,name'],
        ]);

        $user->syncPermissions($validated['permission_names']);

        return response()->json([
            'message' => 'User direct permissions synced successfully.',
            'user' => $user->fresh()->load(['roles', 'permissions']),
        ]);
    }
}
