<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Seed sample customers.
     */
    public function run(): void
    {
        $customers = [
            [
                'full_name' => 'Yassine Bennani',
                'email' => 'yassine.bennani@example.com',
                'phone' => '0645678901',
                'city' => 'Casablanca',
                'address' => 'Rue Al Massira, Maarif, Casablanca',
                'nationality' => 'Marocain',
                'cin' => 'BK123456',
                'passport' => null,
                'driving_license_number' => 'DL-MA-10001',
                'driving_license_issued_at' => now()->subYears(4)->toDateString(),
                'driving_license_expires_at' => now()->addYears(6)->toDateString(),
                'driving_license_scan_path' => 'customer-documents/driving-licenses/yassine-bennani.pdf',
                'identity_document_scan_path' => 'customer-documents/identity-documents/yassine-bennani-cin.pdf',
                'is_active' => true,
            ],
            [
                'full_name' => 'Salma El Amrani',
                'email' => 'salma.elamrani@example.com',
                'phone' => '0656789012',
                'city' => 'Rabat',
                'address' => 'Avenue Fal Ould Oumeir, Agdal, Rabat',
                'nationality' => 'Marocaine',
                'cin' => 'AE234567',
                'passport' => null,
                'driving_license_number' => 'DL-MA-10002',
                'driving_license_issued_at' => now()->subYears(3)->toDateString(),
                'driving_license_expires_at' => now()->addYears(7)->toDateString(),
                'driving_license_scan_path' => 'customer-documents/driving-licenses/salma-el-amrani.pdf',
                'identity_document_scan_path' => 'customer-documents/identity-documents/salma-el-amrani-cin.pdf',
                'is_active' => true,
            ],
            [
                'full_name' => 'John Miller',
                'email' => 'john.miller@example.com',
                'phone' => '0678901234',
                'city' => 'Marrakech',
                'address' => 'Avenue Mohammed V, Gueliz, Marrakech',
                'nationality' => 'American',
                'cin' => null,
                'passport' => 'P123456789',
                'driving_license_number' => 'DL-US-20001',
                'driving_license_issued_at' => now()->subYears(2)->toDateString(),
                'driving_license_expires_at' => now()->addYears(3)->toDateString(),
                'driving_license_scan_path' => 'customer-documents/driving-licenses/john-miller.pdf',
                'identity_document_scan_path' => 'customer-documents/identity-documents/john-miller-passport.pdf',
                'is_active' => true,
            ],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['email' => $customer['email']],
                $customer + ['password' => Hash::make('password')]
            );
        }
    }
}
