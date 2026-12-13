<?php

namespace App\Enums;

// أنواع الحركات اللي بتظهر في كشف الحساب
enum MovementKind: string
{
    case Trip = 'trip';             // نقلة (خرسانة + مضخة): بتزوّد المديونية
    case Adjustment = 'adjustment'; // تعديل على الحساب: يزوّد أو يقلّل حسب نوعه
    case Payment = 'payment';       // دفعة: بتقلّل المديونية

    public function label(): string
    {
        return match ($this) {
            self::Trip => 'نقلة',
            self::Adjustment => 'تعديل',
            self::Payment => 'دفعة',
        };
    }

    // ترتيب الحركات اللي في نفس اليوم: النقلات الأول، بعدين التعديلات، وفي الآخر المدفوعات
    // عشان الرصيد اللي في نص اليوم يبقى منطقي (الشغل الأول وبعدين الفلوس)
    public function sortOrder(): int
    {
        return match ($this) {
            self::Trip => 1,
            self::Adjustment => 2,
            self::Payment => 3,
        };
    }
}
