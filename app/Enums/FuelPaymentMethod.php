<?php

namespace App\Enums;

// السولار اتدفع إزاي (اختيار في فورم التموين، مش عمود في الجدول)
enum FuelPaymentMethod: string
{
    case Cash = 'cash';     // كاش من خزنة ← cash_account_id
    case Credit = 'credit'; // آجل على مورد ← supplier_id

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'كاش من خزنة',
            self::Credit => 'آجل على مورد (البنزينة)',
        };
    }
}
