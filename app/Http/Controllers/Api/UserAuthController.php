<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserAuthController extends Controller
{
    private const MOROCCAN_PHONE_REGEX = '/^(?:(?:\\+212|0)(?:[\\s-])?[5-7](?:[\\s-]?\\d){8})$/';

    private const MOROCCAN_CIN_REGEX = '/^[A-Z]{1,2}\\d{4,8}$/i';

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'regex:'.self::MOROCCAN_PHONE_REGEX],
            'cin' => ['nullable', 'regex:'.self::MOROCCAN_CIN_REGEX, 'max:20', 'unique:users,cin'],
            'job_title' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create($validated);

        $token = $user->createToken('user-api-token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $token = $user->createToken('user-api-token')->plainTextToken;

        return response()->json([
            'message' => 'User logged in successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::broker('users')->sendResetLink([
            'email' => $validated['email'],
        ]);

        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return response()->json([
                'message' => 'If the account exists, a reset email has been sent.',
            ]);
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::broker('users')->reset(
            $validated,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        if (! $request->user() instanceof User) {
            return response()->json([
                'message' => 'Unauthorized token for users endpoint.',
            ], 403);
        }

        return response()->json($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        if (! $request->user() instanceof User) {
            return response()->json([
                'message' => 'Unauthorized token for users endpoint.',
            ], 403);
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'User logged out successfully.',
        ]);
    }
}
