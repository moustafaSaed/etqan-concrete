<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashDirection;
use App\Enums\CashMovementKind;
use App\Models\CashTransaction;
use App\Support\Ledger\LedgerSource;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// الوارد والمنصرف اليدوي ← بيزوّد أو يقلّل الخزنة حسب الاتجاه
class ManualTransactionSource extends LedgerSource
{
    protected string $dateColumn = 'transaction_date';

    protected function query(): Builder
    {
        return CashTransaction::query();
    }

    /** @param CashTransaction $row */
    protected function kind(Model $row): CashMovementKind
    {
        return $row->direction === CashDirection::In ? CashMovementKind::ManualIn : CashMovementKind::ManualOut;
    }

    /** @param CashTransaction $row */
    protected function description(Model $row): string
    {
        return $row->description;
    }

    // المبلغ في الجدول دايمًا موجب، والاتجاه هو اللي بيحدد الإشارة
    /** @param CashTransaction $row */
    protected function effect(Model $row): BigDecimal
    {
        $amount = BigDecimal::of($row->amount);

        return $row->direction === CashDirection::In ? $amount : $amount->negated();
    }
}
