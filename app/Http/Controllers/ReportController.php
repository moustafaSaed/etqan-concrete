<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// تقارير الموديولات الأساسية: كشف حساب العميل أو المشروع، وتقرير المديونيات، وتقرير الخزنة اليومي
// (تقارير الخامات في MaterialReportController، والأسطول في FleetReportController، عشان كل موديول يبقى لوحده)
// كلها للعرض بس، فمتاحة للمالك ومدخل البيانات
// السكة: routes/modules/cash.php و routes/modules/sales.php ← الكنترولر ده ← الشاشات: reports.cash-daily، reports.debts، reports.statement
// الحسابات والشغل الأساسي في: App\Support\AccountStatement، App\Support\CashLedger
class ReportController extends Controller
{
    // كشف حساب عميل. لو الرابط فيه project_id يبقى كشف مشروع واحد بس
    public function statement(Request $request, Customer $customer): View
    {
        $filters = $request->validate([
            // المشروع لازم يكون تبع العميل ده
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('customer_id', $customer->id)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $project = ! empty($filters['project_id']) ? Project::find($filters['project_id']) : null;

        return view('reports.statement', [
            'customer' => $customer,
            'project' => $project,
            'projects' => $customer->projects()->orderBy('name')->get(),
            'filters' => $filters,
            'statement' => AccountStatement::for($customer, $project, $filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    // تقرير المديونيات: كل عميل ورصيده، الأكبر فوق
    public function debts(): View
    {
        $balances = AccountStatement::allBalances();

        // بنعرض العملاء اللي رصيدهم مش صفر بس
        $balances = array_filter($balances, fn ($balance) => ! BigDecimal::of($balance)->isZero());
        // ترتيب من الأكبر للأصغر. compareTo بيقارن رقمين من غير float
        uasort($balances, fn ($a, $b) => BigDecimal::of($b)->compareTo($a));

        $customers = Customer::whereIn('id', array_keys($balances))->get()->keyBy('id');

        // إجمالي اللي لينا عند العملاء (الأرصدة الموجبة بس)، وإجمالي اللي علينا (لو حد دافع زيادة)
        $totalOwed = BigDecimal::zero();
        $totalCredit = BigDecimal::zero();
        foreach ($balances as $balance) {
            if (BigDecimal::of($balance)->isPositive()) {
                $totalOwed = $totalOwed->plus($balance);
            } else {
                $totalCredit = $totalCredit->plus(BigDecimal::of($balance)->negated());
            }
        }

        return view('reports.debts', [
            'balances' => $balances,
            'customers' => $customers,
            'totalOwed' => Money::format($totalOwed),
            'totalCredit' => Money::format($totalCredit),
        ]);
    }

    // تقرير الخزنة اليومي: لكل خزنة رصيد أول اليوم، والوارد، والمنصرف، ورصيد آخر اليوم
    // من غير تاريخ = النهارده
    public function cashDaily(Request $request): View
    {
        $filters = $request->validate(['date' => ['nullable', 'date']]);
        // نحوّل التاريخ لشكل واحد "2026-12-31" مهما كان مكتوب إزاي
        $date = isset($filters['date']) ? Carbon::parse($filters['date'])->format('Y-m-d') : today()->format('Y-m-d');

        return view('reports.cash-daily', [
            'date' => $date,
            // اليوم اللي قبله واللي بعده، عشان زراير التنقّل
            'previousDate' => Carbon::parse($date)->subDay()->format('Y-m-d'),
            'nextDate' => Carbon::parse($date)->addDay()->format('Y-m-d'),
            'report' => CashLedger::daily($date),
        ]);
    }
}
