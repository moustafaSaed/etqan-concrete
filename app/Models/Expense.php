<?php

namespace App\Models;

use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// مصروف: فلوس خرجت من خزنة على بند
// الجدول: expenses ← شاشاته في: ExpenseController
#[Fillable(['expense_date', 'expense_category_id', 'cash_account_id', 'truck_id', 'amount', 'paid_to', 'description', 'notes'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        // اسم العمود مش category_id، فبنقوله اسمه
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    // العربية اللي المصروف ده عليها (صيانة مثلًا). ممكن تبقى فاضية
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }
}
