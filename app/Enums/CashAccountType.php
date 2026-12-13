<?php

namespace App\Enums;

// نوع الخزنة أو الحساب اللي فيه فلوس المحطة
enum CashAccountType: string
{
    case Cash = 'cash'; // خزنة كاش في المحطة
    case Bank = 'bank'; // حساب بنك أو محفظة إلكترونية

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'خزنة كاش',
            self::Bank => 'بنك / محفظة',
        };
    }
}
