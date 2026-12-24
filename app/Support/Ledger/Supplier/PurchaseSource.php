<?php

namespace App\Support\Ledger\Supplier;

use App\Enums\SupplierMovementKind;
use App\Models\Purchase;
use App\Support\Ledger\LedgerSource;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// المشتريات ← بتزوّد اللي علينا للمورد (كل الشرا بيتسجّل آجل)
class PurchaseSource extends LedgerSource
{
    protected string $ownerColumn = 'supplier_id';

    protected string $dateColumn = 'purchase_date';

    protected string $amountColumn = 'total';

    protected bool $increases = true;

    protected function query(): Builder
    {
        return Purchase::with('material');
    }

    /** @param Purchase $row */
    protected function kind(Model $row): SupplierMovementKind
    {
        return SupplierMovementKind::Purchase;
    }

    /** @param Purchase $row */
    protected function description(Model $row): string
    {
        return ($row->quantity + 0)." {$row->material->unit->label()} {$row->material->name}" // + 0 بيشيل الأصفار الزيادة: "12.500" ← 12.5
            .' × '.$row->unit_price
            .($row->reference ? " (فاتورة {$row->reference})" : '');
    }

    // لو الموديول مقفول شاشة التعديل مش متاحة، فمنعرضش الرابط
    protected function editUrl(Model $row): ?string
    {
        return Modules::enabled('materials') ? route('purchases.edit', $row) : null;
    }
}
