<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class TestUsersSeeder extends Seeder
{
    /**
     * Password for every seeded test account: Password123!
     * (matches what your login page already advertises)
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@ceyloncompass.com'],
            [
                'name' => 'Admin User',
                'password' => 'Password123!',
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
                'password' => 'Password123!',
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
                'password' => 'Password123!',
                'role' => 'Vendor',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'business_name' => 'Test Vendor Co.',
                'business_description' => 'A demo approved vendor account for testing.',
                'phone' => '+94770000000',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'vendor.pending@test.com'],
            [
                'name' => 'Pending Vendor',
                'password' => 'Password123!',
                'role' => 'Vendor',
                'approval_status' => 'pending',
                'business_name' => 'Pending Vendor Co.',
                'business_description' => 'A demo vendor sitting in the approval queue.',
                'phone' => '+94770000001',
                'email_verified_at' => now(),
            ]
        );
    }
}