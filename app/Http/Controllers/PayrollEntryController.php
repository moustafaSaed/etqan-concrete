<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Enums\PayrollEntryType;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use App\Support\Payroll;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// شاشات حركات المرتب (إضافي، غياب، حافز، خصم، سلفة). مفيش مسح
// الحركة اللي اتصرفت في مسير متتعدّلش، والشهر اللي اتعمله مسير ميتضافش فيه حركات
// السكة: routes/modules/payroll.php ← الكنترولر ده ← الشاشات: payroll-entries.form، payroll-entries.index
// الحسابات والشغل الأساسي في: App\Support\Payroll
class PayrollEntryController extends Controller
{
    // القايمة بفلتر (شهر، موظف، نوع)
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'employee_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::enum(PayrollEntryType::class)],
        ]);
        // من غير شهر = الشهر الحالي
        $filters['month'] ??= today()->format('Y-m');
        [$from, $to] = Payroll::monthRange($filters['month']);

        $query = PayrollEntry::query()
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type));

        return view('payroll-entries.index', [
            'entries' => (clone $query)->with(['employee', 'cashAccount'])->orderByDesc('entry_date')->orderByDesc('id')->get(),
            'filters' => $filters,
            'employees' => Employee::orderBy('name')->get(),
            'monthClosed' => PayrollRun::where('month', $filters['month'])->exists(),
        ]);
    }

    public function create(Request $request): View
    {
        $type = PayrollEntryType::tryFrom((string) $request->query('type')) ?? PayrollEntryType::Overtime;

        return $this->form(new PayrollEntry([
            'entry_date' => today(),
            'employee_id' => $request->integer('employee_id') ?: null,
            'type' => $type,
            // السلفة غالبًا من الخزنة الرئيسية
            'cash_account_id' => CashAccount::active()->where('type', CashAccountType::Cash)->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $entry = PayrollEntry::create($this->validated($request));

        return redirect()->route('employees.show', $entry->employee_id)->with('success', "اتسجّل {$entry->type->label()}");
    }

    public function edit(PayrollEntry $payrollEntry): View|RedirectResponse
    {
        if ($payrollEntry->isLocked()) {
            return $this->lockedRedirect($payrollEntry);
        }

        return $this->form($payrollEntry);
    }

    public function update(Request $request, PayrollEntry $payrollEntry): RedirectResponse
    {
        if ($payrollEntry->isLocked()) {
            return $this->lockedRedirect($payrollEntry);
        }

        $payrollEntry->update($this->validated($request, $payrollEntry));

        return redirect()->route('employees.show', $payrollEntry->employee_id)->with('success', 'اتعدّلت الحركة');
    }

    private function lockedRedirect(PayrollEntry $entry): RedirectResponse
    {
        return redirect()->route('employees.show', $entry->employee_id)
            ->with('error', 'الحركة دي اتصرفت في مسير شهر '.$entry->payrollRun->month.'، فمتتعدّلش. لو لازم، ألغي المسير الأول.');
    }

    private function form(PayrollEntry $entry): View
    {
        return view('payroll-entries.form', [
            'entry' => $entry,
            'employees' => Employee::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $entry->employee_id))->orderBy('name')->get(),
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $entry->cash_account_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?PayrollEntry $entry = null): array
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $entry?->employee_id))],
            'type' => ['required', Rule::enum(PayrollEntryType::class)],
            // العدد مطلوب للإضافي (ساعات) والغياب (أيام) بس
            'quantity' => ['nullable', 'required_if:type,overtime,absence', 'numeric', 'decimal:0,2', 'min:0.01', 'max:744'],
            // المبلغ مطلوب للحافز والخصم والسلفة بس (الإضافي والغياب البرنامج بيحسبهم)
            'amount' => ['nullable', 'required_if:type,bonus,deduction,advance', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999'],
            // الخزنة مطلوبة للسلفة بس (لأنها فلوس بتخرج دلوقتي)
            'cash_account_id' => ['nullable', 'required_if:type,advance', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $entry?->cash_account_id))],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['type' => 'نوع الحركة', 'quantity' => 'العدد', 'entry_date' => 'التاريخ', 'employee_id' => 'الموظف']);

        // الشهر اللي اتعمله مسير مقفول: مينفعش نضيف فيه حركة أو ننقل حركة ليه
        $month = Carbon::parse($data['entry_date'])->format('Y-m');
        if (PayrollRun::where('month', $month)->exists()) {
            throw ValidationException::withMessages(['entry_date' => "شهر {$month} اتعمله مسير واتقفل. اختار تاريخ في شهر لسه مفتوح."]);
        }

        $type = PayrollEntryType::from($data['type']);
        if ($type === PayrollEntryType::Absence && BigDecimal::of($data['quantity'])->isGreaterThan(31)) {
            throw ValidationException::withMessages(['quantity' => 'أيام الغياب مينفعش تبقى أكتر من 31 يوم.']);
        }

        if ($type->usesQuantity()) {
            // الإضافي والغياب: المبلغ بيتحسب من بيانات الموظف ويتحفظ (snapshot)
            // في التعديل: بنحسبه من جديد بس لو النوع أو الموظف أو العدد اتغيّروا،
            // عشان تعديل البيان مثلًا ميغيّرش المبلغ لو المرتب اتغيّر من ساعتها
            $unchanged = $entry
                && $entry->type === $type
                && $entry->employee_id === (int) $data['employee_id']
                && BigDecimal::of($entry->quantity ?? '0')->isEqualTo($data['quantity']);
            $data['amount'] = $unchanged
                ? $entry->amount
                : Payroll::amountFor($type, Employee::findOrFail($data['employee_id']), $data['quantity']);
        } else {
            $data['quantity'] = null;
        }

        // الخزنة للسلفة بس
        if ($type !== PayrollEntryType::Advance) {
            $data['cash_account_id'] = null;
        }

        return $data;
    }
}
