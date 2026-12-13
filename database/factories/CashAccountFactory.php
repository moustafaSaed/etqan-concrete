<?php

namespace Database\Factories;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashAccount> */
class CashAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'خزنة '.fake()->unique()->numberBetween(1, 99999),
            'type' => CashAccountType::Cash,
            'opening_balance' => '0.00',
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function bank(): static
    {
        return $this->state(['type' => CashAccountType::Bank]);
    }
}
