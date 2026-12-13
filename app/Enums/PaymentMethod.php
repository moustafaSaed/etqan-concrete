<?php

namespace App\Enums;

// طريقة الدفع
enum PaymentMethod: string
{
    case Cash = 'cash';         // كاش
    case Transfer = 'transfer'; // تحويل بنكي أو محفظة
    case Cheque = 'cheque';     // شيك

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'كاش',
            self::Transfer => 'تحويل',
            self::Cheque => 'شيك',
        };
    }
}
