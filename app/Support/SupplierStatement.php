<?php

namespace App\Support;

use App\Models\Supplier;
use App\Support\Ledger\Ledger;

// حسابات الموردين: كشف الحساب والأرصدة
//
// القاعدة: اللي علينا للمورد = رصيد أول المدة + المشتريات + السولار الآجل − الدفعات
// زي كشف حساب العميل بالظبط بس بالعكس: موجب = علينا للمورد
// والرصيد مش متخزّن، بيتحسب كل مرة من الحركات
//
// الحركات جاية منين؟ من "مصادر الموردين" (supplier_sources) اللي كل موديول كاتبها في config/modules.php
// وبتروح فين؟ صفحة المورد، وتقرير مديونيات الموردين، واللوحة الرئيسية، وملخص السيرفر المركزي
class SupplierStatement
{
    // كشف حساب مورد في فترة. $from و $to اختياريين بالشكل "2026-12-31"
    //
    // بيرجّع:
    // - opening: الرصيد أول الفترة (أول المدة + كل اللي قبل الفترة)
    // - entries: الحركات جوه الفترة، ومع كل حركة credit (علينا) أو debit (دفعنا) والرصيد بعدها
    // - total_credit / total_debit: إجمالي المشتريات والدفعات جوه الفترة
    // - closing: الرصيد آخر الفترة
    public static function for(Supplier $supplier, ?string $from = null, ?string $to = null): array
    {
        return Ledger::statement(
            $supplier->opening_balance ?? '0', Modules::sources('supplier_sources'), $supplier->id,
            $from, $to, plus: 'credit', minus: 'debit',
        );
    }

    // اللي علينا لمورد واحد دلوقتي
    public static function balance(Supplier $supplier): string
    {
        return Ledger::balances([$supplier->id => $supplier->opening_balance ?? '0'], Modules::sources('supplier_sources'))[$supplier->id];
    }

    // اللي علينا لكل الموردين مرة واحدة: [رقم المورد => الرصيد]
    public static function allBalances(): array
    {
        return Ledger::balances(Supplier::orderBy('id')->pluck('opening_balance', 'id')->all(), Modules::sources('supplier_sources'));
    }
}
