<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserAccessController extends Controller
{
    private const MOROCCAN_PHONE_REGEX = '/^(?:(?:\\+212|0)(?:[\\s-])?[5-7](?:[\\s-]?\\d){8})$/';

    private const MOROCCAN_CIN_REGEX = '/^[A-Z]{1,2}\\d{4,8}$/i';

    public function index(): JsonResponse
    {
        $users = User::query()
            ->with(['roles', 'permissions'])
            ->orderBy('name')
            ->get();

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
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
