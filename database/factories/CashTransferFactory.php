<?php

namespace Database\Factories;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashTransfer> */
class CashTransferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transfer_date' => today(),
            'from_account_id' => CashAccount::factory(),
            'to_account_id' => CashAccount::factory()->bank(),
            'amount' => '1000.00',
            'notes' => null,
        ];
    }
}
