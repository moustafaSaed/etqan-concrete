<?php

namespace Database\Factories;

use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expense> */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'expense_date' => today(),
            'expense_category_id' => ExpenseCategory::factory(),
            'cash_account_id' => CashAccount::factory(),
            'amount' => '500.00',
            'paid_to' => null,
            'description' => 'مصروف تجربة',
            'notes' => null,
        ];
    }
}
