<?php

namespace App\Models;

use Database\Factories\CashTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// تحويل فلوس من خزنة لخزنة
// الجدول: cash_transfers ← شاشاته في: CashTransferController
#[Fillable(['transfer_date', 'from_account_id', 'to_account_id', 'amount', 'notes'])]
class CashTransfer extends Model
{
    /** @use HasFactory<CashTransferFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    // الخزنة اللي الفلوس طلعت منها
    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'from_account_id');
    }

    // الخزنة اللي الفلوس دخلتها
    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'to_account_id');
    }
}
