<?php

namespace Database\Factories;

use App\Enums\AdjustmentType;
use App\Models\AccountAdjustment;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountAdjustment> */
class AccountAdjustmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'project_id' => null,
            'adjustment_date' => today(),
            'type' => AdjustmentType::CustomerDiscount,
            'amount' => '500.00',
            'reason' => 'خصم',
            'notes' => null,
        ];
    }
}
