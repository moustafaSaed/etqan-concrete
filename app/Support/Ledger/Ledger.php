<?php

namespace App\Support\Ledger;

use App\Support\Money;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;

// الحسبة المشتركة لأي كشف حساب: رصيد أول الفترة + الحركات = رصيد آخر الفترة
// بيستخدمها: CashLedger (كشف الخزنة) و SupplierStatement (كشف المورد)
// الحركات نفسها جاية من المصادر (LedgerSource)، فالكلاس ده ميعرفش حاجة عن الموديولات
class Ledger
{
    // $openingBalance = رصيد أول المدة، $sources = المصادر، $ownerId = رقم الخزنة أو المورد
    // $plus و $minus = أسماء العمودين في النتيجة (in/out للخزنة، credit/debit للمورد)
    //
    // بيرجّع: opening، entries (كل حركة ومعاها الرصيد بعدها)، total_{plus}، total_{minus}، closing
    public static function statement(string $openingBalance, array $sources, int $ownerId, ?string $from, ?string $to, string $plus, string $minus): array
    {
        $opening = BigDecimal::of($openingBalance);

        // فيه "من تاريخ"؟ كل اللي قبله بيدخل في رصيد أول الفترة كرقم واحد، من غير ما نحمّل تفاصيله
        if ($from !== null) {
            $dayBefore = Carbon::parse($from)->subDay()->format('Y-m-d');
            $opening = $opening->plus(self::totals($sources, $dayBefore, $ownerId)[$ownerId] ?? 0);
        }

        // نجمع حركات الفترة من كل المصادر
        $entries = [];
        foreach ($sources as $source) {
            array_push($entries, ...$source->movements($ownerId, $from, $to));
        }

        // الترتيب: بالتاريخ، وفي نفس اليوم بنوع الحركة، وبعدين بالأقدم تسجيلًا
        usort($entries, fn ($a, $b) => [$a['date']->format('Y-m-d'), $a['kind']->sortOrder(), $a['model']->id]
            <=> [$b['date']->format('Y-m-d'), $b['kind']->sortOrder(), $b['model']->id]);

        // الرصيد بعد كل حركة = الرصيد اللي قبلها + أثرها
        $balance = $opening;
        $totalPlus = BigDecimal::zero();
        $totalMinus = BigDecimal::zero();
        foreach ($entries as $i => $entry) {
            $effect = BigDecimal::of($entry['effect']);
            $balance = $balance->plus($effect);

            if ($effect->isPositive()) {
                $totalPlus = $totalPlus->plus($effect);
            } else {
                $totalMinus = $totalMinus->plus($effect->negated());
            }

            $entries[$i][$plus] = $effect->isPositive() ? Money::format($effect) : null;
            $entries[$i][$minus] = $effect->isNegative() ? Money::format($effect->negated()) : null;
            $entries[$i]['balance'] = Money::format($balance);
        }

        return [
            'opening' => Money::format($opening),
            'entries' => $entries,
            "total_{$plus}" => Money::format($totalPlus),
            "total_{$minus}" => Money::format($totalMinus),
            'closing' => Money::format($balance),
        ];
    }

    // رصيد الكل مرة واحدة: $openingBalances = [رقم => رصيد أول المدة] ← [رقم => الرصيد]
    // أسرع بكتير من كشف لكل واحد لوحده، لأن كل جدول بيتقري مرة واحدة
    public static function balances(array $openingBalances, array $sources, ?string $upTo = null): array
    {
        $totals = self::totals($sources, $upTo);
        $balances = [];
        foreach ($openingBalances as $ownerId => $opening) {
            $balances[$ownerId] = Money::format(BigDecimal::of($opening)->plus($totals[$ownerId] ?? 0));
        }

        return $balances;
    }

    // مجموع آثار كل المصادر: [رقم => المجموع بالإشارة]
    private static function totals(array $sources, ?string $upTo = null, ?int $ownerId = null): array
    {
        $totals = [];
        foreach ($sources as $source) {
            foreach ($source->effects($upTo, $ownerId) as [$id, $effect]) {
                $totals[$id] = ($totals[$id] ?? BigDecimal::zero())->plus($effect);
            }
        }

        return $totals;
    }
}
