<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Enums\PayrollEntryType;
use App\Models\PayrollEntry;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// سلف الموظفين ← بتقلّل الخزنة يوم ما تتسجّل
// (وبعدين بتتخصم من المرتب في المسير، فمش بتتحسب مرتين)
class EmployeeAdvanceSource extends LedgerSource
{
    protected string $dateColumn = 'entry_date';

    protected function query(): Builder
    {
        return PayrollEntry::with('employee')->where('type', PayrollEntryType::Advance);
    }

    /** @param PayrollEntry $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::EmployeeAdvance;
    }

    /** @param PayrollEntry $row */
    protected function description(Model $row): string
    {
        return $row->employee->name.($row->description ? " — {$row->description}" : '');
    }
}
