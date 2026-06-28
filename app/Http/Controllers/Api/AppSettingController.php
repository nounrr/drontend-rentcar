<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(AppSetting::alertSettings());
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'insurance_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'technical_inspection_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'tax_vignette_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'oil_change_alert_km' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $validated['document_expiration_alert_days'] = min(
            $validated['insurance_alert_days'],
            $validated['technical_inspection_alert_days'],
            $validated['tax_vignette_alert_days'],
        );

        foreach ($validated as $key => $value) {
            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value],
            );
        }

        return response()->json([
            'message' => 'Settings updated successfully.',
            'settings' => AppSetting::alertSettings(),
        ]);
    }
}
