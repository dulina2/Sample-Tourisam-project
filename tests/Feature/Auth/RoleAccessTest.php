<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_access_customer_dashboard()
    {
        $customer = User::factory()->create(['role' => 'Customer']);
        
        $response = $this->actingAs($customer)->get('/customer/dashboard');
        $response->assertStatus(200);
    }

    public function test_customer_cannot_access_vendor_dashboard()
    {
        $customer = User::factory()->create(['role' => 'Customer']);
        
        $response = $this->actingAs($customer)->get('/vendor/dashboard');
        $response->assertRedirect('/customer/dashboard');
    }

    public function test_customer_cannot_access_admin_dashboard()
    {
        $customer = User::factory()->create(['role' => 'Customer']);
        
        $response = $this->actingAs($customer)->get('/admin/dashboard');
        $response->assertRedirect('/customer/dashboard');
    }

    public function test_vendor_can_access_vendor_dashboard()
    {
        $vendor = User::factory()->create(['role' => 'Vendor', 'email_verified_at' => now()]);
        
        $response = $this->actingAs($vendor)->get('/vendor/dashboard');
        $response->assertStatus(200);
    }

    public function test_vendor_cannot_access_customer_dashboard()
    {
        $vendor = User::factory()->create(['role' => 'Vendor', 'email_verified_at' => now()]);
        
        $response = $this->actingAs($vendor)->get('/customer/dashboard');
        $response->assertRedirect('/vendor/dashboard');
    }

    public function test_vendor_cannot_access_admin_dashboard()
    {
        $vendor = User::factory()->create(['role' => 'Vendor', 'email_verified_at' => now()]);
        
        $response = $this->actingAs($vendor)->get('/admin/dashboard');
        $response->assertRedirect('/vendor/dashboard');
    }

    public function test_vendor_requires_email_verification()
    {
        $vendor = User::factory()->create(['role' => 'Vendor', 'email_verified_at' => null]);
        
        $response = $this->actingAs($vendor)->get('/vendor/dashboard');
        $response->assertRedirect('/auth/email/verify');
    }

    public function test_admin_can_access_admin_dashboard()
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        
        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
    }

    public function test_admin_can_access_2fa_setup()
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        
        $response = $this->actingAs($admin)->get('/auth/2fa/setup');
        $response->assertStatus(200);
    }

    public function test_customer_cannot_access_2fa_setup()
    {
        $customer = User::factory()->create(['role' => 'Customer']);
        
        $response = $this->actingAs($customer)->get('/auth/2fa/setup');
        $response->assertStatus(403);
    }

    public function test_admin_has_helper_methods()
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isVendor());
        $this->assertFalse($admin->isCustomer());
    }

    public function test_vendor_has_helper_methods()
    {
        $vendor = User::factory()->create(['role' => 'Vendor']);
        
        $this->assertFalse($vendor->isAdmin());
        $this->assertTrue($vendor->isVendor());
        $this->assertFalse($vendor->isCustomer());
    }

    public function test_customer_has_helper_methods()
    {
        $customer = User::factory()->create(['role' => 'Customer']);
        
        $this->assertFalse($customer->isAdmin());
        $this->assertFalse($customer->isVendor());
        $this->assertTrue($customer->isCustomer());
    }
}
