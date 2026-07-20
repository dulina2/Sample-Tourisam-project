<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed default test users for local development.
     *
     * All accounts use password: Password123!
     */
    public function run(): void
    {
        $password = Hash::make('Password123!');

        User::updateOrCreate(
            ['email' => 'admin@ceyloncompass.com'],
            [
                'name' => 'Admin User',
                'password' => $password,
                'role' => 'Admin',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@test.com'],
            [
                'name' => 'Test Customer',
                'password' => $password,
                'role' => 'Customer',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'vendor@test.com'],
            [
                'name' => 'Test Vendor',
                'password' => $password,
                'role' => 'Vendor',
                'phone' => '+94771234567',
                'business_name' => 'Ceylon Adventures',
                'business_description' => 'Approved test vendor for tour packages in Sri Lanka.',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'pending.vendor@test.com'],
            [
                'name' => 'Pending Vendor',
                'password' => $password,
                'role' => 'Vendor',
                'phone' => '+94779876543',
                'business_name' => 'Awaiting Approval Tours',
                'business_description' => 'Vendor account waiting for admin approval.',
                'approval_status' => 'pending',
                'email_verified_at' => now(),
            ]
        );
    }
}
