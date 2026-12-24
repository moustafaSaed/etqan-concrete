<?php

namespace App\Models;

use Database\Factories\FuelFillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// تموين سولار لعربية: يا كاش من خزنة (cash_account_id) يا آجل على مورد (supplier_id)
// الجدول: fuel_fills ← شاشاته في: FuelFillController
#[Fillable(['fill_date', 'truck_id', 'liters', 'price_per_liter', 'total', 'odometer', 'cash_account_id', 'supplier_id', 'notes'])]
class FuelFill extends Model
{
    /** @use HasFactory<FuelFillFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fill_date' => 'date',
            'liters' => 'decimal:2',
            'price_per_liter' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // الكلام اللي بيظهر في عمود "اتدفع": اسم الخزنة أو "آجل: اسم المورد"
    public function paidByLabel(): string
    {
        return $this->cashAccount ? $this->cashAccount->name : 'آجل: '.$this->supplier?->name;
    }
}
