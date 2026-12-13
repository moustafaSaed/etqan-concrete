<?php

namespace App\Enums;

// أنواع الحركات اللي بتظهر في كشف حساب الخزنة
enum CashMovementKind: string
{
    case CustomerPayment = 'customer_payment'; // دفعة من عميل: وارد
    case ManualIn = 'manual_in';               // وارد يدوي (صاحب المحطة حط فلوس مثلًا)
    case TransferIn = 'transfer_in';           // تحويل جاي من خزنة تانية
    case Expense = 'expense';                  // مصروف: منصرف
    case SupplierPayment = 'supplier_payment'; // دفعة لمورد: منصرف
    case ManualOut = 'manual_out';             // منصرف يدوي (سحب مثلًا)
    case TransferOut = 'transfer_out';         // تحويل رايح لخزنة تانية

    public function label(): string
    {
        return match ($this) {
            self::CustomerPayment => 'دفعة عميل',
            self::ManualIn => 'وارد',
            self::TransferIn => 'تحويل وارد',
            self::Expense => 'مصروف',
            self::SupplierPayment => 'دفعة مورد',
            self::ManualOut => 'منصرف',
            self::TransferOut => 'تحويل صادر',
        };
    }

    // ترتيب الحركات اللي في نفس اليوم: الوارد الأول وبعدين المنصرف
    // عشان الرصيد في نص اليوم ميبانش بالسالب من غير داعي
    public function sortOrder(): int
    {
        return match ($this) {
            self::CustomerPayment => 1,
            self::ManualIn => 2,
            self::TransferIn => 3,
            self::Expense => 4,
            self::SupplierPayment => 5,
            self::ManualOut => 6,
            self::TransferOut => 7,
        };
    }
}
