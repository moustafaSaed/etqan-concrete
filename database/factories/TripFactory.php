<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\MixType;
use App\Models\Project;
use App\Models\Trip;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

// نقلة وهمية للتيستات. الأسعار هنا ثابتة ومش محسوبة،
// لأن التيستات اللي بتختبر الحساب بتسجّل النقلة من الفورم (POST /trips)
/** @extends Factory<Trip> */
class TripFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_number' => (string) fake()->unique()->numberBetween(1, 1000000),
            'trip_date' => today(),
            'project_id' => Project::factory(),
            'mix_type_id' => MixType::factory(),
            'quantity' => '8.00',
            'unit_price' => '1000.00',
            'total' => '8000.00',
            'truck_id' => Truck::factory(),
            'driver_id' => Driver::factory(),
            'has_pump' => false,
            'pump_price' => null,
            'notes' => null,
        ];
    }

    // نقلة بمضخة: Trip::factory()->withPump('1500')->create()
    public function withPump(string $price): static
    {
        return $this->state(['has_pump' => true, 'pump_price' => $price]);
    }
}
