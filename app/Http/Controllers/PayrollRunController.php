<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use App\Support\Payroll;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// مسير المرتبات: معاينة الشهر ← صرف من الخزنة ← قسايم المرتبات. وإلغاء المسير لو اتعمل غلط
// السكة: routes/modules/payroll.php ← الكنترولر ده ← الشاشات: payroll-runs.create، payroll-runs.index، payroll-runs.show
// الحسابات والشغل الأساسي في: App\Support\Payroll
class PayrollRunController extends Controller
{
    public function index(): View
    {
        return view('payroll-runs.index', [
            'runs' => PayrollRun::with('cashAccount')->withCount('lines')->orderByDesc('month')->get(),
        ]);
    }

    // معاينة مسير شهر قبل الصرف (?month=2026-12). من غير شهر = الشهر الحالي
    public function create(Request $request): View
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $data['month'] ?? today()->format('Y-m');

        return view('payroll-runs.create', [
            'month' => $month,
            'existingRun' => PayrollRun::where('month', $month)->first(),
            'preview' => Payroll::preview($month),
            'accounts' => CashAccount::active()->orderBy('name')->get(),
            'defaultAccountId' => CashAccount::active()->where('type', CashAccountType::Cash)->orderBy('id')->value('id'),
        ]);
    }

    // الصرف: بيحفظ المسير وسطوره، ويقفل حركات الشهر
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            // unique = مسير واحد بس لكل شهر
            'month' => ['required', 'date_format:Y-m', Rule::unique('payroll_runs', 'month')],
            // يوم الصرف لازم يكون من أول الشهر ده أو بعده (مش قبله)
            'pay_date' => ['required', 'date', 'after_or_equal:'.$request->input('month').'-01'],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'month.unique' => 'الشهر ده اتعمله مسير قبل كده.',
            'pay_date.after_or_equal' => 'يوم الصرف لازم يكون في الشهر ده أو بعده.',
        ]);

        try {
            // كله في transaction: الحساب والتأكيدات والحفظ وقفل الحركات مع بعض،
            // عشان أي حركة تتسجّل في نفس اللحظة يا تدخل المسير يا ترفض (الشهر اتقفل)
            $run = DB::transaction(fn () => Payroll::createRun($data));
        } catch (UniqueConstraintViolationException) {
            // ضغطتين ورا بعض على "صرف": التانية بتلاقي المسير اتعمل
            throw ValidationException::withMessages(['month' => 'الشهر ده اتعمله مسير قبل كده.']);
        }

        return redirect()->route('payroll-runs.show', $run)->with('success', "اتصرف مسير شهر {$run->month}");
    }

    // المسير = قسايم المرتبات، جاهزة للطباعة
    public function show(PayrollRun $payrollRun): View
    {
        return view('payroll-runs.show', [
            'run' => $payrollRun->load(['cashAccount', 'lines.employee']),
        ]);
    }

    // إلغاء المسير: الحركات بترجع مفتوحة، والفلوس بترجع للخزنة لوحدها (لأن الرصيد بيتحسب من الحركات)
    public function destroy(PayrollRun $payrollRun): RedirectResponse
    {
        DB::transaction(function () use ($payrollRun) {
            PayrollEntry::where('payroll_run_id', $payrollRun->id)->update(['payroll_run_id' => null]);
            $payrollRun->lines()->delete();
            $payrollRun->delete();
        });

        return redirect()->route('payroll-runs.index')->with('success', "اتلغى مسير شهر {$payrollRun->month}، وحركاته رجعت مفتوحة");
    }
}
