<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => 'Customer',
            'approval_status' => 'approved',
            'approved_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => 'Admin',
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function vendor(bool $approved = true): static
    {
        return $this->state(fn () => [
            'role' => 'Vendor',
            'phone' => fake()->phoneNumber(),
            'business_name' => fake()->company(),
            'business_description' => fake()->sentence(12),
            'approval_status' => $approved ? 'approved' : 'pending',
            'approved_at' => $approved ? now() : null,
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn () => [
            'role' => 'Customer',
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }
}
