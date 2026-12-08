<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Default: an active store_staff user in a random store.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role_id' => Role::idFor(Role::STORE_STAFF),
            'store_id' => Store::inRandomOrder()->value('id'),
            'employee_code' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password123'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /** A user waiting for approval. */
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
