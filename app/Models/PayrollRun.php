<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// مسير شهر: اتعمل مرة واحدة، وإجمالي الصافي خرج من خزنة يوم الصرف
// الجدول: payroll_runs ← شاشاته في: PayrollRunController
#[Fillable(['month', 'pay_date', 'cash_account_id', 'total_net', 'notes'])]
class PayrollRun extends Model
{
    protected function casts(): array
    {
        return [
            'pay_date' => 'date',
            'total_net' => 'decimal:2',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollLine::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(PayrollEntry::class);
    }
}
