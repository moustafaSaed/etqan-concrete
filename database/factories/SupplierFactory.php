<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'مورد '.fake()->unique()->numberBetween(1, 100000),
            'phone' => null,
            'address' => null,
            'opening_balance' => '0',
            'is_active' => true,
            'notes' => null,
        ];
    }
}
