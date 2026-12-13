<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use App\Support\Payroll;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// مسير المرتبات: معاينة الشهر ← صرف من الخزنة ← قسايم المرتبات. وإلغاء المسير لو اتعمل غلط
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
            'pay_date' => ['required', 'date'],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['month.unique' => 'الشهر ده اتعمله مسير قبل كده.']);

        // بنحسب المعاينة من جديد وقت الحفظ (مش من الصفحة)، عشان لو حد زوّد حركة في النص تدخل
        $preview = Payroll::preview($data['month']);

        if ($preview['lines'] === []) {
            throw ValidationException::withMessages(['month' => 'مفيش موظفين في المسير ده.']);
        }

        // صافي بالسالب = السلف أكتر من المرتب. لازم تتظبط الأول
        $negative = array_filter($preview['lines'], fn ($line) => BigDecimal::of($line['net'])->isNegative());
        if ($negative !== []) {
            $names = implode('، ', array_map(fn ($line) => $line['employee']->name, $negative));
            throw ValidationException::withMessages(['month' => "صافي المرتب بالسالب لـ: {$names}. أجّل جزء من السلفة للشهر الجاي (عدّل تاريخها) وبعدين اعمل المسير."]);
        }

        // كله في transaction: يا المسير وسطوره وقفل الحركات يتعملوا مع بعض، يا ولا حاجة
        $run = DB::transaction(function () use ($data, $preview) {
            $run = PayrollRun::create($data + ['total_net' => $preview['total_net']]);

            foreach ($preview['lines'] as $line) {
                $run->lines()->create([
                    'employee_id' => $line['employee']->id,
                    'base_salary' => $line['base_salary'],
                    'overtime' => $line['overtime'],
                    'bonuses' => $line['bonuses'],
                    'absence' => $line['absence'],
                    'deductions' => $line['deductions'],
                    'advances' => $line['advances'],
                    'net' => $line['net'],
                ]);

                // الحركات اللي دخلت المسير بتتقفل (payroll_run_id مش في Fillable، فبنستخدم update على الـ query)
                PayrollEntry::whereIn('id', $line['entries']->pluck('id'))->update(['payroll_run_id' => $run->id]);
            }

            return $run;
        });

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
