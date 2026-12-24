<?php

namespace App\Models;

use App\Enums\AdjustmentType;
use Brick\Math\BigDecimal;
use Database\Factories\AccountAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// تعديل على حساب عميل: خصم له، أو زيادة عليه، أو تسوية
// الجدول: account_adjustments ← شاشاته في: AccountAdjustmentController
#[Fillable(['customer_id', 'project_id', 'adjustment_date', 'type', 'amount', 'reason', 'notes'])]
class AccountAdjustment extends Model
{
    /** @use HasFactory<AccountAdjustmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'type' => AdjustmentType::class,
            'amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // أثر التعديل ده على مديونية العميل: موجب = بيزوّدها، سالب = بيقلّلها
    // - خصم للعميل: بيقلّل، فبنقلب الإشارة (1000 ← -1000)
    // - خصم لينا: بيزوّد، فبنسيبه زي ما هو
    // - تسوية: بنسيب إشارتها زي ما اتكتبت (موجب يزوّد، سالب يقلّل)
    public function debtEffect(): string
    {
        $amount = BigDecimal::of($this->amount);

        return (string) match ($this->type) {
            AdjustmentType::CustomerDiscount => $amount->negated(),
            AdjustmentType::Charge, AdjustmentType::Settlement => $amount,
        };
    }

    // هل التعديل ده بيزوّد المديونية؟ (بنستخدمها في الشاشة عشان نلوّن المبلغ)
    public function increasesDebt(): bool
    {
        return BigDecimal::of($this->debtEffect())->isPositive();
    }
}
