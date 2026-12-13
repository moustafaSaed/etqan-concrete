<?php

namespace App\Support;

use App\Enums\SupplierMovementKind;
use App\Models\FuelFill;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Brick\Math\BigDecimal;

// حسابات الموردين كلها في مكان واحد
//
// القاعدة:
// اللي علينا للمورد = رصيد أول المدة + المشتريات + السولار الآجل − الدفعات
//
// زي كشف حساب العميل بالظبط بس بالعكس: موجب = علينا للمورد
// والرصيد مش متخزّن، بيتحسب كل مرة من الحركات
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
        $opening = BigDecimal::of($supplier->opening_balance ?? '0');
        $totalCredit = BigDecimal::zero();
        $totalDebit = BigDecimal::zero();
        $entries = [];

        foreach (self::movements($supplier) as $movement) {
            $date = $movement['date']->format('Y-m-d');
            $effect = BigDecimal::of($movement['effect']);

            // قبل الفترة: بتدخل في رصيد أول الفترة بس
            if ($from !== null && $date < $from) {
                $opening = $opening->plus($effect);

                continue;
            }

            // بعد الفترة: متدخلش خالص
            if ($to !== null && $date > $to) {
                continue;
            }

            $entries[] = $movement + [
                // credit = زوّد اللي علينا (شرا)، debit = قلّله (دفعة)
                'credit' => $effect->isPositive() ? AccountStatement::money($effect) : null,
                'debit' => $effect->isNegative() ? AccountStatement::money($effect->negated()) : null,
            ];

            if ($effect->isPositive()) {
                $totalCredit = $totalCredit->plus($effect);
            } else {
                $totalDebit = $totalDebit->plus($effect->negated());
            }
        }

        // الرصيد بعد كل حركة = اللي قبلها + أثرها
        $balance = $opening;
        foreach ($entries as $i => $entry) {
            $balance = $balance->plus($entry['effect']);
            $entries[$i]['balance'] = AccountStatement::money($balance);
        }

        return [
            'opening' => AccountStatement::money($opening),
            'entries' => $entries,
            'total_credit' => AccountStatement::money($totalCredit),
            'total_debit' => AccountStatement::money($totalDebit),
            'closing' => AccountStatement::money($balance),
        ];
    }

    // اللي علينا لمورد واحد دلوقتي
    public static function balance(Supplier $supplier): string
    {
        return self::for($supplier)['closing'];
    }

    // اللي علينا لكل الموردين مرة واحدة: [رقم المورد => الرصيد]
    // بنقرا كل جدول مرة واحدة بس، بدل كشف لكل مورد لوحده
    public static function allBalances(): array
    {
        $balances = [];
        foreach (Supplier::select('id', 'opening_balance')->get() as $supplier) {
            $balances[$supplier->id] = BigDecimal::of($supplier->opening_balance);
        }

        foreach (Purchase::select('supplier_id', 'total')->cursor() as $purchase) {
            $balances[$purchase->supplier_id] = $balances[$purchase->supplier_id]->plus($purchase->total);
        }

        // السولار الآجل (اللي متدفعش كاش)
        foreach (FuelFill::whereNotNull('supplier_id')->select('supplier_id', 'total')->cursor() as $fill) {
            $balances[$fill->supplier_id] = $balances[$fill->supplier_id]->plus($fill->total);
        }

        foreach (SupplierPayment::select('supplier_id', 'amount')->cursor() as $payment) {
            $balances[$payment->supplier_id] = $balances[$payment->supplier_id]->minus($payment->amount);
        }

        return array_map(fn (BigDecimal $balance) => AccountStatement::money($balance), $balances);
    }

    // كل حركات مورد واحد مترتبة بالتاريخ
    // كل حركة: date, kind, model, description, effect
    private static function movements(Supplier $supplier): array
    {
        $movements = [];

        // 1) المشتريات: بتزوّد اللي علينا
        foreach (Purchase::with('material')->where('supplier_id', $supplier->id)->get() as $purchase) {
            $movements[] = [
                'date' => $purchase->purchase_date,
                'kind' => SupplierMovementKind::Purchase,
                'model' => $purchase,
                // + 0 بيشيل الأصفار الزيادة: "12.500" ← 12.5
                'description' => ($purchase->quantity + 0)." {$purchase->material->unit->label()} {$purchase->material->name}"
                    .' × '.$purchase->unit_price
                    .($purchase->reference ? " (فاتورة {$purchase->reference})" : ''),
                'effect' => (string) BigDecimal::of($purchase->total),
            ];
        }

        // 2) السولار الآجل: بيزوّد اللي علينا
        foreach (FuelFill::with('truck')->where('supplier_id', $supplier->id)->get() as $fill) {
            $movements[] = [
                'date' => $fill->fill_date,
                'kind' => SupplierMovementKind::Fuel,
                'model' => $fill,
                'description' => "{$fill->truck->label()}: {$fill->liters} لتر × {$fill->price_per_liter}",
                'effect' => (string) BigDecimal::of($fill->total),
            ];
        }

        // 3) الدفعات: بتقلّل اللي علينا
        foreach (SupplierPayment::with('cashAccount')->where('supplier_id', $supplier->id)->get() as $payment) {
            $movements[] = [
                'date' => $payment->payment_date,
                'kind' => SupplierMovementKind::Payment,
                'model' => $payment,
                'description' => $payment->method->label().' من '.$payment->cashAccount->name
                    .($payment->reference ? " ({$payment->reference})" : ''),
                'effect' => (string) BigDecimal::of($payment->amount)->negated(),
            ];
        }

        // الترتيب: بالتاريخ، وفي نفس اليوم بنوع الحركة، وبعدين بالأقدم تسجيلًا
        usort($movements, fn ($a, $b) => [$a['date']->format('Y-m-d'), $a['kind']->sortOrder(), $a['model']->id]
            <=> [$b['date']->format('Y-m-d'), $b['kind']->sortOrder(), $b['model']->id]);

        return $movements;
    }
}
