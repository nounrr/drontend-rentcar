<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_shorten_a_reservation_without_conflicting_with_itself(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $category = VehicleCategory::create([
            'name' => 'Citadine',
            'is_active' => true,
        ]);
        $vehicle = Vehicle::create([
            'registration_number' => 'TEST-123',
            'brand' => 'Test',
            'model' => 'Car',
            'year' => 2026,
            'vehicle_category_id' => $category->id,
            'color' => 'Noir',
            'seats' => 5,
            'fuel_type' => 'diesel',
            'transmission' => 'manual',
            'current_mileage' => 1000,
            'daily_rental_price' => 300,
            'deposit_amount' => 9000,
            'status' => 'available',
            'chassis_number' => 'CHASSIS-TEST-123',
            'insurance_expires_at' => '2027-01-01',
            'technical_inspection_expires_at' => '2027-01-01',
            'tax_vignette_expires_at' => '2027-01-01',
        ]);
        $customer = Customer::create([
            'full_name' => 'Client Test',
            'phone' => '0600000000',
            'email' => 'client@example.test',
            'address' => 'Adresse',
            'city' => 'Casablanca',
            'nationality' => 'Marocaine',
            'driving_license_number' => 'LICENSE-TEST-123',
            'driving_license_issued_at' => '2020-01-01',
            'driving_license_expires_at' => '2030-01-01',
            'password' => 'password',
        ]);
        $reservation = Reservation::create([
            'client_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'start_date' => '2026-07-27',
            'end_date' => '2026-08-02',
            'pickup_time' => '12:01:00',
            'return_time' => '12:01:00',
            'total_days' => 6,
            'price_per_day' => 300,
            'total_amount' => 1800,
            'deposit_amount' => 9000,
            'payment_status' => 'pending',
            'reservation_status' => 'confirmed',
            'created_by' => $user->id,
        ]);
        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'amount' => 9000,
            'type' => 'deposit',
            'method' => 'cash',
            'paid_at' => '2026-07-27',
            'created_by' => $user->id,
        ]);

        $response = $this->putJson("/api/admin/reservations/{$reservation->id}", [
            'vehicle_id' => $vehicle->id,
            'start_date' => '2026-07-27',
            'end_date' => '2026-07-30',
            'pickup_time' => '12:01:00',
            'return_time' => '12:01:00',
            'pickup_location' => 'AGENCE',
            'return_location' => 'AGENCE',
            'price_per_day' => 300,
            'deposit_amount' => 9000,
            'deposit_payment_method' => 'card',
            'guarantee_amount' => 0,
            'payment_status' => 'pending',
            'reservation_status' => 'confirmed',
            'client_id' => $customer->id,
            'second_driver_id' => null,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('reservation.total_days', 3)
            ->assertJsonPath('reservation.total_amount', '900.00')
            ->assertJsonPath('reservation.pickup_time', '12:01')
            ->assertJsonPath('reservation.return_time', '12:01')
            ->assertJsonPath('reservation.deposit_payment_method', 'card');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'vehicle_id' => $vehicle->id,
            'total_days' => 3,
            'total_amount' => 900,
        ]);
        $this->assertSame('2026-07-30', $reservation->fresh()->end_date->toDateString());
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'method' => 'card',
            'amount' => 9000,
        ]);
    }
}
