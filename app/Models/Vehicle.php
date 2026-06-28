<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_number',
        'brand',
        'model',
        'year',
        'vehicle_category_id',
        'color',
        'seats',
        'fuel_type',
        'transmission',
        'current_mileage',
        'oil_change_interval_km',
        'last_oil_change_km',
        'last_oil_change_at',
        'daily_rental_price',
        'deposit_amount',
        'status',
        'is_subcontracted',
        'subcontract_start_date',
        'subcontract_end_date',
        'subcontract_daily_cost',
        'photos',
        'chassis_number',
        'insurance_expires_at',
        'technical_inspection_expires_at',
        'tax_vignette_expires_at',
        'registration_card_document_path',
        'insurance_document_path',
        'missing_info',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'seats' => 'integer',
            'current_mileage' => 'integer',
            'oil_change_interval_km' => 'integer',
            'last_oil_change_km' => 'integer',
            'last_oil_change_at' => 'date',
            'daily_rental_price' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'is_subcontracted' => 'boolean',
            'subcontract_start_date' => 'date',
            'subcontract_end_date' => 'date',
            'subcontract_daily_cost' => 'decimal:2',
            'photos' => 'array',
            'insurance_expires_at' => 'date',
            'technical_inspection_expires_at' => 'date',
            'tax_vignette_expires_at' => 'date',
            'missing_info' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'vehicle_category_id');
    }

    public function oilChanges(): HasMany
    {
        return $this->hasMany(OilChange::class)->orderByDesc('performed_at');
    }

    public function mileageHistories(): HasMany
    {
        return $this->hasMany(VehicleMileageHistory::class)->orderByDesc('recorded_at');
    }
}
