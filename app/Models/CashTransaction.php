<?php

namespace App\Models;

use App\Enums\CashDirection;
use Database\Factories\CashTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// وارد أو منصرف يدوي في خزنة
// الجدول: cash_transactions ← شاشاته في: CashTransactionController
#[Fillable(['transaction_date', 'cash_account_id', 'direction', 'amount', 'description', 'notes'])]
class CashTransaction extends Model
{
    /** @use HasFactory<CashTransactionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'direction' => CashDirection::class,
            'amount' => 'decimal:2',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }
}
