<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed application users.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@rentflow.test'],
            [
                'name' => 'Admin Rentflow',
                'username' => 'admin',
                'phone' => '0612345678',
                'cin' => 'AB123456',
                'job_title' => 'Administrator',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $admin->syncRoles(['super-admin']);

        $manager = User::updateOrCreate(
            ['email' => 'manager@rentflow.test'],
            [
                'name' => 'Manager Rentflow',
                'username' => 'manager',
                'phone' => '0623456789',
                'cin' => 'CD123456',
                'job_title' => 'Manager',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $manager->syncRoles(['admin']);

        $staff = User::updateOrCreate(
            ['email' => 'staff@rentflow.test'],
            [
                'name' => 'Staff Rentflow',
                'username' => 'staff',
                'phone' => '0634567890',
                'cin' => 'EF123456',
                'job_title' => 'Staff',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );
        $staff->syncRoles(['staff']);
    }
}
