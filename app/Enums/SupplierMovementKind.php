<?php

namespace App\Enums;

// أنواع الحركات اللي بتظهر في كشف حساب المورد
enum SupplierMovementKind: string
{
    case Purchase = 'purchase'; // شرا: بيزوّد اللي علينا
    case Payment = 'payment';   // دفعة: بتقلّل اللي علينا

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'شرا',
            self::Payment => 'دفعة',
        };
    }

    // في نفس اليوم: الشرا الأول وبعدين الدفع
    public function sortOrder(): int
    {
        return match ($this) {
            self::Purchase => 1,
            self::Payment => 2,
        };
    }
}
