<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaintenanceRecordController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MaintenanceRecord::query()
            ->with(['vehicle:id,brand,model,registration_number', 'createdBy:id,name'])
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginated($request, $query, fn (MaintenanceRecord $record) => $this->serialize($record)));
        }

        $records = $query->get()->map(fn (MaintenanceRecord $record) => $this->serialize($record));

        return response()->json($records);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'type' => ['required', Rule::in(['accident', 'free'])],
            'title' => ['required', 'string', 'max:255'],
            'performed_at' => ['required', 'date'],
            'mileage_km' => ['nullable', 'integer', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['created_by'] = $request->user()?->id;

        $record = MaintenanceRecord::create($validated);
        $record->load(['vehicle:id,brand,model,registration_number', 'createdBy:id,name']);

        return response()->json([
            'message' => 'Maintenance recorded successfully.',
            'maintenance_record' => $this->serialize($record),
        ], 201);
    }

    public function destroy(MaintenanceRecord $maintenanceRecord): JsonResponse
    {
        $maintenanceRecord->delete();

        return response()->json(['message' => 'Maintenance record deleted successfully.']);
    }

    private function serialize(MaintenanceRecord $record): array
    {
        return [
            'id' => $record->id,
            'vehicle_id' => $record->vehicle_id,
            'type' => $record->type,
            'title' => $record->title,
            'performed_at' => $record->performed_at?->toDateString(),
            'mileage_km' => $record->mileage_km,
            'cost' => $record->cost,
            'reference' => $record->reference,
            'notes' => $record->notes,
            'created_by' => $record->created_by,
            'created_at' => $record->created_at?->toISOString(),
            'updated_at' => $record->updated_at?->toISOString(),
            'vehicle' => $record->vehicle ? [
                'id' => $record->vehicle->id,
                'brand' => $record->vehicle->brand,
                'model' => $record->vehicle->model,
                'registration_number' => $record->vehicle->registration_number,
            ] : null,
            'created_by_user' => $record->createdBy
                ? ['id' => $record->createdBy->id, 'name' => $record->createdBy->name]
                : null,
        ];
    }
}
