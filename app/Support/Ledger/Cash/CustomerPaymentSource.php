<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\Payment;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// دفعات العملاء اللي دخلت خزنة ← بتزوّد الخزنة
// (الشيك اللي لسه متصرفش مالوش خزنة، فمش بيدخل هنا)
class CustomerPaymentSource extends LedgerSource
{
    protected string $dateColumn = 'payment_date';

    protected bool $increases = true;

    protected function query(): Builder
    {
        return Payment::with(['customer', 'project']);
    }

    /** @param Payment $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::CustomerPayment;
    }

    /** @param Payment $row */
    protected function description(Model $row): string
    {
        return $row->customer->name
            .($row->project ? " ({$row->project->name})" : '')
            .' — '.$row->method->label()
            .($row->reference ? " {$row->reference}" : '');
    }
}
