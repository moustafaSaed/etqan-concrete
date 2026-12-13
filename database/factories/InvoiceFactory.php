<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'project_id' => null,
            'invoice_date' => today(),
            'period_from' => today()->startOfMonth(),
            'period_to' => today(),
            'total' => '0.00',
            'notes' => null,
        ];
    }
}
