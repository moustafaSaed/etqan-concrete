<?php

namespace App\Support\Ledger\Supplier;

use App\Enums\SupplierMovementKind;
use App\Models\SupplierPayment;
use App\Support\Ledger\LedgerSource;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// دفعات الموردين ← بتقلّل اللي علينا للمورد
// (ونفس الدفعة بتقلّل الخزنة: Cash\SupplierPaymentSource)
class PaymentSource extends LedgerSource
{
    protected string $ownerColumn = 'supplier_id';

    protected string $dateColumn = 'payment_date';

    protected function query(): Builder
    {
        return SupplierPayment::with('cashAccount');
    }

    /** @param SupplierPayment $row */
    protected function kind(Model $row): SupplierMovementKind
    {
        return SupplierMovementKind::Payment;
    }

    /** @param SupplierPayment $row */
    protected function description(Model $row): string
    {
        return $row->method->label().' من '.$row->cashAccount->name
            .($row->reference ? " ({$row->reference})" : '');
    }

    // لو الموديول مقفول شاشة التعديل مش متاحة، فمنعرضش الرابط
    protected function editUrl(Model $row): ?string
    {
        return Modules::enabled('materials') ? route('supplier-payments.edit', $row) : null;
    }
}
