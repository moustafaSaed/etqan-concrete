<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Trip;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use App\Support\MaterialStock;
use App\Support\Modules;
use App\Support\Money;
use App\Support\SupplierStatement;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\View\View;

// اللوحة الرئيسية: أرقام النهارده، والخزنة، وإجمالي المديونيات، وأكبر 5 عملاء عليهم فلوس
// السكة: routes/web.php ← الكنترولر ده ← الشاشات: dashboard
// الحسابات والشغل الأساسي في: App\Support\AccountStatement، App\Support\CashLedger، App\Support\MaterialStock، App\Support\SupplierStatement
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // نقلات النهارده. whereDate عشان نقارن اليوم بس من غير الساعة
        $todayTrips = Trip::whereDate('trip_date', today())->get();

        // الجمع بـ BigDecimal عشان الفلوس والأمتار متتقرّبش غلط
        $todayQuantity = BigDecimal::zero();
        $todaySales = BigDecimal::zero();
        foreach ($todayTrips as $trip) {
            $todayQuantity = $todayQuantity->plus($trip->quantity);
            $todaySales = $todaySales->plus($trip->amountDue());
        }

        $todayPayments = BigDecimal::zero();
        foreach (Payment::whereDate('payment_date', today())->pluck('amount') as $amount) {
            $todayPayments = $todayPayments->plus($amount);
        }

        // المديونيات: بناخد الأرصدة الموجبة بس (العملاء اللي عليهم فلوس)
        $debts = array_filter(AccountStatement::allBalances(), fn ($balance) => BigDecimal::of($balance)->isPositive());
        $totalDebts = BigDecimal::zero();
        foreach ($debts as $balance) {
            $totalDebts = $totalDebts->plus($balance);
        }

        // أكبر 5 مديونيات: نرتّب من الأكبر وناخد أول 5
        uasort($debts, fn ($a, $b) => BigDecimal::of($b)->compareTo($a));
        $topDebts = array_slice($debts, 0, 5, preserve_keys: true);

        // الخزنة: تقرير النهارده (رصيد كل خزنة دلوقتي، ووارد ومنصرف النهارده)
        $cashToday = CashLedger::daily(today()->format('Y-m-d'));

        // الموردين: إجمالي اللي علينا (الأرصدة الموجبة بس)
        $supplierDebts = BigDecimal::zero();
        $hasMaterials = Modules::enabled('materials'); // الموديول مقفول؟ منحسبش أرقامه
        foreach ($hasMaterials ? SupplierStatement::allBalances() : [] as $balance) {
            if (BigDecimal::of($balance)->isPositive()) {
                $supplierDebts = $supplierDebts->plus($balance);
            }
        }

        return view('dashboard', [
            'supplierDebts' => Money::format($supplierDebts),
            // الخامات اللي نزلت عن حد الطلب: لازم نطلب
            'lowStock' => $hasMaterials ? MaterialStock::lowStock() : [],
            'cashToday' => $cashToday,
            'user' => $request->user(), // المستخدم اللي داخل دلوقتي
            'todayTripsCount' => $todayTrips->count(),
            'todayQuantity' => Money::format($todayQuantity),
            'todaySales' => Money::format($todaySales),
            'todayPayments' => Money::format($todayPayments),
            'totalDebts' => Money::format($totalDebts),
            'debtorsCount' => count($debts),
            'topDebts' => $topDebts,
            'customers' => Customer::whereIn('id', array_keys($topDebts))->get()->keyBy('id'),
        ]);
    }
}
