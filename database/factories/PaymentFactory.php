<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'project_id' => null,
            'payment_date' => today(),
            'amount' => '5000.00',
            'method' => PaymentMethod::Cash,
            'reference' => null,
            'notes' => null,
        ];
    }
}
