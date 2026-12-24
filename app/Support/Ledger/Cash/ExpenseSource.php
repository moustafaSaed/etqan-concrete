<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\Expense;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// المصروفات ← بتقلّل الخزنة
class ExpenseSource extends LedgerSource
{
    protected string $dateColumn = 'expense_date';

    protected function query(): Builder
    {
        return Expense::with('category');
    }

    /** @param Expense $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::Expense;
    }

    /** @param Expense $row */
    protected function description(Model $row): string
    {
        return "{$row->category->name}: {$row->description}"
            .($row->paid_to ? " (لـ {$row->paid_to})" : '');
    }
}
