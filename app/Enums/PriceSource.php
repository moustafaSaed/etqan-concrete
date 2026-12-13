<?php

namespace App\Enums;

// السعر اللي اتاخد للنقلة جه منين؟ بنستخدمه عشان نوضّح لمدخل البيانات في الفورم
// الترتيب هنا هو نفس ترتيب الأولوية: المشروع الأول، بعدين العميل، بعدين العام
enum PriceSource: string
{
    case Project = 'project';   // سعر خاص بالمشروع
    case Customer = 'customer'; // سعر خاص بالعميل (لكل مشاريعه)
    case Default = 'default';   // السعر العام للخلطة

    public function label(): string
    {
        return match ($this) {
            self::Project => 'سعر خاص بالمشروع',
            self::Customer => 'سعر خاص بالعميل',
            self::Default => 'السعر العام للخلطة',
        };
    }
}
