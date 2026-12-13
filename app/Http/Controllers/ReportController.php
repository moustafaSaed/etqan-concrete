<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Project;
use App\Models\Supplier;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use App\Support\FleetReport;
use App\Support\MaterialStock;
use App\Support\SupplierStatement;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// التقارير: كشف حساب العميل أو المشروع، وتقرير المديونيات، وتقرير الخزنة اليومي
// كلها للعرض بس، فمتاحة للمالك ومدخل البيانات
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
            'totalOwed' => AccountStatement::money($totalOwed),
            'totalCredit' => AccountStatement::money($totalCredit),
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

    // تقرير مديونيات الموردين: اللي علينا لكل مورد، الأكبر فوق
    public function supplierDebts(): View
    {
        // الموردين اللي رصيدهم مش صفر بس
        $balances = array_filter(SupplierStatement::allBalances(), fn ($balance) => ! BigDecimal::of($balance)->isZero());
        uasort($balances, fn ($a, $b) => BigDecimal::of($b)->compareTo($a));

        // إجمالي اللي علينا (الأرصدة الموجبة)، وإجمالي اللي لينا (لو دفعنا لمورد زيادة)
        $totalOwed = BigDecimal::zero();
        $totalAdvance = BigDecimal::zero();
        foreach ($balances as $balance) {
            if (BigDecimal::of($balance)->isPositive()) {
                $totalOwed = $totalOwed->plus($balance);
            } else {
                $totalAdvance = $totalAdvance->plus(BigDecimal::of($balance)->negated());
            }
        }

        return view('reports.supplier-debts', [
            'balances' => $balances,
            'suppliers' => Supplier::whereIn('id', array_keys($balances))->get()->keyBy('id'),
            'totalOwed' => AccountStatement::money($totalOwed),
            'totalAdvance' => AccountStatement::money($totalAdvance),
        ]);
    }

    // تقرير المخزن: لكل خامة رصيد أول الفترة، والمشتريات، والاستهلاك، والتسويات، والرصيد آخر الفترة
    public function stock(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $rows = [];
        foreach (Material::orderByDesc('is_active')->orderBy('name')->get() as $material) {
            $rows[] = ['material' => $material] + MaterialStock::for($material, $filters['from'] ?? null, $filters['to'] ?? null);
        }

        return view('reports.stock', ['rows' => $rows, 'filters' => $filters]);
    }

    // تقرير الأسطول: لكل عربية في فترة شغلها ومصروفها وكفاءتها
    // من غير فترة = الشهر الحالي (عشان التقرير يبقى له معنى من أول ما يتفتح)
    public function fleet(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        if (! $request->hasAny(['from', 'to'])) {
            $filters = ['from' => today()->startOfMonth()->format('Y-m-d'), 'to' => today()->format('Y-m-d')];
        }

        return view('reports.fleet', [
            'filters' => $filters,
            'report' => FleetReport::all($filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }
}
