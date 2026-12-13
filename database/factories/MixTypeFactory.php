<?php

namespace Database\Factories;

use App\Models\MixType;
use Illuminate\Database\Eloquent\Factories\Factory;

// Factory = مصنع بيانات وهمية للتيستات. MixType::factory()->create() بيعمل خلطة جاهزة
/** @extends Factory<MixType> */
class MixTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            // unique عشان كل خلطة وهمية ياخد اسم مختلف (الاسم في الجدول unique)
            'name' => (string) fake()->unique()->numberBetween(100, 600),
            'default_price' => '1000.00',
            'is_active' => true,
        ];
    }

    // خلطة موقوفة: MixType::factory()->inactive()->create()
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
