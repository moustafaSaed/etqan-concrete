<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Trip;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\View\View;

// اللوحة الرئيسية: أرقام النهارده، والخزنة، وإجمالي المديونيات، وأكبر 5 عملاء عليهم فلوس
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

        return view('dashboard', [
            'cashToday' => $cashToday,
            'user' => $request->user(), // المستخدم اللي داخل دلوقتي
            'todayTripsCount' => $todayTrips->count(),
            'todayQuantity' => AccountStatement::money($todayQuantity),
            'todaySales' => AccountStatement::money($todaySales),
            'todayPayments' => AccountStatement::money($todayPayments),
            'totalDebts' => AccountStatement::money($totalDebts),
            'debtorsCount' => count($debts),
            'topDebts' => $topDebts,
            'customers' => Customer::whereIn('id', array_keys($topDebts))->get()->keyBy('id'),
        ]);
    }
}
