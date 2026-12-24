<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\SupplierPayment;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// دفعات الموردين ← بتقلّل الخزنة
// (ونفس الدفعة بتقلّل اللي علينا للمورد: Supplier\PaymentSource)
class SupplierPaymentSource extends LedgerSource
{
    protected string $dateColumn = 'payment_date';

    protected function query(): Builder
    {
        return SupplierPayment::with('supplier');
    }

    /** @param SupplierPayment $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::SupplierPayment;
    }

    /** @param SupplierPayment $row */
    protected function description(Model $row): string
    {
        return $row->supplier->name.' — '.$row->method->label()
            .($row->reference ? " {$row->reference}" : '');
    }
}
