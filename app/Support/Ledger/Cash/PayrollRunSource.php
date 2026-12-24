<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\PayrollRun;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// مسيرات المرتبات ← إجمالي الصافي بيقلّل الخزنة يوم الصرف
class PayrollRunSource extends LedgerSource
{
    protected string $dateColumn = 'pay_date';

    protected string $amountColumn = 'total_net';

    protected function query(): Builder
    {
        return PayrollRun::withCount('lines');
    }

    /** @param PayrollRun $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::Payroll;
    }

    /** @param PayrollRun $row */
    protected function description(Model $row): string
    {
        return "مسير شهر {$row->month} ({$row->lines_count} موظف)";
    }
}
