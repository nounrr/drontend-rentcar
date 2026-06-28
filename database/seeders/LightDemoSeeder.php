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

/**
 * Jeu de donnees demo allege : 5 vehicules, quelques clients, reservations,
 * paiements, vidanges et maintenances. Utilise a la place de DemoDataSeeder.
 */
class LightDemoSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('email', 'admin@rentflow.test')->value('id');

        $this->seedSettings();

        $categories = $this->seedCategories();
        $customers = $this->seedCustomers();
        $vehicles = $this->seedVehicles($categories, $adminId);

        $this->seedOilChanges($vehicles, $adminId);
        $this->seedMaintenanceRecords($vehicles, $adminId);
        $this->seedReservations($customers, $vehicles, $adminId);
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
        $rows = [
            ['Yassine Bennani', 'Casablanca', 'DM000001'],
            ['Salma El Amrani', 'Rabat', 'DM000002'],
            ['Omar Tazi', 'Marrakech', 'DM000003'],
            ['Nadia Idrissi', 'Tanger', 'DM000004'],
            ['Mehdi Alaoui', 'Agadir', 'DM000005'],
        ];

        $customers = collect();

        foreach ($rows as $i => [$fullName, $city, $cin]) {
            $n = $i + 1;
            $customers->push(Customer::updateOrCreate(
                ['email' => sprintf('demo.client.%03d@rentflow.test', $n)],
                [
                    'full_name' => $fullName,
                    'phone' => '06' . str_pad((string) (10000000 + $n * 137), 8, '0', STR_PAD_LEFT),
                    'address' => 'Avenue Demo ' . $n . ', ' . $city,
                    'city' => $city,
                    'nationality' => 'Marocaine',
                    'cin' => $cin,
                    'passport' => null,
                    'driving_license_number' => sprintf('DL-DEMO-%05d', $n),
                    'driving_license_issued_at' => now()->subYears(2 + $n)->toDateString(),
                    'driving_license_expires_at' => now()->addMonths(12 + ($n * 6))->toDateString(),
                    'password' => Hash::make('password'),
                    'is_active' => true,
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
            ['Dacia', 'Sandero', 'Citadine', 250, 3000, 'Essence', 'Manuelle', 5, 'Blanc'],
            ['Renault', 'Clio', 'Citadine', 280, 3500, 'Diesel', 'Manuelle', 5, 'Gris'],
            ['Peugeot', '208', 'Citadine', 300, 3500, 'Essence', 'Automatique', 5, 'Bleu'],
            ['Hyundai', 'Tucson', 'SUV', 560, 7000, 'Diesel', 'Automatique', 5, 'Noir'],
            ['Toyota', 'Corolla', 'Berline', 420, 5000, 'Hybride', 'Automatique', 5, 'Rouge'],
        ];
        $statuses = ['available', 'available', 'available', 'rented', 'maintenance'];
        $vehicles = collect();

        foreach ($catalog as $i => [$brand, $model, $category, $price, $deposit, $fuel, $transmission, $seats, $color]) {
            $n = $i + 1;
            $currentMileage = 18000 + ($n * 9000);
            $lastOil = max(500, $currentMileage - 6000);
            $registration = sprintf('%05d-DEMO-%d', 20000 + $n, 6 + ($n % 4));

            $vehicle = Vehicle::updateOrCreate(
                ['registration_number' => $registration],
                [
                    'brand' => $brand,
                    'model' => $model,
                    'year' => 2020 + $n,
                    'vehicle_category_id' => $categories[$category]->id,
                    'color' => $color,
                    'seats' => $seats,
                    'fuel_type' => $fuel,
                    'transmission' => $transmission,
                    'current_mileage' => $currentMileage,
                    'oil_change_interval_km' => 10000,
                    'last_oil_change_km' => $lastOil,
                    'last_oil_change_at' => now()->subDays(30 + ($n * 10))->toDateString(),
                    'daily_rental_price' => $price,
                    'deposit_amount' => $deposit,
                    'status' => $statuses[$i],
                    'is_subcontracted' => false,
                    'photos' => [],
                    'chassis_number' => sprintf('DEMOCHASSIS%011d', $n),
                    'insurance_expires_at' => now()->addMonths(3 + $n)->toDateString(),
                    'technical_inspection_expires_at' => now()->addMonths(5 + $n)->toDateString(),
                    'tax_vignette_expires_at' => now()->addMonths(7 + $n)->toDateString(),
                ],
            );

            VehicleMileageHistory::create([
                'vehicle_id' => $vehicle->id,
                'old_mileage_km' => 0,
                'new_mileage_km' => $currentMileage,
                'distance_km' => $currentMileage,
                'source' => 'vehicle_create',
                'notes' => '[DEMO] Kilometrage initial.',
                'recorded_at' => now()->subMonths(12)->addDays($n),
                'created_by' => $adminId,
            ]);

            $vehicles->push($vehicle);
        }

        return $vehicles;
    }

    private function seedOilChanges($vehicles, ?int $adminId): void
    {
        foreach ($vehicles as $index => $vehicle) {
            $km = max(500, (int) $vehicle->last_oil_change_km);
            $performedAt = now()->subDays(45 + ($index * 15))->toDateString();

            $oilChange = OilChange::create([
                'vehicle_id' => $vehicle->id,
                'mileage_km' => $km,
                'performed_at' => $performedAt,
                'cost' => 450 + ($index * 50),
                'reference' => sprintf('OC-DEMO-%03d', $index + 1),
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

    private function seedMaintenanceRecords($vehicles, ?int $adminId): void
    {
        // 3 interventions de maintenance reparties sur la flotte
        $entries = [
            [0, 'free', 'Controle freinage'],
            [1, 'accident', 'Reparation pare-choc'],
            [3, 'free', 'Changement pneus'],
        ];

        foreach ($entries as $i => [$vehIndex, $type, $title]) {
            $vehicle = $vehicles[$vehIndex];

            MaintenanceRecord::create([
                'vehicle_id' => $vehicle->id,
                'type' => $type,
                'title' => $title,
                'performed_at' => now()->subDays(10 + ($i * 12))->toDateString(),
                'mileage_km' => max(0, (int) $vehicle->current_mileage - (($i + 1) * 200)),
                'cost' => $type === 'accident' ? 1500 : 300,
                'reference' => sprintf('MR-DEMO-%03d', $i + 1),
                'notes' => '[DEMO] Intervention maintenance hors vidange.',
                'created_by' => $adminId,
            ]);
        }
    }

    private function seedReservations($customers, $vehicles, ?int $adminId): void
    {
        $locations = ['Agence Casablanca Centre', 'Aeroport CMN', 'Agence Rabat Agdal', 'Aeroport Marrakech'];
        $methods = ['cash', 'card', 'transfer', 'check'];

        // 8 reservations couvrant les differents statuts
        $plans = [
            ['completed', -40, 4],
            ['completed', -25, 3],
            ['completed', -15, 5],
            ['active', -2, 6],
            ['confirmed', 5, 4],
            ['confirmed', 12, 3],
            ['pending', 20, 2],
            ['cancelled', -10, 4],
        ];

        foreach ($plans as $i => [$status, $startOffset, $days]) {
            $n = $i + 1;
            $vehicle = $vehicles[$i % $vehicles->count()];
            $customer = $customers[$i % $customers->count()];

            $start = Carbon::today()->addDays($startOffset);
            $end = $start->copy()->addDays($days);
            $price = (float) $vehicle->daily_rental_price;
            $total = $days * $price;
            $deposit = min((float) $vehicle->deposit_amount, 2000);

            $startMileage = null;
            $returnMileage = null;
            $drivenMileage = null;

            if ($status === 'completed') {
                $drivenMileage = 80 + ($n * 60);
                $returnMileage = max(1000, (int) $vehicle->current_mileage - ($n * 50));
                $startMileage = max(0, $returnMileage - $drivenMileage);
            }

            $paymentStatus = match ($status) {
                'cancelled' => 'refunded',
                'pending' => 'pending',
                'confirmed', 'active' => $n % 2 === 0 ? 'partial' : 'pending',
                default => 'paid',
            };

            $reservation = Reservation::create([
                'client_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'pickup_time' => sprintf('%02d:00', 8 + ($n % 6)),
                'return_time' => sprintf('%02d:30', 9 + ($n % 6)),
                'pickup_location' => $locations[$i % count($locations)],
                'return_location' => $locations[($i + 1) % count($locations)],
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
                'updated_at' => now(),
            ]);

            $this->seedReservationPayments($reservation, $paymentStatus, $methods, $n, $adminId);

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
