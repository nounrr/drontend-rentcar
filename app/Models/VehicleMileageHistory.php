<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleMileageHistory extends Model
{
    protected $fillable = [
        'vehicle_id',
        'reservation_id',
        'oil_change_id',
        'old_mileage_km',
        'new_mileage_km',
        'distance_km',
        'source',
        'notes',
        'recorded_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'old_mileage_km' => 'integer',
            'new_mileage_km' => 'integer',
            'distance_km' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function oilChange(): BelongsTo
    {
        return $this->belongsTo(OilChange::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
