<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\CashAccount;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SupplierPayment> */
class SupplierPaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_date' => today(),
            'supplier_id' => Supplier::factory(),
            'cash_account_id' => CashAccount::factory(),
            'amount' => '1000.00',
            'method' => PaymentMethod::Cash,
            'reference' => null,
            'notes' => null,
        ];
    }
}
