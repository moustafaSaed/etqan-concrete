<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\FuelFill;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// السولار اللي اتدفع كاش ← بيقلّل الخزنة
// (الآجل مالوش خزنة، وبيروح لحساب المورد: Supplier\FuelSource)
class FuelSource extends LedgerSource
{
    protected string $dateColumn = 'fill_date';

    protected string $amountColumn = 'total';

    protected function query(): Builder
    {
        return FuelFill::with('truck');
    }

    /** @param FuelFill $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::Fuel;
    }

    /** @param FuelFill $row */
    protected function description(Model $row): string
    {
        return "{$row->truck->label()}: {$row->liters} لتر × {$row->price_per_liter}";
    }
}
