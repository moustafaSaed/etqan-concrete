<?php

namespace Database\Factories;

use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Truck> */
class TruckFactory extends Factory
{
    public function definition(): array
    {
        return [
            // لوحة شكلها مصري: 3 حروف و 3 أرقام. unique لأن اللوحة متتكررش
            'plate_number' => 'أ ب ج '.fake()->unique()->numberBetween(100, 9999),
            'code' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
