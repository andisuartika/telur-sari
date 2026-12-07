<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_active' => true,
        ];
    }

    /** Pengguna dengan peran pemilik (akses penuh). */
    public function owner(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => 'Owner'], ['is_owner' => true, 'description' => 'Pemilik usaha, akses penuh'])->id,
        ]);
    }

    /** Pengguna dengan peran biasa yang izinnya ditentukan. @param list<string> $permissions */
    public function withPermissions(array $permissions, string $roleName = 'Staf'): static
    {
        return $this->state(fn () => [
            'role_id' => Role::updateOrCreate(['name' => $roleName], ['permissions' => $permissions])->id,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
