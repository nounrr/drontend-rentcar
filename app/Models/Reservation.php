<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $fillable = [
        'client_id',
        'second_driver_id',
        'vehicle_id',
        'start_date',
        'end_date',
        'pickup_time',
        'return_time',
        'pickup_location',
        'return_location',
        'start_mileage_km',
        'return_mileage_km',
        'driven_mileage_km',
        'total_days',
        'price_per_day',
        'total_amount',
        'deposit_amount',
        'guarantee_amount',
        'guarantee_payment_method',
        'payment_status',
        'reservation_status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'start_mileage_km' => 'integer',
            'return_mileage_km' => 'integer',
            'driven_mileage_km' => 'integer',
            'total_days' => 'integer',
            'price_per_day' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'guarantee_amount' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'client_id');
    }

    public function secondDriver(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'second_driver_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_at');
    }
}
