<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Truck;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات المصروفات. مفيش مسح: لو مصروف اتسجّل غلط بيتعدّل
// السكة: routes/modules/cash.php ← الكنترولر ده ← الشاشات: expenses.form، expenses.index
class ExpenseController extends Controller
{
    // القايمة بفلتر (فترة، بند، خزنة) وإجمالي اللي ظاهر، وإجمالي كل بند
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'expense_category_id' => ['nullable', 'integer'],
            'cash_account_id' => ['nullable', 'integer'],
        ]);

        // when = الشرط ده بيتضاف بس لو الفلتر متعبّي
        $query = Expense::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('expense_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('expense_date', '<=', $to))
            ->when($filters['expense_category_id'] ?? null, fn ($q, $id) => $q->where('expense_category_id', $id))
            ->when($filters['cash_account_id'] ?? null, fn ($q, $id) => $q->where('cash_account_id', $id));

        // الإجمالي بـ BigDecimal في PHP مش SUM في SQLite (عشان القروش متغلطش)
        // clone عشان منبوّظش الـ query الأصلي اللي هنعرض منه القايمة
        // ومعاه إجمالي كل بند لوحده: [رقم البند => الإجمالي]
        $total = BigDecimal::zero();
        $byCategory = [];
        foreach ((clone $query)->select('expense_category_id', 'amount')->cursor() as $row) {
            $total = $total->plus($row->amount);
            $byCategory[$row->expense_category_id] = ($byCategory[$row->expense_category_id] ?? BigDecimal::zero())->plus($row->amount);
        }
        // الأكبر فوق
        uasort($byCategory, fn ($a, $b) => $b->compareTo($a));

        $expenses = $query
            ->with(['category', 'cashAccount', 'truck'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString(); // عشان الفلتر يفضل موجود لما تقلّب الصفحات

        return view('expenses.index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'total' => Money::format($total),
            'byCategory' => array_map(fn (BigDecimal $amount) => Money::format($amount), $byCategory),
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'accounts' => CashAccount::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Expense([
            'expense_date' => today(),
            // أغلب المصروفات بتطلع من الخزنة الكاش، فبنختار أول خزنة كاش شغالة
            'cash_account_id' => CashAccount::active()->where('type', 'cash')->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        Expense::create($this->validated($request));

        return redirect()->route('expenses.index')->with('success', 'اتسجّل المصروف');
    }

    public function edit(Expense $expense): View
    {
        return $this->form($expense);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $expense->update($this->validated($request, $expense));

        return redirect()->route('expenses.index')->with('success', 'اتعدّل المصروف');
    }

    private function form(Expense $expense): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            // الشغالين بس، بالإضافة للي المصروف ده عليه (لو اتوقف بعد ما اتسجّل)
            'categories' => ExpenseCategory::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense->expense_category_id))->orderBy('name')->get(),
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense->cash_account_id))->orderBy('name')->get(),
            'trucks' => Truck::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense->truck_id))->orderBy('code')->orderBy('plate_number')->get(),
        ]);
    }

    private function validated(Request $request, ?Expense $expense = null): array
    {
        return $request->validate([
            'expense_date' => ['required', 'date'],
            // البند والخزنة لازم يكونوا شغالين، إلا لو هما نفس اللي المصروف عليه من قبل
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense?->expense_category_id))],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense?->cash_account_id))],
            // العربية (اختياري): لو المصروف صيانة لعربية، بيتحسب في تكلفتها في تقرير الأسطول
            'truck_id' => ['nullable', 'integer', Rule::exists('trucks', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense?->truck_id))],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'paid_to' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
