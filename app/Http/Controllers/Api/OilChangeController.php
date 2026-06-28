<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\OilChange;
use App\Models\Vehicle;
use App\Models\VehicleMileageHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OilChangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = OilChange::query()
            ->with(['vehicle:id,brand,model,registration_number', 'createdBy:id,name'])
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->integer('vehicle_id')))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (OilChange $oc) => $this->serialize($oc)));
        }

        $oilChanges = $query->get()->map(fn (OilChange $oc) => $this->serialize($oc));

        return response()->json($oilChanges);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id'   => ['required', 'integer', 'exists:vehicles,id'],
            'mileage_km'   => ['required', 'integer', 'min:0'],
            'performed_at' => ['required', 'date'],
            'cost'         => ['nullable', 'numeric', 'min:0'],
            'reference'    => ['nullable', 'string', 'max:255'],
            'notes'        => ['nullable', 'string'],
        ]);

        $validated['created_by'] = $request->user()?->id;

        $oilChange = DB::transaction(function () use ($validated, $request): OilChange {
            $oilChange = OilChange::create($validated);

            // Update vehicle's last oil change info + current mileage (if higher)
            $vehicle = Vehicle::find($validated['vehicle_id']);
            if ($vehicle) {
                $oldMileage = (int) $vehicle->current_mileage;
                $newMileage = max($oldMileage, (int) $validated['mileage_km']);

                $vehicle->last_oil_change_km = $validated['mileage_km'];
                $vehicle->last_oil_change_at = $validated['performed_at'];
                $vehicle->current_mileage = $newMileage;
                $missingInfo = $vehicle->missing_info ?? [];
                $missingInfo['oil_change'] = false;
                $vehicle->missing_info = $missingInfo;
                $vehicle->save();

                VehicleMileageHistory::create([
                    'vehicle_id' => $vehicle->id,
                    'oil_change_id' => $oilChange->id,
                    'old_mileage_km' => $oldMileage,
                    'new_mileage_km' => $newMileage,
                    'distance_km' => max(0, $newMileage - $oldMileage),
                    'source' => 'oil_change',
                    'notes' => 'Vidange enregistree a ' . $validated['mileage_km'] . ' km.',
                    'recorded_at' => $validated['performed_at'],
                    'created_by' => $request->user()?->id,
                ]);
            }

            return $oilChange;
        });

        $oilChange->load(['vehicle:id,brand,model,registration_number', 'createdBy:id,name']);

        return response()->json([
            'message' => 'Oil change recorded successfully.',
            'oil_change' => $this->serialize($oilChange),
        ], 201);
    }

    public function destroy(OilChange $oilChange): JsonResponse
    {
        $vehicleId = $oilChange->vehicle_id;
        $oilChange->delete();

        // Recompute last oil change info from remaining records
        $vehicle = Vehicle::find($vehicleId);
        if ($vehicle) {
            $latest = OilChange::where('vehicle_id', $vehicleId)
                ->orderByDesc('performed_at')
                ->orderByDesc('id')
                ->first();

            $vehicle->last_oil_change_km = $latest?->mileage_km;
            $vehicle->last_oil_change_at = $latest?->performed_at;
            $vehicle->save();
        }

        return response()->json(['message' => 'Oil change deleted successfully.']);
    }

    public function overview(): JsonResponse
    {
        $oilAlertKm = max(1, AppSetting::getInt('oil_change_alert_km'));

        $vehicles = Vehicle::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Vehicle $v) use ($oilAlertKm) {
                $interval = (int) ($v->oil_change_interval_km ?: 0);
                $lastKm = $v->last_oil_change_km !== null ? (int) $v->last_oil_change_km : null;
                $currentKm = (int) $v->current_mileage;
                $missingInfo = $v->missing_info ?? [];

                $nextKm = null;
                $kmRemaining = null;
                $status = 'unknown';

                if (! empty($missingInfo['oil_change']) || ($lastKm === null && $v->last_oil_change_at === null)) {
                    $missingInfo['oil_change'] = true;
                    $interval = 0;
                }

                if ($interval > 0) {
                    $baseline = $lastKm ?? 0;
                    $nextKm = $baseline + $interval;
                    $kmRemaining = $nextKm - $currentKm;

                    if ($kmRemaining <= 0) {
                        $status = 'overdue';
                    } elseif ($kmRemaining <= $oilAlertKm) {
                        $status = 'soon';
                    } else {
                        $status = 'ok';
                    }
                }

                return [
                    'vehicle' => [
                        'id'                  => $v->id,
                        'brand'               => $v->brand,
                        'model'               => $v->model,
                        'registration_number' => $v->registration_number,
                    ],
                    'current_mileage'        => $currentKm,
                    'oil_change_interval_km' => $interval,
                    'last_oil_change_km'     => $lastKm,
                    'last_oil_change_at'     => $v->last_oil_change_at?->toDateString(),
                    'next_oil_change_km'     => $nextKm,
                    'km_remaining'           => $kmRemaining,
                    'status'                 => $status,
                    'missing_info'           => $missingInfo,
                ];
            });

        return response()->json($vehicles);
    }

    private function serialize(OilChange $oc): array
    {
        return [
            'id'           => $oc->id,
            'vehicle_id'   => $oc->vehicle_id,
            'mileage_km'   => $oc->mileage_km,
            'performed_at' => $oc->performed_at?->toDateString(),
            'cost'         => $oc->cost,
            'reference'    => $oc->reference,
            'notes'        => $oc->notes,
            'created_by'   => $oc->created_by,
            'created_at'   => $oc->created_at?->toISOString(),
            'updated_at'   => $oc->updated_at?->toISOString(),
            'vehicle' => $oc->vehicle ? [
                'id'                  => $oc->vehicle->id,
                'brand'               => $oc->vehicle->brand,
                'model'               => $oc->vehicle->model,
                'registration_number' => $oc->vehicle->registration_number,
            ] : null,
            'created_by_user' => $oc->createdBy
                ? ['id' => $oc->createdBy->id, 'name' => $oc->createdBy->name]
                : null,
        ];
    }
}
