<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const DEFAULTS = [
        'document_expiration_alert_days' => 30,
        'insurance_alert_days' => 30,
        'technical_inspection_alert_days' => 30,
        'tax_vignette_alert_days' => 30,
        'oil_change_alert_km' => 150,
    ];

    protected $fillable = ['key', 'value'];

    public static function getInt(string $key): int
    {
        $value = static::query()->where('key', $key)->value('value');

        return (int) ($value ?? static::DEFAULTS[$key] ?? 0);
    }

    /**
     * @return array<string, int>
     */
    public static function alertSettings(): array
    {
        return [
            'document_expiration_alert_days' => static::getInt('document_expiration_alert_days'),
            'insurance_alert_days' => static::getInt('insurance_alert_days') ?: static::getInt('document_expiration_alert_days'),
            'technical_inspection_alert_days' => static::getInt('technical_inspection_alert_days') ?: static::getInt('document_expiration_alert_days'),
            'tax_vignette_alert_days' => static::getInt('tax_vignette_alert_days') ?: static::getInt('document_expiration_alert_days'),
            'oil_change_alert_km' => static::getInt('oil_change_alert_km'),
        ];
    }
}
