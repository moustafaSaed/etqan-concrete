<?php

namespace App\Enums;

// وحدة قياس الخامة: بيها بنكتب الكميات في الشرا والمخزن والوصفة
enum MaterialUnit: string
{
    case Ton = 'ton';           // طن (الأسمنت غالبًا)
    case CubicMeter = 'm3';     // متر مكعب (الرمل والسن)
    case Kilogram = 'kg';       // كيلو
    case Liter = 'liter';       // لتر (الإضافات)
    case Bag = 'bag';           // شيكارة

    // الاسم العربي اللي بيظهر في الشاشة
    public function label(): string
    {
        return match ($this) {
            self::Ton => 'طن',
            self::CubicMeter => 'م³',
            self::Kilogram => 'كيلو',
            self::Liter => 'لتر',
            self::Bag => 'شيكارة',
        };
    }
}
