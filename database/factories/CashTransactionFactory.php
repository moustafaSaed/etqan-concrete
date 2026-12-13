<?php

namespace Database\Factories;

use App\Enums\CashDirection;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashTransaction> */
class CashTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transaction_date' => today(),
            'cash_account_id' => CashAccount::factory(),
            'direction' => CashDirection::In,
            'amount' => '1000.00',
            'description' => 'حركة تجربة',
            'notes' => null,
        ];
    }

    public function out(): static
    {
        return $this->state(['direction' => CashDirection::Out]);
    }
}
