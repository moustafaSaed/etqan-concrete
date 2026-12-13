<?php

namespace App\Enums;

// اتجاه الفلوس في الخزنة: داخلة ولا خارجة
enum CashDirection: string
{
    case In = 'in';   // وارد: فلوس دخلت الخزنة
    case Out = 'out'; // منصرف: فلوس خرجت من الخزنة

    public function label(): string
    {
        return match ($this) {
            self::In => 'وارد',
            self::Out => 'منصرف',
        };
    }
}
