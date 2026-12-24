<?php

namespace App\Support\Ledger\Supplier;

use App\Enums\SupplierMovementKind;
use App\Models\FuelFill;
use App\Support\Ledger\LedgerSource;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// السولار الآجل (من البنزينة) ← بيزوّد اللي علينا للمورد
class FuelSource extends LedgerSource
{
    protected string $ownerColumn = 'supplier_id';

    protected string $dateColumn = 'fill_date';

    protected string $amountColumn = 'total';

    protected bool $increases = true;

    protected function query(): Builder
    {
        return FuelFill::with('truck');
    }

    /** @param FuelFill $row */
    protected function kind(Model $row): SupplierMovementKind
    {
        return SupplierMovementKind::Fuel;
    }

    /** @param FuelFill $row */
    protected function description(Model $row): string
    {
        return "{$row->truck->label()}: {$row->liters} لتر × {$row->price_per_liter}";
    }

    // لو الموديول مقفول شاشة التعديل مش متاحة، فمنعرضش الرابط
    protected function editUrl(Model $row): ?string
    {
        return Modules::enabled('fleet') ? route('fuel-fills.edit', $row) : null;
    }
}
