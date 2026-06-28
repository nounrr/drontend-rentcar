<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OilChange extends Model
{
    protected $fillable = [
        'vehicle_id',
        'mileage_km',
        'performed_at',
        'cost',
        'reference',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'mileage_km'   => 'integer',
            'performed_at' => 'date',
            'cost'         => 'decimal:2',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
