<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleMileageHistory;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Vehicle::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('color', 'like', "%{$search}%")
                        ->orWhere('chassis_number', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('vehicle_category_id'), fn ($query) => $query->where('vehicle_category_id', $request->integer('vehicle_category_id')))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (Vehicle $vehicle) => $this->serializeVehicle($vehicle)));
        }

        $vehicles = $query->get()->map(fn (Vehicle $vehicle) => $this->serializeVehicle($vehicle));

        return response()->json($vehicles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedVehicle($request);
        $this->storeUploads($request, $validated);

        $vehicle = Vehicle::create($validated);
        $this->recordMileageHistory(
            vehicle: $vehicle,
            oldMileage: 0,
            newMileage: (int) $vehicle->current_mileage,
            source: 'vehicle_create',
            notes: 'Kilometrage initial du vehicule.',
            userId: $request->user()?->id,
        );

        return response()->json([
            'message' => 'Vehicle created successfully.',
            'vehicle' => $this->serializeVehicle($vehicle->fresh()->load('category')),
        ], 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        return response()->json($this->serializeVehicle($vehicle->load('category')));
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $validated = $this->validatedVehicle($request, $vehicle);

        if ($request->boolean('remove_registration_card_document') && $vehicle->registration_card_document_path) {
            Storage::disk('public')->delete($vehicle->registration_card_document_path);
            $validated['registration_card_document_path'] = null;
        }

        if ($request->boolean('remove_insurance_document') && $vehicle->insurance_document_path) {
            Storage::disk('public')->delete($vehicle->insurance_document_path);
            $validated['insurance_document_path'] = null;
        }

        if ($request->boolean('remove_photos')) {
            foreach ($vehicle->photos ?? [] as $photo) {
                Storage::disk('public')->delete($photo);
            }
            $validated['photos'] = [];
        }

        $this->storeUploads($request, $validated, $vehicle);
        $oldMileage = (int) $vehicle->current_mileage;
        $vehicle->update($validated);

        $newMileage = (int) $vehicle->current_mileage;
        if ($oldMileage !== $newMileage) {
            $this->recordMileageHistory(
                vehicle: $vehicle,
                oldMileage: $oldMileage,
                newMileage: $newMileage,
                source: 'manual_update',
                notes: 'Mise a jour manuelle du kilometrage vehicule.',
                userId: $request->user()?->id,
            );
        }

        return response()->json([
            'message' => 'Vehicle updated successfully.',
            'vehicle' => $this->serializeVehicle($vehicle->fresh()->load('category')),
        ]);
    }

    public function mileageHistory(Vehicle $vehicle): JsonResponse
    {
        $history = $vehicle->mileageHistories()
            ->with([
                'reservation:id,client_id,start_date,end_date',
                'reservation.client:id,full_name',
                'oilChange:id,performed_at,reference',
                'createdBy:id,name',
            ])
            ->get()
            ->map(fn (VehicleMileageHistory $item) => [
                'id' => $item->id,
                'vehicle_id' => $item->vehicle_id,
                'reservation_id' => $item->reservation_id,
                'oil_change_id' => $item->oil_change_id,
                'old_mileage_km' => $item->old_mileage_km,
                'new_mileage_km' => $item->new_mileage_km,
                'distance_km' => $item->distance_km,
                'source' => $item->source,
                'notes' => $item->notes,
                'recorded_at' => $item->recorded_at?->toISOString(),
                'created_at' => $item->created_at?->toISOString(),
                'reservation' => $item->reservation ? [
                    'id' => $item->reservation->id,
                    'start_date' => $item->reservation->start_date?->toDateString(),
                    'end_date' => $item->reservation->end_date?->toDateString(),
                    'client' => $item->reservation->client ? [
                        'id' => $item->reservation->client->id,
                        'full_name' => $item->reservation->client->full_name,
                    ] : null,
                ] : null,
                'oil_change' => $item->oilChange ? [
                    'id' => $item->oilChange->id,
                    'performed_at' => $item->oilChange->performed_at?->toDateString(),
                    'reference' => $item->oilChange->reference,
                ] : null,
                'created_by_user' => $item->createdBy
                    ? ['id' => $item->createdBy->id, 'name' => $item->createdBy->name]
                    : null,
            ]);

        return response()->json($history);
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->deleteVehicleFiles($vehicle);
        $vehicle->delete();

        return response()->json(['message' => 'Vehicle deleted successfully.']);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['integer', 'exists:vehicles,id'],
        ]);

        $vehicles = Vehicle::query()->whereIn('id', $validated['vehicle_ids'])->get();
        $vehicles->each(fn (Vehicle $vehicle) => $this->deleteVehicleFiles($vehicle));
        $deletedCount = Vehicle::query()->whereIn('id', $validated['vehicle_ids'])->delete();

        return response()->json([
            'message' => 'Vehicles deleted successfully.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['integer', 'exists:vehicles,id'],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $updatedCount = Vehicle::query()
            ->whereIn('id', $validated['vehicle_ids'])
            ->update(['status' => $validated['status']]);

        return response()->json([
            'message' => 'Vehicle statuses updated successfully.',
            'updated_count' => $updatedCount,
        ]);
    }

    private function validatedVehicle(Request $request, ?Vehicle $vehicle = null): array
    {
        $vehicleId = $vehicle?->id;

        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'registration_number')->ignore($vehicleId)],
            'brand' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'vehicle_category_id' => ['nullable', 'integer', 'exists:vehicle_categories,id'],
            'color' => ['nullable', 'string', 'max:100'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:80'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'transmission' => ['nullable', 'string', 'max:50'],
            'current_mileage' => ['nullable', 'integer', 'min:0'],
            'oil_change_interval_km' => ['nullable', 'integer', 'min:1000'],
            'last_oil_change_km' => ['nullable', 'integer', 'min:0'],
            'last_oil_change_at' => ['nullable', 'date'],
            'daily_rental_price' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'max:50'],
            'is_subcontracted' => ['nullable', 'boolean'],
            'subcontract_start_date' => ['nullable', 'date'],
            'subcontract_end_date' => ['nullable', 'date', 'after_or_equal:subcontract_start_date'],
            'subcontract_daily_cost' => ['nullable', 'numeric', 'min:0'],
            'vehicle_photos' => ['nullable', 'array'],
            'vehicle_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'chassis_number' => ['nullable', 'string', 'max:100', Rule::unique('vehicles', 'chassis_number')->ignore($vehicleId)],
            'insurance_expires_at' => ['nullable', 'date'],
            'technical_inspection_expires_at' => ['nullable', 'date'],
            'tax_vignette_expires_at' => ['nullable', 'date'],
            'registration_card_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'insurance_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'remove_photos' => ['nullable', 'boolean'],
            'remove_registration_card_document' => ['nullable', 'boolean'],
            'remove_insurance_document' => ['nullable', 'boolean'],
        ]);

        return $this->withVehicleDefaults($validated, $vehicle);
    }

    private function withVehicleDefaults(array $validated, ?Vehicle $vehicle = null): array
    {
        $provided = $validated;
        $registrationNumber = $validated['registration_number'] ?? $vehicle?->registration_number ?? '';
        $defaultDocumentDate = now()->addYear()->toDateString();

        $validated['model'] ??= 'Non renseigne';
        $validated['year'] ??= now()->year;
        $validated['vehicle_category_id'] ??= $vehicle?->vehicle_category_id ?? $this->defaultVehicleCategoryId();
        $validated['color'] ??= 'Non renseignee';
        $validated['seats'] ??= 5;
        $validated['fuel_type'] ??= 'Essence';
        $validated['transmission'] ??= 'Manuelle';
        $validated['current_mileage'] ??= 0;
        $validated['oil_change_interval_km'] ??= 10000;
        $validated['deposit_amount'] ??= 0;
        $validated['status'] ??= 'available';
        $validated['chassis_number'] ??= $vehicle?->chassis_number ?? $this->defaultChassisNumber($registrationNumber);
        $validated['insurance_expires_at'] ??= $vehicle?->insurance_expires_at?->toDateString() ?? $defaultDocumentDate;
        $validated['technical_inspection_expires_at'] ??= $vehicle?->technical_inspection_expires_at?->toDateString() ?? $defaultDocumentDate;
        $validated['tax_vignette_expires_at'] ??= $vehicle?->tax_vignette_expires_at?->toDateString() ?? $defaultDocumentDate;
        $validated['missing_info'] = $this->missingInfo($provided, $vehicle);

        return $validated;
    }

    private function missingInfo(array $validated, ?Vehicle $vehicle = null): array
    {
        $current = $vehicle?->missing_info ?? [];
        $has = fn (string $key): bool => array_key_exists($key, $validated) && $validated[$key] !== null && $validated[$key] !== '';

        return [
            'oil_change' => ! ($has('last_oil_change_km') || $has('last_oil_change_at')) && ($current['oil_change'] ?? true),
            'insurance_expires_at' => ! $has('insurance_expires_at') && ($current['insurance_expires_at'] ?? true),
            'technical_inspection_expires_at' => ! $has('technical_inspection_expires_at') && ($current['technical_inspection_expires_at'] ?? true),
            'tax_vignette_expires_at' => ! $has('tax_vignette_expires_at') && ($current['tax_vignette_expires_at'] ?? true),
        ];
    }

    private function defaultChassisNumber(string $registrationNumber): string
    {
        $normalized = preg_replace('/[^A-Za-z0-9-]/', '-', $registrationNumber) ?: uniqid();

        return substr("AUTO-{$normalized}", 0, 100);
    }

    private function defaultVehicleCategoryId(): int
    {
        return (int) VehicleCategory::query()
            ->firstOrCreate(
                ['name' => 'Non classe'],
                ['description' => 'Categorie par defaut', 'is_active' => true],
            )
            ->id;
    }

    private function storeUploads(Request $request, array &$validated, ?Vehicle $vehicle = null): void
    {
        if (empty($validated['is_subcontracted'])) {
            $validated['is_subcontracted'] = false;
            $validated['subcontract_start_date'] = null;
            $validated['subcontract_end_date'] = null;
            $validated['subcontract_daily_cost'] = null;
        }

        if ($request->hasFile('vehicle_photos')) {
            $existingPhotos = $validated['photos'] ?? $vehicle?->photos ?? [];
            $newPhotos = [];

            foreach ($request->file('vehicle_photos', []) as $photo) {
                $newPhotos[] = $photo->store('vehicle-documents/photos', 'public');
            }

            $validated['photos'] = array_values([...$existingPhotos, ...$newPhotos]);
        }

        if ($request->hasFile('registration_card_document')) {
            if ($vehicle?->registration_card_document_path) {
                Storage::disk('public')->delete($vehicle->registration_card_document_path);
            }

            $validated['registration_card_document_path'] = $request
                ->file('registration_card_document')
                ?->store('vehicle-documents/registration-cards', 'public');
        }

        if ($request->hasFile('insurance_document')) {
            if ($vehicle?->insurance_document_path) {
                Storage::disk('public')->delete($vehicle->insurance_document_path);
            }

            $validated['insurance_document_path'] = $request
                ->file('insurance_document')
                ?->store('vehicle-documents/insurance', 'public');
        }

        unset(
            $validated['vehicle_photos'],
            $validated['registration_card_document'],
            $validated['insurance_document'],
            $validated['remove_photos'],
            $validated['remove_registration_card_document'],
            $validated['remove_insurance_document'],
        );
    }

    private function deleteVehicleFiles(Vehicle $vehicle): void
    {
        foreach ($vehicle->photos ?? [] as $photo) {
            Storage::disk('public')->delete($photo);
        }

        if ($vehicle->registration_card_document_path) {
            Storage::disk('public')->delete($vehicle->registration_card_document_path);
        }

        if ($vehicle->insurance_document_path) {
            Storage::disk('public')->delete($vehicle->insurance_document_path);
        }
    }

    private function recordMileageHistory(
        Vehicle $vehicle,
        int $oldMileage,
        int $newMileage,
        string $source,
        ?string $notes,
        ?int $userId,
    ): void {
        VehicleMileageHistory::create([
            'vehicle_id' => $vehicle->id,
            'old_mileage_km' => $oldMileage,
            'new_mileage_km' => $newMileage,
            'distance_km' => max(0, $newMileage - $oldMileage),
            'source' => $source,
            'notes' => $notes,
            'recorded_at' => now(),
            'created_by' => $userId,
        ]);
    }

    private function serializeVehicle(Vehicle $vehicle): array
    {
        $settings = AppSetting::alertSettings();
        $interval = (int) ($vehicle->oil_change_interval_km ?: 0);
        $lastKm = $vehicle->last_oil_change_km !== null ? (int) $vehicle->last_oil_change_km : null;
        $currentKm = (int) $vehicle->current_mileage;
        $oilAlertKm = max(1, (int) $settings['oil_change_alert_km']);

        $nextOilChangeKm = null;
        $kmRemaining = null;
        $status = 'unknown';

        $missingInfo = $vehicle->missing_info ?? [];

        if (! empty($missingInfo['oil_change']) || ($lastKm === null && $vehicle->last_oil_change_at === null)) {
            $missingInfo['oil_change'] = true;
            $interval = 0;
        }

        if ($interval > 0) {
            $baseline = $lastKm ?? 0;
            $nextOilChangeKm = $baseline + $interval;
            $kmRemaining = $nextOilChangeKm - $currentKm;

            if ($kmRemaining <= 0) {
                $status = 'overdue';
            } elseif ($kmRemaining <= $oilAlertKm) {
                $status = 'soon';
            } else {
                $status = 'ok';
            }
        }

        $documentAlerts = $this->documentAlerts($vehicle, $settings);

        return [
            ...$vehicle->toArray(),
            'photo_urls' => collect($vehicle->photos ?? [])
                ->map(fn (string $path) => Storage::disk('public')->url($path))
                ->values()
                ->all(),
            'registration_card_document_url' => $vehicle->registration_card_document_path
                ? Storage::disk('public')->url($vehicle->registration_card_document_path)
                : null,
            'insurance_document_url' => $vehicle->insurance_document_path
                ? Storage::disk('public')->url($vehicle->insurance_document_path)
                : null,
            'missing_info' => $missingInfo,
            'oil_change_status' => [
                'next_oil_change_km' => $nextOilChangeKm,
                'km_remaining' => $kmRemaining,
                'status' => $status,
            ],
            'document_alerts' => $documentAlerts,
            'document_alert_status' => $this->worstDocumentStatus($documentAlerts),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function documentAlerts(Vehicle $vehicle, array $settings): array
    {
        $missingInfo = $vehicle->missing_info ?? [];

        $documents = [
            ['key' => 'insurance', 'label' => 'Assurance', 'date' => $vehicle->insurance_expires_at, 'threshold' => (int) $settings['insurance_alert_days']],
            ['key' => 'technical_inspection', 'label' => 'Visite technique', 'date' => $vehicle->technical_inspection_expires_at, 'threshold' => (int) $settings['technical_inspection_alert_days']],
            ['key' => 'tax_vignette', 'label' => 'Vignette', 'date' => $vehicle->tax_vignette_expires_at, 'threshold' => (int) $settings['tax_vignette_alert_days']],
        ];

        return collect($documents)
            ->map(function (array $doc) use ($missingInfo): array {
                $missingKey = match ($doc['key']) {
                    'insurance' => 'insurance_expires_at',
                    'technical_inspection' => 'technical_inspection_expires_at',
                    'tax_vignette' => 'tax_vignette_expires_at',
                    default => $doc['key'],
                };

                if (! empty($missingInfo[$missingKey])) {
                    return [
                        'key' => $doc['key'],
                        'label' => $doc['label'],
                        'expires_at' => null,
                        'days_remaining' => null,
                        'alert_days' => (int) $doc['threshold'],
                        'status' => 'unknown',
                    ];
                }

                $date = $doc['date'];
                $thresholdDays = max(1, (int) $doc['threshold']);
                $daysRemaining = $date instanceof CarbonInterface
                    ? (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false)
                    : null;

                $status = 'unknown';
                if ($daysRemaining !== null) {
                    if ($daysRemaining < 0) {
                        $status = 'overdue';
                    } elseif ($daysRemaining <= $thresholdDays) {
                        $status = 'soon';
                    } else {
                        $status = 'ok';
                    }
                }

                return [
                    'key' => $doc['key'],
                    'label' => $doc['label'],
                    'expires_at' => $date instanceof CarbonInterface ? $date->toDateString() : null,
                    'days_remaining' => $daysRemaining,
                    'alert_days' => $thresholdDays,
                    'status' => $status,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $alerts
     */
    private function worstDocumentStatus(array $alerts): string
    {
        $statuses = collect($alerts)->pluck('status');

        if ($statuses->contains('overdue')) {
            return 'overdue';
        }

        if ($statuses->contains('soon')) {
            return 'soon';
        }

        if ($statuses->contains('unknown')) {
            return 'unknown';
        }

        return 'ok';
    }
}
