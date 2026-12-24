<?php

namespace App\Models;

use App\Enums\CashAccountType;
use Database\Factories\CashAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// خزنة أو حساب بنك. الرصيد مش متخزّن هنا، بيتحسب من الحركات
// الجدول: cash_accounts ← شاشاته في: CashAccountController
#[Fillable(['name', 'type', 'opening_balance', 'is_active', 'notes'])]
class CashAccount extends Model
{
    /** @use HasFactory<CashAccountFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => CashAccountType::class,
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // الخزن الشغالة بس، عشان الموقوفة متظهرش في الفورمات الجديدة
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
