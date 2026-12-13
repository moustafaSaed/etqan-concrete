<?php

namespace App\Enums;

// Enum = قايمة قيم ثابتة. بدل ما نكتب 'owner' كنص في كل حتة ونغلط في الإملا،
// بنكتب UserRole::Owner والـ PHP نفسه يتأكد إن القيمة صح
enum UserRole: string
{
    case DataEntry = 'data_entry'; // مدخل بيانات: بيضيف ويعدّل
    case Owner = 'owner';          // المالك: بيشوف التقارير بس

    // الاسم العربي اللي بيظهر في الشاشة
    public function label(): string
    {
        return match ($this) {
            self::DataEntry => 'مدخل بيانات',
            self::Owner => 'المالك',
        };
    }
}
