<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Project;
use App\Support\AccountStatement;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// التقارير: كشف حساب العميل أو المشروع، وتقرير المديونيات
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
}
