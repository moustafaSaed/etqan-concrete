<?php

namespace App\Support\Sync;

use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\Trip;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use App\Support\MaterialStock;
use App\Support\Modules;
use App\Support\Money;
use App\Support\SupplierStatement;
use Brick\Math\BigDecimal;

// (جهاز المحطة) ملخص أرقام المحطة اللي بيتبعت للسيرفر مع كل مزامنة
// ليه نحسبه هنا؟ عشان بنستخدم نفس كود التقارير بالظبط، فلوحة المالك بتعرض نفس الأرقام اللي في المحطة
// كل الفلوس نصوص ("1234.50") مش أرقام عشرية، عشان متتقرّبش غلط في الـ JSON
class SyncSummary
{
    // أقصى عدد عملاء نبعتهم في قايمة "أكبر المديونيات"
    public const TOP_DEBTORS = 10;

    public static function build(): array
    {
        $today = today()->format('Y-m-d');
        $monthStart = today()->startOfMonth()->format('Y-m-d');
        $hasMaterials = Modules::enabled('materials'); // الموديول مقفول؟ أرقامه بتتبعت أصفار

        return [
            // وقت الحساب بتوقيت المحطة، عشان المالك يعرف الأرقام دي قديمة قد إيه
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'today' => self::sales($today, $today),
            'month' => self::sales($monthStart, $today) + [
                'from' => $monthStart,
                'expenses' => Money::sum(Expense::whereDate('expense_date', '>=', $monthStart)->whereDate('expense_date', '<=', $today)->pluck('amount')),
            ],
            'customers' => self::customers(),
            'suppliers_debt' => Money::sum(array_filter($hasMaterials ? SupplierStatement::allBalances() : [], fn ($b) => BigDecimal::of($b)->isPositive())),
            'suppliers_count' => $hasMaterials ? Supplier::count() : 0,
            'cash' => self::cash(),
            // الخامات اللي وصلت لحد الطلب: [الاسم، الرصيد، الوحدة]
            'low_stock' => array_map(fn ($row) => [
                'name' => $row['material']->name,
                'stock' => $row['stock'],
                'unit' => $row['material']->unit->label(),
            ], $hasMaterials ? MaterialStock::lowStock() : []),
        ];
    }

    // النقلات والمبيعات والتحصيل في فترة
    private static function sales(string $from, string $to): array
    {
        $trips = Trip::whereDate('trip_date', '>=', $from)->whereDate('trip_date', '<=', $to)->get();

        return [
            'trips' => $trips->count(),
            'quantity' => Money::sum($trips->pluck('quantity')),
            // المبيعات = الخرسانة + المضخات (اللي العميل مطالب بيه)
            'sales' => Money::sum($trips->map(fn (Trip $trip) => $trip->amountDue())),
            'payments' => Money::sum(Payment::whereDate('payment_date', '>=', $from)->whereDate('payment_date', '<=', $to)->pluck('amount')),
        ];
    }

    // مديونيات العملاء: الإجمالي، وعدد اللي عليهم فلوس، وأكبر 10
    private static function customers(): array
    {
        $debts = array_filter(AccountStatement::allBalances(), fn ($balance) => BigDecimal::of($balance)->isPositive());
        uasort($debts, fn ($a, $b) => BigDecimal::of($b)->compareTo($a));
        $top = array_slice($debts, 0, self::TOP_DEBTORS, preserve_keys: true);
        $names = Customer::whereIn('id', array_keys($top))->pluck('name', 'id');

        return [
            'debt' => Money::sum($debts),
            'debtors' => count($debts),
            'top_debtors' => array_map(
                fn ($id, $balance) => ['name' => $names[$id] ?? '؟', 'balance' => $balance],
                array_keys($top),
                $top,
            ),
        ];
    }

    // رصيد كل خزنة شغالة، والإجمالي
    private static function cash(): array
    {
        $balances = CashLedger::allBalances();
        $accounts = [];
        foreach (CashAccount::orderByDesc('is_active')->orderBy('id')->get() as $account) {
            // الخزنة الموقوفة اللي رصيدها صفر مالهاش لازمة
            if (! $account->is_active && BigDecimal::of($balances[$account->id])->isZero()) {
                continue;
            }
            $accounts[] = ['name' => $account->name, 'balance' => $balances[$account->id]];
        }

        return ['total' => Money::sum($balances), 'accounts' => $accounts];
    }
}
