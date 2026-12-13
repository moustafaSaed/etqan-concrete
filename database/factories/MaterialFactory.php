<?php

namespace Database\Factories;

use App\Enums\MaterialUnit;
use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Material> */
class MaterialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'خامة '.fake()->unique()->numberBetween(1, 100000),
            'unit' => MaterialUnit::Ton,
            'opening_stock' => '0',
            'reorder_level' => null,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
