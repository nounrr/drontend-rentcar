<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\MaintenanceRecord;
use App\Models\OilChange;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleMileageHistory;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('email', 'admin@rentflow.test')->value('id');

        $this->clearDemoData();
        $this->seedSettings();

        $categories = $this->seedCategories();
        $customers = $this->seedCustomers();
        $vehicles = $this->seedVehicles($categories, $adminId);

        $this->seedOilChanges($vehicles, $adminId);
        $this->seedMaintenanceRecords($vehicles, $adminId);
        $this->seedReservations($customers, $vehicles, $adminId);
    }

    private function clearDemoData(): void
    {
        VehicleMileageHistory::query()->where('notes', 'like', '[DEMO]%')->delete();
        MaintenanceRecord::query()->where('notes', 'like', '[DEMO]%')->delete();
        OilChange::query()->where('notes', 'like', '[DEMO]%')->delete();
        Reservation::query()->where('notes', 'like', '[DEMO]%')->delete();
        Vehicle::query()->where('chassis_number', 'like', 'DEMOCHASSIS%')->delete();
        Customer::query()->where('email', 'like', 'demo.client.%@rentflow.test')->delete();
    }

    private function seedSettings(): void
    {
        $settings = [
            'document_expiration_alert_days' => 30,
            'insurance_alert_days' => 30,
            'technical_inspection_alert_days' => 30,
            'tax_vignette_alert_days' => 30,
            'oil_change_alert_km' => 150,
        ];

        foreach ($settings as $key => $value) {
            AppSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
    }

    /**
     * @return array<string, VehicleCategory>
     */
    private function seedCategories(): array
    {
        $rows = [
            'Citadine' => 'Petites voitures economiques pour la ville.',
            'Berline' => 'Vehicules confortables pour trajets professionnels.',
            'SUV' => 'Vehicules familiaux et longs trajets.',
            'Luxe' => 'Vehicules premium pour clients VIP.',
            'Utilitaire' => 'Transport de marchandises et demenagements.',
            'Minibus' => 'Transport groupe et tourisme.',
        ];

        $categories = [];

        foreach ($rows as $name => $description) {
            $categories[$name] = VehicleCategory::updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => true],
            );
        }

        return $categories;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Customer>
     */
    private function seedCustomers()
    {
        $firstNames = ['Yassine', 'Salma', 'Omar', 'Nadia', 'Mehdi', 'Imane', 'Karim', 'Sara', 'Hamza', 'Lina', 'Rania', 'Ayoub', 'Meryem', 'Anas', 'Hajar', 'Samir', 'Leila', 'Adil', 'Noura', 'Ilyas'];
        $lastNames = ['Bennani', 'El Amrani', 'Alaoui', 'Tazi', 'Fassi', 'Idrissi', 'Berrada', 'Cherkaoui', 'Lahlou', 'Mansouri', 'Haddad', 'Zerouali', 'Benjelloun', 'Sefrioui', 'Rami'];
        $cities = ['Casablanca', 'Rabat', 'Marrakech', 'Tanger', 'Agadir', 'Fes', 'Meknes', 'Oujda', 'Tetouan', 'Kenitra'];
        $customers = collect();

        for ($i = 1; $i <= 120; $i++) {
            $first = $firstNames[($i - 1) % count($firstNames)];
            $last = $lastNames[(int) floor(($i - 1) / count($firstNames)) % count($lastNames)];
            $city = $cities[$i % count($cities)];
            $cin = sprintf('DM%06d', $i);

            $customers->push(Customer::updateOrCreate(
                ['email' => sprintf('demo.client.%03d@rentflow.test', $i)],
                [
                    'full_name' => "{$first} {$last}",
                    'phone' => '06' . str_pad((string) (10000000 + $i * 137), 8, '0', STR_PAD_LEFT),
                    'address' => 'Avenue Demo ' . $i . ', ' . $city,
                    'city' => $city,
                    'nationality' => 'Marocaine',
                    'cin' => $cin,
                    'passport' => null,
                    'driving_license_number' => sprintf('DL-DEMO-%05d', $i),
                    'driving_license_issued_at' => now()->subYears(2 + ($i % 8))->toDateString(),
                    'driving_license_expires_at' => now()->addMonths(8 + ($i % 84))->toDateString(),
                    'driving_license_scan_path' => sprintf('customer-documents/driving-licenses/demo-%03d.pdf', $i),
                    'identity_document_scan_path' => sprintf('customer-documents/identity-documents/demo-%03d.pdf', $i),
                    'password' => Hash::make('password'),
                    'is_active' => $i % 17 !== 0,
                ],
            ));
        }

        return $customers;
    }

    /**
     * @param  array<string, VehicleCategory>  $categories
     * @return \Illuminate\Support\Collection<int, Vehicle>
     */
    private function seedVehicles(array $categories, ?int $adminId)
    {
        $catalog = [
            ['Dacia', 'Sandero', 'Citadine', 230, 3000, 'Essence', 'Manuelle', 5],
            ['Renault', 'Clio', 'Citadine', 260, 3500, 'Diesel', 'Manuelle', 5],
            ['Peugeot', '208', 'Citadine', 280, 3500, 'Essence', 'Automatique', 5],
            ['Hyundai', 'Accent', 'Berline', 320, 4000, 'Diesel', 'Manuelle', 5],
            ['Toyota', 'Corolla', 'Berline', 420, 5000, 'Hybride', 'Automatique', 5],
            ['Volkswagen', 'Passat', 'Berline', 520, 6000, 'Diesel', 'Automatique', 5],
            ['Hyundai', 'Tucson', 'SUV', 580, 7000, 'Diesel', 'Automatique', 5],
            ['Kia', 'Sportage', 'SUV', 560, 7000, 'Diesel', 'Automatique', 5],
            ['Dacia', 'Duster', 'SUV', 390, 5000, 'Diesel', 'Manuelle', 5],
            ['Mercedes', 'Classe C', 'Luxe', 950, 12000, 'Diesel', 'Automatique', 5],
            ['BMW', 'Serie 3', 'Luxe', 980, 12000, 'Diesel', 'Automatique', 5],
            ['Ford', 'Transit', 'Utilitaire', 650, 9000, 'Diesel', 'Manuelle', 3],
            ['Renault', 'Trafic', 'Utilitaire', 620, 8500, 'Diesel', 'Manuelle', 3],
            ['Mercedes', 'Vito', 'Minibus', 850, 10000, 'Diesel', 'Automatique', 8],
        ];
        $colors = ['Blanc', 'Noir', 'Gris', 'Bleu', 'Rouge', 'Argent', 'Marron'];
        $statuses = ['available', 'available', 'available', 'rented', 'maintenance', 'inactive'];
        $vehicles = collect();

        for ($i = 1; $i <= 60; $i++) {
            [$brand, $model, $category, $price, $deposit, $fuel, $transmission, $seats] = $catalog[($i - 1) % count($catalog)];
            $currentMileage = 4000 + ($i * 1730) + (($i % 9) * 420);
            $lastOil = max(0, $currentMileage - (200 + (($i * 631) % 11800)));
            $registration = sprintf('%05d-DEMO-%d', 20000 + $i, 6 + ($i % 4));

            $insuranceOffset = $this->dateOffsetForAlert($i, 5, 420);
            $technicalOffset = $this->dateOffsetForAlert($i + 7, 8, 500);
            $vignetteOffset = $this->dateOffsetForAlert($i + 13, 10, 365);

            $vehicle = Vehicle::updateOrCreate(
                ['registration_number' => $registration],
                [
                    'brand' => $brand,
                    'model' => $model,
                    'year' => 2019 + ($i % 6),
                    'vehicle_category_id' => $categories[$category]->id,
                    'color' => $colors[$i % count($colors)],
                    'seats' => $seats,
                    'fuel_type' => $fuel,
                    'transmission' => $transmission,
                    'current_mileage' => $currentMileage,
                    'oil_change_interval_km' => 10000,
                    'last_oil_change_km' => $lastOil,
                    'last_oil_change_at' => now()->subDays(20 + ($i % 180))->toDateString(),
                    'daily_rental_price' => $price + (($i % 4) * 20),
                    'deposit_amount' => $deposit,
                    'status' => $statuses[$i % count($statuses)],
                    'is_subcontracted' => $i % 6 === 0,
                    'subcontract_start_date' => $i % 6 === 0 ? now()->subDays(15 + ($i % 20))->toDateString() : null,
                    'subcontract_end_date' => $i % 6 === 0 ? now()->addDays(45 + ($i % 60))->toDateString() : null,
                    'subcontract_daily_cost' => $i % 6 === 0 ? max(100, $price - 150) : null,
                    'photos' => [],
                    'chassis_number' => sprintf('DEMOCHASSIS%011d', $i),
                    'insurance_expires_at' => now()->addDays($insuranceOffset)->toDateString(),
                    'technical_inspection_expires_at' => now()->addDays($technicalOffset)->toDateString(),
                    'tax_vignette_expires_at' => now()->addDays($vignetteOffset)->toDateString(),
                    'registration_card_document_path' => sprintf('vehicle-documents/registration-cards/demo-%03d.pdf', $i),
                    'insurance_document_path' => sprintf('vehicle-documents/insurance/demo-%03d.pdf', $i),
                ],
            );

            VehicleMileageHistory::create([
                'vehicle_id' => $vehicle->id,
                'old_mileage_km' => 0,
                'new_mileage_km' => $currentMileage,
                'distance_km' => $currentMileage,
                'source' => 'vehicle_create',
                'notes' => '[DEMO] Kilometrage initial.',
                'recorded_at' => now()->subMonths(18)->addDays($i),
                'created_by' => $adminId,
            ]);

            $vehicles->push($vehicle);
        }

        return $vehicles;
    }

    private function dateOffsetForAlert(int $index, int $nearEvery, int $maxFuture): int
    {
        if ($index % 19 === 0) {
            return -($index % 25);
        }

        if ($index % $nearEvery === 0) {
            return 1 + ($index % 29);
        }

        return 45 + (($index * 17) % $maxFuture);
    }

    private function seedOilChanges($vehicles, ?int $adminId): void
    {
        foreach ($vehicles as $index => $vehicle) {
            for ($j = 2; $j >= 0; $j--) {
                $km = max(500, (int) $vehicle->last_oil_change_km - ($j * 10000));
                $performedAt = now()->subDays(30 + ($j * 105) + ($index % 25))->toDateString();

                $oilChange = OilChange::create([
                    'vehicle_id' => $vehicle->id,
                    'mileage_km' => $km,
                    'performed_at' => $performedAt,
                    'cost' => 450 + (($index + $j) % 5) * 60,
                    'reference' => sprintf('OC-DEMO-%03d-%d', $index + 1, $j + 1),
                    'notes' => '[DEMO] Vidange periodique.',
                    'created_by' => $adminId,
                ]);

                VehicleMileageHistory::create([
                    'vehicle_id' => $vehicle->id,
                    'oil_change_id' => $oilChange->id,
                    'old_mileage_km' => $km,
                    'new_mileage_km' => $km,
                    'distance_km' => 0,
                    'source' => 'oil_change',
                    'notes' => '[DEMO] Vidange enregistree.',
                    'recorded_at' => $performedAt,
                    'created_by' => $adminId,
                ]);
            }
        }
    }

    private function seedReservations($customers, $vehicles, ?int $adminId): void
    {
        $locations = ['Agence Casablanca Centre', 'Aeroport CMN', 'Gare Casa Voyageurs', 'Agence Rabat Agdal', 'Aeroport Marrakech', 'Agence Tanger Ville'];
        $methods = ['cash', 'card', 'transfer', 'check'];
        $statuses = ['completed', 'completed', 'completed', 'completed', 'active', 'confirmed', 'pending', 'cancelled'];

        for ($i = 1; $i <= 240; $i++) {
            $vehicle = $vehicles[($i * 7) % $vehicles->count()];
            $customer = $customers[($i * 11) % $customers->count()];
            $status = $statuses[$i % count($statuses)];
            $start = Carbon::today()->subDays(180)->addDays($i * 2);
            if ($status === 'active') {
                $start = Carbon::today()->subDays($i % 4);
            } elseif (in_array($status, ['confirmed', 'pending'], true)) {
                $start = Carbon::today()->addDays(1 + ($i % 45));
            }

            $days = 1 + ($i % 12);
            $end = $start->copy()->addDays($days);
            $price = (float) $vehicle->daily_rental_price;
            $total = $days * $price;
            $deposit = min((float) $vehicle->deposit_amount, 1000 + (($i % 8) * 500));

            $startMileage = null;
            $returnMileage = null;
            $drivenMileage = null;

            if ($status === 'completed') {
                $drivenMileage = 60 + (($i * 47) % 1550);
                $returnMileage = max(1000, (int) $vehicle->current_mileage - (($i % 30) * 95));
                $startMileage = max(0, $returnMileage - $drivenMileage);
            }

            $paymentStatus = match ($status) {
                'cancelled' => 'refunded',
                'pending' => 'pending',
                'confirmed', 'active' => $i % 3 === 0 ? 'partial' : 'pending',
                default => $i % 5 === 0 ? 'partial' : 'paid',
            };

            $reservation = Reservation::create([
                'client_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'pickup_time' => sprintf('%02d:00', 8 + ($i % 10)),
                'return_time' => sprintf('%02d:30', 9 + ($i % 9)),
                'pickup_location' => $locations[$i % count($locations)],
                'return_location' => $locations[($i + 2) % count($locations)],
                'start_mileage_km' => $startMileage,
                'return_mileage_km' => $returnMileage,
                'driven_mileage_km' => $drivenMileage,
                'total_days' => $days,
                'price_per_day' => $price,
                'total_amount' => $total,
                'deposit_amount' => $deposit,
                'guarantee_amount' => $deposit,
                'guarantee_payment_method' => $methods[$i % count($methods)],
                'payment_status' => $paymentStatus,
                'reservation_status' => $status,
                'notes' => '[DEMO] Reservation generee pour presentation.',
                'created_by' => $adminId,
                'created_at' => $start->copy()->subDays(3),
                'updated_at' => now()->subDays($i % 20),
            ]);

            $this->seedReservationPayments($reservation, $paymentStatus, $methods, $i, $adminId);

            if ($status === 'completed' && $startMileage !== null && $returnMileage !== null && $drivenMileage !== null) {
                VehicleMileageHistory::create([
                    'vehicle_id' => $vehicle->id,
                    'reservation_id' => $reservation->id,
                    'old_mileage_km' => $startMileage,
                    'new_mileage_km' => $returnMileage,
                    'distance_km' => $drivenMileage,
                    'source' => 'reservation_return',
                    'notes' => '[DEMO] Kilometrage retour reservation.',
                    'recorded_at' => $end->copy()->setTime(18, 0),
                    'created_by' => $adminId,
                ]);
            }
        }
    }

    private function seedMaintenanceRecords($vehicles, ?int $adminId): void
    {
        $titles = [
            'accident' => ['Reparation pare-choc', 'Retouche carrosserie', 'Remplacement optique', 'Constat accident client'],
            'free' => ['Controle freinage', 'Changement pneus', 'Diagnostic climatisation', 'Nettoyage profond', 'Controle batterie'],
        ];

        for ($i = 1; $i <= 45; $i++) {
            $vehicle = $vehicles[($i * 5) % $vehicles->count()];
            $type = $i % 4 === 0 ? 'accident' : 'free';
            $titleList = $titles[$type];

            MaintenanceRecord::create([
                'vehicle_id' => $vehicle->id,
                'type' => $type,
                'title' => $titleList[$i % count($titleList)],
                'performed_at' => now()->subDays(3 + ($i * 4))->toDateString(),
                'mileage_km' => max(0, (int) $vehicle->current_mileage - (($i % 20) * 120)),
                'cost' => $type === 'accident' ? 1200 + (($i % 6) * 350) : 250 + (($i % 5) * 120),
                'reference' => sprintf('MR-DEMO-%03d', $i),
                'notes' => '[DEMO] Intervention maintenance hors vidange.',
                'created_by' => $adminId,
            ]);
        }
    }

    private function seedReservationPayments(Reservation $reservation, string $paymentStatus, array $methods, int $index, ?int $adminId): void
    {
        if ($paymentStatus === 'pending') {
            return;
        }

        Payment::create([
            'reservation_id' => $reservation->id,
            'amount' => $reservation->deposit_amount,
            'type' => 'deposit',
            'method' => $methods[$index % count($methods)],
            'paid_at' => Carbon::parse($reservation->start_date)->subDays(1)->toDateString(),
            'reference' => sprintf('PAY-DEMO-%04d-A', $index),
            'notes' => '[DEMO] Acompte reservation.',
            'created_by' => $adminId,
        ]);

        if ($paymentStatus === 'partial') {
            Payment::create([
                'reservation_id' => $reservation->id,
                'amount' => round(((float) $reservation->total_amount) * 0.35, 2),
                'type' => 'partial',
                'method' => $methods[($index + 1) % count($methods)],
                'paid_at' => Carbon::parse($reservation->start_date)->toDateString(),
                'reference' => sprintf('PAY-DEMO-%04d-B', $index),
                'notes' => '[DEMO] Paiement partiel.',
                'created_by' => $adminId,
            ]);

            return;
        }

        if ($paymentStatus === 'refunded') {
            Payment::create([
                'reservation_id' => $reservation->id,
                'amount' => $reservation->deposit_amount,
                'type' => 'refund',
                'method' => $methods[($index + 2) % count($methods)],
                'paid_at' => Carbon::parse($reservation->start_date)->toDateString(),
                'reference' => sprintf('PAY-DEMO-%04d-R', $index),
                'notes' => '[DEMO] Remboursement annulation.',
                'created_by' => $adminId,
            ]);

            return;
        }

        Payment::create([
            'reservation_id' => $reservation->id,
            'amount' => max(0, (float) $reservation->total_amount - (float) $reservation->deposit_amount),
            'type' => 'full',
            'method' => $methods[($index + 1) % count($methods)],
            'paid_at' => Carbon::parse($reservation->end_date)->toDateString(),
            'reference' => sprintf('PAY-DEMO-%04d-F', $index),
            'notes' => '[DEMO] Solde reservation.',
            'created_by' => $adminId,
        ]);
    }
}
