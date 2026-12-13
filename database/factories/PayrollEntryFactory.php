<?php

namespace Database\Factories;

use App\Enums\PayrollEntryType;
use App\Models\Employee;
use App\Models\PayrollEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

// حركة مرتب وهمية للتيستات: حافز 100 ج. المبلغ هنا ثابت، والتيست اللي بيختبر الحساب بيسجّل من الفورم
/** @extends Factory<PayrollEntry> */
class PayrollEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'entry_date' => today(),
            'employee_id' => Employee::factory(),
            'type' => PayrollEntryType::Bonus,
            'quantity' => null,
            'amount' => '100.00',
            'cash_account_id' => null,
            'description' => null,
            'notes' => null,
        ];
    }
}
