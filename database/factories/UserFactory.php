<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// الـ Factory بيعمل مستخدمين وهميين بسرعة، بنستخدمه في الـ Tests
/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    // القيم الافتراضية لأي مستخدم وهمي
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'role' => UserRole::DataEntry,
            'is_active' => true,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    // User::factory()->owner()->create() بيعمل مستخدم بصلاحية المالك
    public function owner(): static
    {
        return $this->state(fn () => ['role' => UserRole::Owner]);
    }

    // مستخدم موقوف
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
