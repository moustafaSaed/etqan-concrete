<?php

namespace App\Http\Controllers;

use App\Enums\CashDirection;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الوارد والمنصرف اليدوي. مفيش مسح: الغلط بيتعدّل
// السكة: routes/modules/cash.php ← الكنترولر ده ← الشاشات: cash-transactions.form، cash-transactions.index
class CashTransactionController extends Controller
{
    public function index(): View
    {
        $transactions = CashTransaction::query()
            ->with('cashAccount')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(50);

        return view('cash-transactions.index', compact('transactions'));
    }

    public function create(Request $request): View
    {
        // ?direction=out في الرابط = الفورم يفتح على "منصرف" على طول
        $direction = CashDirection::tryFrom((string) $request->query('direction')) ?? CashDirection::In;

        return $this->form(new CashTransaction([
            'transaction_date' => today(),
            'direction' => $direction,
            'cash_account_id' => CashAccount::active()->where('type', 'cash')->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        CashTransaction::create($this->validated($request));

        return redirect()->route('cash-transactions.index')->with('success', 'اتسجّلت الحركة');
    }

    public function edit(CashTransaction $cashTransaction): View
    {
        return $this->form($cashTransaction);
    }

    public function update(Request $request, CashTransaction $cashTransaction): RedirectResponse
    {
        $cashTransaction->update($this->validated($request, $cashTransaction));

        return redirect()->route('cash-transactions.index')->with('success', 'اتعدّلت الحركة');
    }

    private function form(CashTransaction $transaction): View
    {
        return view('cash-transactions.form', [
            'transaction' => $transaction,
            // الخزن الشغالة، بالإضافة للي الحركة دي عليها (لو اتوقفت بعدين)
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $transaction->cash_account_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?CashTransaction $transaction = null): array
    {
        return $request->validate([
            'transaction_date' => ['required', 'date'],
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $transaction?->cash_account_id))],
            'direction' => ['required', Rule::enum(CashDirection::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
