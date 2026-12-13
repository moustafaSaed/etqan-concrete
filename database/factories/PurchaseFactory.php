<?php

namespace Database\Factories;

use App\Models\Material;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

// شرا وهمي للتيستات. الإجمالي هنا ثابت، والتيست اللي بيختبر الحساب بيسجّل من الفورم
/** @extends Factory<Purchase> */
class PurchaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'purchase_date' => today(),
            'supplier_id' => Supplier::factory(),
            'material_id' => Material::factory(),
            'quantity' => '10.000',
            'unit_price' => '100.00',
            'total' => '1000.00',
            'reference' => null,
            'notes' => null,
        ];
    }
}
