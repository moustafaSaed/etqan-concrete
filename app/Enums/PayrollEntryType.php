<?php

namespace App\Enums;

// أنواع حركات المرتب
enum PayrollEntryType: string
{
    case Overtime = 'overtime';   // إضافي: بالساعات
    case Absence = 'absence';     // غياب: بالأيام
    case Bonus = 'bonus';         // حافز أو مكافأة: مبلغ
    case Deduction = 'deduction'; // خصم أو جزاء: مبلغ
    case Advance = 'advance';     // سلفة: مبلغ بيخرج من الخزنة ساعتها، ويتخصم في المسير

    public function label(): string
    {
        return match ($this) {
            self::Overtime => 'إضافي',
            self::Absence => 'غياب',
            self::Bonus => 'حافز',
            self::Deduction => 'خصم',
            self::Advance => 'سلفة',
        };
    }

    // النوع ده بيتكتب بعدد (ساعات أو أيام) والبرنامج بيحسب المبلغ؟
    public function usesQuantity(): bool
    {
        return in_array($this, [self::Overtime, self::Absence], true);
    }

    // وحدة العدد: ساعة للإضافي، يوم للغياب
    public function quantityUnit(): ?string
    {
        return match ($this) {
            self::Overtime => 'ساعة',
            self::Absence => 'يوم',
            default => null,
        };
    }

    // بيزوّد الصافي ولا بيقلّله؟
    public function addsToNet(): bool
    {
        return in_array($this, [self::Overtime, self::Bonus], true);
    }
}
