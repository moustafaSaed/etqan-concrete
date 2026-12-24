<?php

namespace App\Models;

use App\Enums\PayrollEntryType;
use Database\Factories\PayrollEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// حركة مرتب: إضافي، غياب، حافز، خصم، أو سلفة
// payroll_run_id مش في Fillable عن قصد: بيتحط بس لما المسير يتعمل، مش من الفورم
// الجدول: payroll_entries ← شاشاته في: PayrollEntryController
#[Fillable(['entry_date', 'employee_id', 'type', 'quantity', 'amount', 'cash_account_id', 'description', 'notes'])]
class PayrollEntry extends Model
{
    /** @use HasFactory<PayrollEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'type' => PayrollEntryType::class,
            'quantity' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    // الخزنة اللي السلفة خرجت منها
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    // الحركة اتصرفت في مسير؟ (يبقى متتعدّلش)
    public function isLocked(): bool
    {
        return $this->payroll_run_id !== null;
    }
}
