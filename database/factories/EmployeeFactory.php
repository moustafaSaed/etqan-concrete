<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'موظف '.fake()->unique()->numberBetween(1, 100000),
            'job_title' => 'عامل',
            'phone' => null,
            'hire_date' => null,
            'monthly_salary' => '6000.00',
            'overtime_hour_rate' => '40.00',
            'driver_id' => null,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
