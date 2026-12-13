<?php

namespace App\Enums;

// أنواع الحركات اللي بتظهر في كارت الخامة (حركة المخزن)
enum StockMovementKind: string
{
    case Purchase = 'purchase';       // شرا: وارد للمخزن
    case Adjustment = 'adjustment';   // تسوية جرد: + أو −
    case Consumption = 'consumption'; // استهلاك النقلات: منصرف

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'شرا',
            self::Adjustment => 'تسوية جرد',
            self::Consumption => 'استهلاك نقلات',
        };
    }

    // في نفس اليوم: الوارد الأول، وبعدين التسويات، وبعدين الاستهلاك
    public function sortOrder(): int
    {
        return match ($this) {
            self::Purchase => 1,
            self::Adjustment => 2,
            self::Consumption => 3,
        };
    }
}
