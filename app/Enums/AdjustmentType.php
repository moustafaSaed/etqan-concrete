<?php

namespace App\Enums;

// أنواع التعديلات على حساب العميل
enum AdjustmentType: string
{
    case CustomerDiscount = 'customer_discount'; // خصم للعميل: بيقلّل مديونيته
    case Charge = 'charge';                      // خصم لينا: مبلغ زيادة على العميل (غرامة، فرق سعر)
    case Settlement = 'settlement';              // تسوية: موجب أو سالب، لتصفية حساب أو تصحيح غلط

    public function label(): string
    {
        return match ($this) {
            self::CustomerDiscount => 'خصم للعميل',
            self::Charge => 'خصم لينا (زيادة على العميل)',
            self::Settlement => 'تسوية',
        };
    }

    // هل النوع ده بيسمح بمبلغ سالب؟ التسوية بس
    public function allowsNegative(): bool
    {
        return $this === self::Settlement;
    }
}
