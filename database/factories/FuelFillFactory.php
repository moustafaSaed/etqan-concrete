<?php

namespace Database\Factories;

use App\Models\CashAccount;
use App\Models\FuelFill;
use App\Models\Supplier;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

// تموين سولار وهمي للتيستات: كاش من خزنة جديدة. للآجل: ->onCredit()
/** @extends Factory<FuelFill> */
class FuelFillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fill_date' => today(),
            'truck_id' => Truck::factory(),
            'liters' => '100.00',
            'price_per_liter' => '15.00',
            'total' => '1500.00',
            'odometer' => null,
            'cash_account_id' => CashAccount::factory(),
            'supplier_id' => null,
            'notes' => null,
        ];
    }

    // آجل على مورد بدل الخزنة
    public function onCredit(?Supplier $supplier = null): static
    {
        return $this->state(['cash_account_id' => null, 'supplier_id' => $supplier?->id ?? Supplier::factory()]);
    }
}
