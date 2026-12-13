<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            // لو محددناش عميل، الـ Factory بيعمل عميل جديد للمشروع تلقائي
            'customer_id' => Customer::factory(),
            'name' => 'مشروع '.fake()->unique()->numberBetween(1, 100000),
            'location' => null,
            'notes' => null,
        ];
    }
}
