<?php

namespace App\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// مورد. اللي علينا له مش متخزّن هنا، بيتحسب من المشتريات والدفعات
// الجدول: suppliers ← شاشاته في: SupplierController
#[Fillable(['name', 'phone', 'address', 'opening_balance', 'is_active', 'notes'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // الموردين الشغالين بس
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
