<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/auth/register');
        $response->assertStatus(200);
    }

    public function test_users_can_register_as_customer()
    {
        $response = $this->post('/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'Customer',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'Customer',
        ]);
    }

    public function test_users_can_register_as_vendor_with_required_fields()
    {
        $response = $this->post('/auth/register', [
            'name' => 'Test Vendor',
            'email' => 'vendor@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'Vendor',
            'phone' => '+1234567890',
            'business_name' => 'Test Business',
            'business_description' => 'A test business description',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'vendor@example.com',
            'role' => 'Vendor',
            'phone' => '+1234567890',
        ]);
    }

    public function test_vendor_registration_requires_phone_and_business_fields()
    {
        $response = $this->post('/auth/register', [
            'name' => 'Test Vendor',
            'email' => 'vendor@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'Vendor',
        ]);

        $response->assertSessionHasErrors(['phone', 'business_name', 'business_description']);
    }

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/auth/login');
        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_login_screen()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->post('/auth/login', [
            'email' => 'test@example.com',
            'password' => 'Password123!',
        ]);

        $this->assertAuthenticated();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->post('/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/auth/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_login_is_throttled_after_5_attempts()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/auth/login', [
                'email' => 'test@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/auth/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_remember_me_functionality()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->post('/auth/login', [
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'remember' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertCookie('laravel_session');
    }
}
