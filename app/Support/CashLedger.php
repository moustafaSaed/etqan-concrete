<?php

namespace App\Support;

use App\Enums\CashMovementKind;
use App\Models\CashAccount;
use App\Support\Ledger\Ledger;
use Brick\Math\BigDecimal;

// حسابات الخزنة: كشف الحساب، والأرصدة، وتقرير اليوم
//
// القاعدة: رصيد الخزنة = الرصيد الافتتاحي + كل اللي دخلها − كل اللي خرج منها
// والرصيد مش متخزّن في أي حتة، بيتحسب كل مرة من الحركات نفسها
//
// الحركات جاية منين؟ من "مصادر الخزنة" (cash_sources) اللي كل موديول كاتبها في config/modules.php:
// دفعات العملاء، المصروفات، دفعات الموردين، السولار الكاش، السلف، المرتبات، الوارد والمنصرف اليدوي، التحويلات
// وبتروح فين؟ شاشات الخزن، واللوحة الرئيسية، وتقرير الخزنة اليومي، والملخص اللي بيتبعت للسيرفر المركزي
class CashLedger
{
    // كشف حساب خزنة في فترة. $from و $to اختياريين بالشكل "2026-12-31"
    //
    // بيرجّع:
    // - opening: الرصيد أول الفترة (الافتتاحي + كل اللي قبل الفترة)
    // - entries: الحركات جوه الفترة بالترتيب، ومع كل حركة in أو out والرصيد بعدها
    // - total_in / total_out: إجمالي الوارد والمنصرف جوه الفترة
    // - closing: الرصيد آخر الفترة
    public static function for(CashAccount $account, ?string $from = null, ?string $to = null): array
    {
        return Ledger::statement(
            $account->opening_balance ?? '0', Modules::sources('cash_sources'), $account->id,
            $from, $to, plus: 'in', minus: 'out',
        );
    }

    // رصيد خزنة واحدة دلوقتي (أو لحد آخر يوم معيّن)
    public static function balance(CashAccount $account, ?string $upTo = null): string
    {
        return Ledger::balances([$account->id => $account->opening_balance ?? '0'], Modules::sources('cash_sources'), $upTo)[$account->id];
    }

    // رصيد كل الخزن مرة واحدة: [رقم الخزنة => الرصيد]
    // $upTo اختياري: الرصيد في آخر اليوم ده (من غير اللي بعده)
    public static function allBalances(?string $upTo = null): array
    {
        return Ledger::balances(CashAccount::orderBy('id')->pluck('opening_balance', 'id')->all(), Modules::sources('cash_sources'), $upTo);
    }

    // تقرير خزنة يوم واحد ($date بالشكل "2026-12-31")
    //
    // بيرجّع:
    // - accounts: لكل خزنة: الخزنة نفسها، رصيد أول اليوم، الوارد، المنصرف، رصيد آخر اليوم، وحركات اليوم
    // - totals: نفس الأرقام لكل الخزن مع بعض (من غير التحويلات بين الخزن في الوارد والمنصرف)
    //
    // رصيد أول اليوم = رصيد آخر اليوم اللي قبله (نفس الكشف بفترة يوم واحد)
    public static function daily(string $date): array
    {
        $rows = [];
        $totals = ['opening' => BigDecimal::zero(), 'in' => BigDecimal::zero(), 'out' => BigDecimal::zero(), 'closing' => BigDecimal::zero()];

        foreach (CashAccount::orderByDesc('is_active')->orderBy('id')->get() as $account) {
            $ledger = self::for($account, $date, $date);

            // الخزنة الموقوفة اللي مفيهاش فلوس ولا حركات النهارده مالهاش لازمة في التقرير
            $isEmpty = BigDecimal::of($ledger['opening'])->isZero() && $ledger['entries'] === [];
            if (! $account->is_active && $isEmpty) {
                continue;
            }

            $rows[] = [
                'account' => $account,
                'opening' => $ledger['opening'],
                'in' => $ledger['total_in'],
                'out' => $ledger['total_out'],
                'closing' => $ledger['closing'],
                'entries' => $ledger['entries'],
            ];

            $totals['opening'] = $totals['opening']->plus($ledger['opening']);
            $totals['closing'] = $totals['closing']->plus($ledger['closing']);

            // في الإجمالي: التحويلات بين الخزن مش بنحسبها وارد ولا منصرف
            // لأنها فلوس اتنقلت من جيب لجيب، ومدخلتش المحطة ولا خرجت منها
            foreach ($ledger['entries'] as $entry) {
                if (in_array($entry['kind'], [CashMovementKind::TransferIn, CashMovementKind::TransferOut], true)) {
                    continue;
                }
                $totals['in'] = $totals['in']->plus($entry['in'] ?? '0');
                $totals['out'] = $totals['out']->plus($entry['out'] ?? '0');
            }
        }

        return [
            'accounts' => $rows,
            'totals' => array_map(fn (BigDecimal $amount) => Money::format($amount), $totals),
        ];
    }
}
