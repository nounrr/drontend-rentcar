<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private const PHONE_REGEX = '/^[+0-9\\s-]{8,20}$/';

    public function index(Request $request): JsonResponse
    {
        $query = Customer::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('nationality', 'like', "%{$search}%")
                        ->orWhere('cin', 'like', "%{$search}%")
                        ->orWhere('passport', 'like', "%{$search}%")
                        ->orWhere('driving_license_number', 'like', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (Customer $customer) => $this->serializeCustomer($customer)));
        }

        $customers = $query->get()->map(fn (Customer $customer) => $this->serializeCustomer($customer));

        return response()->json($customers);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedCustomer($request);
        $validated['password'] = $validated['password'] ?? 'password';

        $this->storeUploads($request, $validated);

        $customer = Customer::create($validated);

        return response()->json([
            'message' => 'Customer created successfully.',
            'customer' => $this->serializeCustomer($customer->fresh()),
        ], 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json($this->serializeCustomer($customer));
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $validated = $this->validatedCustomer($request, $customer);

        if (($validated['remove_driving_license_scan'] ?? false) && $customer->driving_license_scan_path) {
            Storage::disk('public')->delete($customer->driving_license_scan_path);
            $validated['driving_license_scan_path'] = null;
        }

        if (($validated['remove_driving_license_back_scan'] ?? false) && $customer->driving_license_back_scan_path) {
            Storage::disk('public')->delete($customer->driving_license_back_scan_path);
            $validated['driving_license_back_scan_path'] = null;
        }

        if (($validated['remove_identity_document_scan'] ?? false) && $customer->identity_document_scan_path) {
            Storage::disk('public')->delete($customer->identity_document_scan_path);
            $validated['identity_document_scan_path'] = null;
        }

        if (($validated['remove_identity_document_back_scan'] ?? false) && $customer->identity_document_back_scan_path) {
            Storage::disk('public')->delete($customer->identity_document_back_scan_path);
            $validated['identity_document_back_scan_path'] = null;
        }

        unset(
            $validated['remove_driving_license_scan'],
            $validated['remove_driving_license_back_scan'],
            $validated['remove_identity_document_scan'],
            $validated['remove_identity_document_back_scan'],
        );

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $this->storeUploads($request, $validated, $customer);
        $customer->update($validated);

        return response()->json([
            'message' => 'Customer updated successfully.',
            'customer' => $this->serializeCustomer($customer->fresh()),
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->deleteCustomerFiles($customer);
        $customer->delete();

        return response()->json([
            'message' => 'Customer deleted successfully.',
        ]);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['integer', 'exists:customers,id'],
        ]);

        $customers = Customer::query()->whereIn('id', $validated['customer_ids'])->get();
        $customers->each(fn (Customer $customer) => $this->deleteCustomerFiles($customer));

        $deletedCount = Customer::query()->whereIn('id', $validated['customer_ids'])->delete();

        return response()->json([
            'message' => 'Customers deleted successfully.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['integer', 'exists:customers,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $updatedCount = Customer::query()
            ->whereIn('id', $validated['customer_ids'])
            ->update(['is_active' => $validated['is_active']]);

        return response()->json([
            'message' => 'Customer statuses updated successfully.',
            'updated_count' => $updatedCount,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCustomer(Request $request, ?Customer $customer = null): array
    {
        $customerId = $customer?->id;

        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:'.self::PHONE_REGEX],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customerId)],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:255'],
            'nationality' => ['required', 'string', 'max:255'],
            'cin' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'cin')->ignore($customerId)],
            'passport' => ['nullable', 'string', 'max:50', Rule::unique('customers', 'passport')->ignore($customerId)],
            'driving_license_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'driving_license_number')->ignore($customerId),
            ],
            'driving_license_issued_at' => ['required', 'date'],
            'driving_license_expires_at' => ['required', 'date', 'after:driving_license_issued_at'],
            'driving_license_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'driving_license_back_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'identity_document_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'identity_document_back_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'password' => [$customer ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'remove_driving_license_scan' => ['nullable', 'boolean'],
            'remove_driving_license_back_scan' => ['nullable', 'boolean'],
            'remove_identity_document_scan' => ['nullable', 'boolean'],
            'remove_identity_document_back_scan' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storeUploads(Request $request, array &$validated, ?Customer $customer = null): void
    {
        if ($request->hasFile('driving_license_scan')) {
            if ($customer?->driving_license_scan_path) {
                Storage::disk('public')->delete($customer->driving_license_scan_path);
            }

            $validated['driving_license_scan_path'] = $request
                ->file('driving_license_scan')
                ?->store('customer-documents/driving-licenses', 'public');
        }

        if ($request->hasFile('driving_license_back_scan')) {
            if ($customer?->driving_license_back_scan_path) {
                Storage::disk('public')->delete($customer->driving_license_back_scan_path);
            }

            $validated['driving_license_back_scan_path'] = $request
                ->file('driving_license_back_scan')
                ?->store('customer-documents/driving-licenses', 'public');
        }

        if ($request->hasFile('identity_document_scan')) {
            if ($customer?->identity_document_scan_path) {
                Storage::disk('public')->delete($customer->identity_document_scan_path);
            }

            $validated['identity_document_scan_path'] = $request
                ->file('identity_document_scan')
                ?->store('customer-documents/identity-documents', 'public');
        }

        if ($request->hasFile('identity_document_back_scan')) {
            if ($customer?->identity_document_back_scan_path) {
                Storage::disk('public')->delete($customer->identity_document_back_scan_path);
            }

            $validated['identity_document_back_scan_path'] = $request
                ->file('identity_document_back_scan')
                ?->store('customer-documents/identity-documents', 'public');
        }

        unset(
            $validated['driving_license_scan'],
            $validated['driving_license_back_scan'],
            $validated['identity_document_scan'],
            $validated['identity_document_back_scan'],
        );
    }

    private function deleteCustomerFiles(Customer $customer): void
    {
        if ($customer->driving_license_scan_path) {
            Storage::disk('public')->delete($customer->driving_license_scan_path);
        }

        if ($customer->driving_license_back_scan_path) {
            Storage::disk('public')->delete($customer->driving_license_back_scan_path);
        }

        if ($customer->identity_document_scan_path) {
            Storage::disk('public')->delete($customer->identity_document_scan_path);
        }

        if ($customer->identity_document_back_scan_path) {
            Storage::disk('public')->delete($customer->identity_document_back_scan_path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCustomer(Customer $customer): array
    {
        return [
            ...$customer->toArray(),
            'driving_license_scan_url' => $customer->driving_license_scan_path
                ? Storage::disk('public')->url($customer->driving_license_scan_path)
                : null,
            'driving_license_back_scan_url' => $customer->driving_license_back_scan_path
                ? Storage::disk('public')->url($customer->driving_license_back_scan_path)
                : null,
            'identity_document_scan_url' => $customer->identity_document_scan_path
                ? Storage::disk('public')->url($customer->identity_document_scan_path)
                : null,
            'identity_document_back_scan_url' => $customer->identity_document_back_scan_path
                ? Storage::disk('public')->url($customer->identity_document_back_scan_path)
                : null,
        ];
    }
}
