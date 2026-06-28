<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    private const PHONE_REGEX = '/^[+0-9\\s-]{8,20}$/';

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:'.self::PHONE_REGEX],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers,email'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:255'],
            'nationality' => ['required', 'string', 'max:255'],
            'cin' => [
                Rule::requiredIf(fn (): bool => $this->isMoroccanNationality($request->string('nationality')->toString())),
                'nullable',
                'string',
                'max:20',
                'unique:customers,cin',
            ],
            'passport' => [
                Rule::requiredIf(fn (): bool => ! $this->isMoroccanNationality($request->string('nationality')->toString())),
                'nullable',
                'string',
                'max:50',
                'unique:customers,passport',
            ],
            'driving_license_number' => ['required', 'string', 'max:50', 'unique:customers,driving_license_number'],
            'driving_license_issued_at' => ['required', 'date'],
            'driving_license_expires_at' => ['required', 'date', 'after:driving_license_issued_at'],
            'driving_license_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'identity_document_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($request->hasFile('driving_license_scan')) {
            $validated['driving_license_scan_path'] = $request
                ->file('driving_license_scan')
                ?->store('customer-documents/driving-licenses', 'public');
        }

        if ($request->hasFile('identity_document_scan')) {
            $validated['identity_document_scan_path'] = $request
                ->file('identity_document_scan')
                ?->store('customer-documents/identity-documents', 'public');
        }

        unset($validated['driving_license_scan'], $validated['identity_document_scan']);

        $customer = Customer::create($validated);

        $token = $customer->createToken('customer-api-token')->plainTextToken;

        return response()->json([
            'message' => 'Customer registered successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'customer' => $customer,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $customer = Customer::where('email', $validated['email'])->first();

        if (! $customer || ! Hash::check($validated['password'], $customer->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $token = $customer->createToken('customer-api-token')->plainTextToken;

        return response()->json([
            'message' => 'Customer logged in successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'customer' => $customer,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::broker('customers')->sendResetLink([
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

        $status = Password::broker('customers')->reset(
            $validated,
            function (Customer $customer, string $password): void {
                $customer->forceFill([
                    'password' => $password,
                ])->save();

                event(new PasswordReset($customer));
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
        if (! $request->user() instanceof Customer) {
            return response()->json([
                'message' => 'Unauthorized token for customers endpoint.',
            ], 403);
        }

        return response()->json($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        if (! $request->user() instanceof Customer) {
            return response()->json([
                'message' => 'Unauthorized token for customers endpoint.',
            ], 403);
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Customer logged out successfully.',
        ]);
    }

    private function isMoroccanNationality(string $nationality): bool
    {
        return in_array(strtolower(trim($nationality)), [
            'maroc',
            'marocain',
            'marocaine',
            'moroccan',
            'morocco',
        ], true);
    }
}
