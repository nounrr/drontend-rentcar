<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Vehicle;
use App\Models\VehicleMileageHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['client', 'vehicle', 'createdBy', 'payments'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->whereHas('client', function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })->orWhereHas('vehicle', function ($q) use ($search) {
                    $q->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('reservation_status'), fn ($q) => $q->where('reservation_status', $request->reservation_status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('start_date'), fn ($q) => $q->where('start_date', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn ($q) => $q->where('end_date', '<=', $request->end_date))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (Reservation $r) => $this->serialize($r)));
        }

        $reservations = $query->get()->map(fn (Reservation $r) => $this->serialize($r));

        return response()->json($reservations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());

        // Vérification disponibilité véhicule
        $this->assertVehicleAvailable(
            $validated['vehicle_id'],
            $validated['start_date'],
            $validated['end_date']
        );

        // Inline client creation
        if (! empty($validated['new_client'])) {
            $clientData = $validated['new_client'];
            $clientData['password'] = $clientData['password'] ?? 'password';
            $this->storeNewClientUploads($request, $clientData);
            $client = Customer::create($clientData);
            $validated['client_id'] = $client->id;
        }

        unset($validated['new_client']);

        $depositMethod = $validated['deposit_payment_method'] ?? 'cash';
        unset($validated['deposit_payment_method']);

        $validated['created_by'] = $request->user()?->id;
        $validated['total_days'] = $this->calcDays($validated['start_date'], $validated['end_date']);
        $validated['total_amount'] = $validated['total_days'] * $validated['price_per_day'];

        $reservation = Reservation::create($validated);

        $depositAmount = (float) ($validated['deposit_amount'] ?? 0);
        if ($depositAmount > 0) {
            Payment::create([
                'reservation_id' => $reservation->id,
                'amount'         => $depositAmount,
                'type'           => 'deposit',
                'method'         => $depositMethod,
                'paid_at'        => now()->toDateString(),
                'notes'          => 'Acompte initial enregistre a la creation de la reservation.',
                'created_by'     => $request->user()?->id,
            ]);
        }

        $reservation->load(['client', 'vehicle', 'createdBy', 'payments']);

        return response()->json([
            'message' => 'Reservation created successfully.',
            'reservation' => $this->serialize($reservation),
        ], 201);
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $reservation->load(['client', 'vehicle', 'createdBy', 'payments']);

        return response()->json($this->serialize($reservation));
    }

    public function update(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate($this->rules($reservation));
        unset($validated['new_client'], $validated['deposit_payment_method']);

        // Vérification disponibilité si les dates ou le véhicule changent
        $vehicleId = $validated['vehicle_id'] ?? $reservation->vehicle_id;
        $startDate = $validated['start_date'] ?? $reservation->start_date->toDateString();
        $endDate   = $validated['end_date']   ?? $reservation->end_date->toDateString();

        $datesOrVehicleChanged =
            isset($validated['vehicle_id'], $validated['start_date'], $validated['end_date']);

        if ($datesOrVehicleChanged) {
            $this->assertVehicleAvailable($vehicleId, $startDate, $endDate, $reservation->id);
        }

        if (isset($validated['start_date'], $validated['end_date'])) {
            $validated['total_days'] = $this->calcDays($validated['start_date'], $validated['end_date']);
        }

        if (isset($validated['price_per_day'])) {
            $days = $validated['total_days'] ?? $reservation->total_days;
            $validated['total_amount'] = $days * $validated['price_per_day'];
        }

        $reservation->update($validated);

        return response()->json([
            'message' => 'Reservation updated successfully.',
            'reservation' => $this->serialize($reservation->fresh(['client', 'vehicle', 'createdBy', 'payments'])),
        ]);
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $reservation->delete();

        return response()->json(['message' => 'Reservation deleted successfully.']);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reservation_ids' => ['required', 'array', 'min:1'],
            'reservation_ids.*' => ['integer', 'exists:reservations,id'],
        ]);

        $deleted = Reservation::whereIn('id', $validated['reservation_ids'])->delete();

        return response()->json(['message' => 'Reservations deleted.', 'deleted_count' => $deleted]);
    }

    public function updateStatus(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'reservation_status' => ['required', Rule::in(['pending', 'confirmed', 'active', 'completed', 'cancelled'])],
        ]);

        $reservation->update($validated);

        return response()->json([
            'message' => 'Status updated.',
            'reservation' => $this->serialize($reservation->fresh(['client', 'vehicle', 'createdBy'])),
        ]);
    }

    public function complete(Request $request, Reservation $reservation): JsonResponse
    {
        $validated = $request->validate([
            'return_mileage_km' => ['required', 'integer', 'min:0'],
            'return_notes' => ['nullable', 'string'],
        ]);

        $reservation->load('vehicle');
        $vehicle = $reservation->vehicle;

        if ($vehicle && (int) $validated['return_mileage_km'] < (int) $vehicle->current_mileage) {
            abort(response()->json([
                'message' => 'Le kilometrage de retour ne peut pas etre inferieur au kilometrage actuel du vehicule ('
                    . number_format((float) $vehicle->current_mileage, 0, ',', ' ') . ' km).',
            ], 422));
        }

        DB::transaction(function () use ($reservation, $vehicle, $validated, $request): void {
            $startMileage = $vehicle ? (int) $vehicle->current_mileage : (int) ($reservation->start_mileage_km ?? 0);
            $returnMileage = (int) $validated['return_mileage_km'];
            $drivenMileage = max(0, $returnMileage - $startMileage);

            if ($vehicle) {
                $vehicle->current_mileage = $returnMileage;
                $vehicle->save();

                VehicleMileageHistory::create([
                    'vehicle_id' => $vehicle->id,
                    'reservation_id' => $reservation->id,
                    'old_mileage_km' => $startMileage,
                    'new_mileage_km' => $returnMileage,
                    'distance_km' => $drivenMileage,
                    'source' => 'reservation_return',
                    'notes' => 'Cloture reservation #' . $reservation->id,
                    'recorded_at' => now(),
                    'created_by' => $request->user()?->id,
                ]);
            }

            $update = [
                'reservation_status' => 'completed',
                'start_mileage_km' => $startMileage,
                'return_mileage_km' => $returnMileage,
                'driven_mileage_km' => $drivenMileage,
            ];

            if (! empty($validated['return_notes'])) {
                $existing = trim((string) $reservation->notes);
                $line = '[Retour ' . now()->toDateString() . ' - ' . $returnMileage . ' km - ' . $drivenMileage . ' km parcourus] ' . $validated['return_notes'];
                $update['notes'] = $existing === '' ? $line : $existing . "\n" . $line;
            }

            $reservation->update($update);
        });

        return response()->json([
            'message' => 'Reservation cloturee avec succes.',
            'reservation' => $this->serialize($reservation->fresh(['client', 'vehicle', 'createdBy', 'payments'])),
        ]);
    }

    private function rules(?Reservation $reservation = null): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:customers,id'],
            'new_client' => ['nullable', 'array'],
            'new_client.full_name' => ['required_with:new_client', 'string', 'max:255'],
            'new_client.phone' => ['required_with:new_client', 'string', 'max:30'],
            'new_client.email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'new_client.address' => ['nullable', 'string'],
            'new_client.city' => ['nullable', 'string', 'max:100'],
            'new_client.nationality' => ['nullable', 'string', 'max:100'],
            'new_client.cin' => ['nullable', 'string', 'max:20'],
            'new_client.passport' => ['nullable', 'string', 'max:50'],
            'new_client.driving_license_number' => ['nullable', 'string', 'max:50'],
            'new_client.driving_license_issued_at' => ['nullable', 'date'],
            'new_client.driving_license_expires_at' => ['nullable', 'date'],
            'new_client.driving_license_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'new_client.driving_license_back_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'new_client.identity_document_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'new_client.identity_document_back_scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'new_client.password' => ['nullable', 'string', 'min:8'],
            'new_client.is_active' => ['nullable', 'boolean'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'return_location' => ['nullable', 'string', 'max:255'],
            'price_per_day' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_payment_method' => ['nullable', Rule::in(['cash', 'card', 'transfer', 'check'])],
            'guarantee_amount' => ['nullable', 'numeric', 'min:0'],
            'guarantee_payment_method' => ['nullable', Rule::in(['cash', 'card', 'transfer', 'check'])],
            'payment_status' => ['nullable', Rule::in(['pending', 'partial', 'paid', 'refunded'])],
            'reservation_status' => ['nullable', Rule::in(['pending', 'confirmed', 'active', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * Vérifie que le véhicule n'a pas de réservation active sur la période demandée.
     * Les réservations annulées ne bloquent pas le véhicule.
     */
    private function assertVehicleAvailable(int|string $vehicleId, string $start, string $end, int|string|null $excludeId = null): void
    {
        $conflict = Reservation::where('vehicle_id', $vehicleId)
            ->whereNotIn('reservation_status', ['cancelled'])
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists();

        if ($conflict) {
            abort(response()->json(['message' => 'Ce vehicule est deja reserve sur cette periode.'], 422));
        }
    }

    private function calcDays(string $start, string $end): int
    {
        $days = (int) ceil((strtotime($end) - strtotime($start)) / 86400);

        return max(1, $days);
    }

    /**
     * @param  array<string, mixed>  $clientData
     */
    private function storeNewClientUploads(Request $request, array &$clientData): void
    {
        $uploads = [
            'driving_license_scan' => [
                'path' => 'driving_license_scan_path',
                'folder' => 'customer-documents/driving-licenses',
            ],
            'driving_license_back_scan' => [
                'path' => 'driving_license_back_scan_path',
                'folder' => 'customer-documents/driving-licenses',
            ],
            'identity_document_scan' => [
                'path' => 'identity_document_scan_path',
                'folder' => 'customer-documents/identity-documents',
            ],
            'identity_document_back_scan' => [
                'path' => 'identity_document_back_scan_path',
                'folder' => 'customer-documents/identity-documents',
            ],
        ];

        foreach ($uploads as $field => $config) {
            if ($request->hasFile("new_client.{$field}")) {
                $clientData[$config['path']] = $request
                    ->file("new_client.{$field}")
                    ?->store($config['folder'], 'public');
            }

            unset($clientData[$field]);
        }
    }

    private function serialize(Reservation $r): array
    {
        $payments      = $r->relationLoaded('payments') ? $r->payments : collect();
        $totalPaid     = $payments->where('type', '!=', 'refund')->sum('amount');
        $totalRefunded = $payments->where('type', 'refund')->sum('amount');
        $netPaid       = $totalPaid - $totalRefunded;
        $totalDue      = (float) $r->total_amount;
        $subcontractDailyCost = $r->vehicle?->is_subcontracted ? (float) ($r->vehicle->subcontract_daily_cost ?? 0) : 0.0;
        $subcontractTotalCost = $subcontractDailyCost * (int) $r->total_days;
        $estimatedProfit = (float) $r->total_amount - $subcontractTotalCost;

        return [
            'id'                 => $r->id,
            'client_id'          => $r->client_id,
            'vehicle_id'         => $r->vehicle_id,
            'start_date'         => $r->start_date?->toDateString(),
            'end_date'           => $r->end_date?->toDateString(),
            'pickup_time'        => $r->pickup_time,
            'return_time'        => $r->return_time,
            'pickup_location'    => $r->pickup_location,
            'return_location'    => $r->return_location,
            'start_mileage_km'   => $r->start_mileage_km,
            'return_mileage_km'  => $r->return_mileage_km,
            'driven_mileage_km'  => $r->driven_mileage_km,
            'total_days'         => $r->total_days,
            'price_per_day'      => $r->price_per_day,
            'total_amount'       => $r->total_amount,
            'subcontract_daily_cost' => $subcontractDailyCost,
            'subcontract_total_cost' => round($subcontractTotalCost, 2),
            'estimated_profit'   => round($estimatedProfit, 2),
            'deposit_amount'     => $r->deposit_amount,
            'guarantee_amount'   => $r->guarantee_amount,
            'guarantee_payment_method' => $r->guarantee_payment_method,
            'payment_status'     => $r->payment_status,
            'reservation_status' => $r->reservation_status,
            'notes'              => $r->notes,
            'created_by'         => $r->created_by,
            'created_at'         => $r->created_at?->toISOString(),
            'updated_at'         => $r->updated_at?->toISOString(),
            'payments_summary'   => [
                'total_paid'     => round($totalPaid, 2),
                'total_refunded' => round($totalRefunded, 2),
                'net_paid'       => round($netPaid, 2),
                'remaining'      => round(max(0, $totalDue - $netPaid), 2),
                'count'          => $payments->count(),
            ],
            'client' => $r->client ? [
                'id'        => $r->client->id,
                'full_name' => $r->client->full_name,
                'phone'     => $r->client->phone,
                'email'     => $r->client->email,
                'cin'       => $r->client->cin,
            ] : null,
            'vehicle' => $r->vehicle ? [
                'id'                  => $r->vehicle->id,
                'registration_number' => $r->vehicle->registration_number,
                'brand'               => $r->vehicle->brand,
                'model'               => $r->vehicle->model,
                'year'                => $r->vehicle->year,
                'color'               => $r->vehicle->color,
                'current_mileage'     => $r->vehicle->current_mileage,
                'daily_rental_price'  => $r->vehicle->daily_rental_price,
                'is_subcontracted'    => $r->vehicle->is_subcontracted,
                'subcontract_start_date' => $r->vehicle->subcontract_start_date?->toDateString(),
                'subcontract_end_date' => $r->vehicle->subcontract_end_date?->toDateString(),
                'subcontract_daily_cost' => $r->vehicle->subcontract_daily_cost,
            ] : null,
            'created_by_user' => $r->createdBy
                ? ['id' => $r->createdBy->id, 'name' => $r->createdBy->name]
                : null,
        ];
    }
}
