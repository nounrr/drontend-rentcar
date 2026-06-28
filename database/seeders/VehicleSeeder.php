<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Citadine', 'description' => 'Petites voitures economiques pour la ville.'],
            ['name' => 'SUV', 'description' => 'Vehicules confortables pour familles et longs trajets.'],
            ['name' => 'Utilitaire', 'description' => 'Vehicules dedies au transport de marchandises.'],
        ];

        foreach ($categories as $category) {
            VehicleCategory::updateOrCreate(
                ['name' => $category['name']],
                $category + ['is_active' => true]
            );
        }

        $citadine = VehicleCategory::where('name', 'Citadine')->firstOrFail();
        $suv = VehicleCategory::where('name', 'SUV')->firstOrFail();

        $vehicles = [
            [
                'registration_number' => '12345-A-6',
                'brand' => 'Dacia',
                'model' => 'Sandero',
                'year' => 2023,
                'vehicle_category_id' => $citadine->id,
                'color' => 'Blanc',
                'seats' => 5,
                'fuel_type' => 'Essence',
                'transmission' => 'Manuelle',
                'current_mileage' => 18500,
                'daily_rental_price' => 250,
                'deposit_amount' => 3000,
                'status' => 'available',
                'chassis_number' => 'VF1RFD00612345678',
                'insurance_expires_at' => now()->addMonths(8)->toDateString(),
                'technical_inspection_expires_at' => now()->addYear()->toDateString(),
                'tax_vignette_expires_at' => now()->addMonths(10)->toDateString(),
            ],
            [
                'registration_number' => '67890-B-6',
                'brand' => 'Hyundai',
                'model' => 'Tucson',
                'year' => 2022,
                'vehicle_category_id' => $suv->id,
                'color' => 'Gris',
                'seats' => 5,
                'fuel_type' => 'Diesel',
                'transmission' => 'Automatique',
                'current_mileage' => 42000,
                'daily_rental_price' => 550,
                'deposit_amount' => 7000,
                'status' => 'maintenance',
                'chassis_number' => 'KMHJ381ASNU123456',
                'insurance_expires_at' => now()->addMonths(5)->toDateString(),
                'technical_inspection_expires_at' => now()->addMonths(9)->toDateString(),
                'tax_vignette_expires_at' => now()->addMonths(11)->toDateString(),
            ],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::updateOrCreate(
                ['registration_number' => $vehicle['registration_number']],
                $vehicle
            );
        }
    }
}
