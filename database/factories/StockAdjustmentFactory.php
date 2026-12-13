<?php

namespace Database\Factories;

use App\Models\Material;
use App\Models\StockAdjustment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockAdjustment> */
class StockAdjustmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'adjustment_date' => today(),
            'material_id' => Material::factory(),
            'quantity' => '-1.000',
            'reason' => 'فرق جرد',
            'notes' => null,
        ];
    }
}
