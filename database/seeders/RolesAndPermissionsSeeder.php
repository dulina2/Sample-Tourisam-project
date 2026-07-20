<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // ----------------------------------------------------
        // Define Platform Permissions
        // ----------------------------------------------------

        // Admin permissions
        Permission::create(['name' => 'manage users']);
        Permission::create(['name' => 'manage system settings']);
        Permission::create(['name' => 'view admin dashboard']);
        Permission::create(['name' => 'approve vendor verification']);
        Permission::create(['name' => 'view system audits']);

        // Vendor (Tour Operator) permissions
        Permission::create(['name' => 'manage tours']);
        Permission::create(['name' => 'manage slots']);
        Permission::create(['name' => 'manage vendor bookings']);
        Permission::create(['name' => 'view vendor reports']);
        Permission::create(['name' => 'view vendor dashboard']);

        // Customer (Tourist) permissions
        Permission::create(['name' => 'view listings']);
        Permission::create(['name' => 'book tours']);
        Permission::create(['name' => 'manage customer bookings']);
        Permission::create(['name' => 'submit tour reviews']);
        Permission::create(['name' => 'use ai travel companion']);
        Permission::create(['name' => 'view customer dashboard']);

        // ----------------------------------------------------
        // Define Platform Roles & Assign Permissions
        // ----------------------------------------------------

        // Customer Role
        $customerRole = Role::create(['name' => 'Customer']);
        $customerRole->givePermissionTo([
            'view listings',
            'book tours',
            'manage customer bookings',
            'submit tour reviews',
            'use ai travel companion',
            'view customer dashboard'
        ]);

        // Vendor Role
        $vendorRole = Role::create(['name' => 'Vendor']);
        $vendorRole->givePermissionTo([
            'view listings',
            'manage tours',
            'manage slots',
            'manage vendor bookings',
            'view vendor reports',
            'view vendor dashboard',
            'submit tour reviews'
        ]);

        // Admin Role
        $adminRole = Role::create(['name' => 'Admin']);
        // Super-admin gets all permissions in the system
        $adminRole->givePermissionTo(Permission::all());
    }
}
