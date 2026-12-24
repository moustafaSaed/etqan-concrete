<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use App\Support\CashLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الخزن والحسابات وكشف حساب كل خزنة. مفيش مسح: الخزنة عليها حركات فلوس، فبنوقفها بدل المسح
// السكة: routes/modules/cash.php ← الكنترولر ده ← الشاشات: cash-accounts.form، cash-accounts.index، cash-accounts.show
// الحسابات والشغل الأساسي في: App\Support\CashLedger
class CashAccountController extends Controller
{
    public function index(): View
    {
        // الشغالة الأول، وبعدين بالاسم
        $accounts = CashAccount::orderByDesc('is_active')->orderBy('name')->get();

        return view('cash-accounts.index', [
            'accounts' => $accounts,
            // الرصيد الحالي لكل خزنة: [رقم الخزنة => الرصيد]
            'balances' => CashLedger::allBalances(),
        ]);
    }

    // كشف حساب خزنة: كل الحركات بالترتيب ومعاها الرصيد، بفلتر فترة
    public function show(Request $request, CashAccount $cashAccount): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return view('cash-accounts.show', [
            'account' => $cashAccount,
            'filters' => $filters,
            'ledger' => CashLedger::for($cashAccount, $filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    public function create(): View
    {
        return view('cash-accounts.form', ['account' => new CashAccount([
            'type' => CashAccountType::Cash,
            'is_active' => true,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        CashAccount::create($this->validated($request));

        return redirect()->route('cash-accounts.index')->with('success', 'اتضافت الخزنة');
    }

    public function edit(CashAccount $cashAccount): View
    {
        return view('cash-accounts.form', ['account' => $cashAccount]);
    }

    public function update(Request $request, CashAccount $cashAccount): RedirectResponse
    {
        $cashAccount->update($this->validated($request, $cashAccount));

        return redirect()->route('cash-accounts.index')->with('success', 'اتعدّلت الخزنة');
    }

    private function validated(Request $request, ?CashAccount $account = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('cash_accounts')->ignore($account)],
            'type' => ['required', Rule::enum(CashAccountType::class)],
            // الرصيد الافتتاحي: صفر أو أكتر (الخزنة مبتبدأش بالسالب)
            'opening_balance' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // checkbox مش متعلّم عليه = المتصفح مش بيبعته = false
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
