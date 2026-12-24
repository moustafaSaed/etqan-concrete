<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات التحويل بين الخزن. مفيش مسح: الغلط بيتعدّل
// السكة: routes/modules/cash.php ← الكنترولر ده ← الشاشات: cash-transfers.form، cash-transfers.index
class CashTransferController extends Controller
{
    public function index(): View
    {
        $transfers = CashTransfer::query()
            ->with(['fromAccount', 'toAccount'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(50);

        return view('cash-transfers.index', compact('transfers'));
    }

    public function create(): View
    {
        return $this->form(new CashTransfer(['transfer_date' => today()]));
    }

    public function store(Request $request): RedirectResponse
    {
        CashTransfer::create($this->validated($request));

        return redirect()->route('cash-transfers.index')->with('success', 'اتسجّل التحويل');
    }

    public function edit(CashTransfer $cashTransfer): View
    {
        return $this->form($cashTransfer);
    }

    public function update(Request $request, CashTransfer $cashTransfer): RedirectResponse
    {
        $cashTransfer->update($this->validated($request, $cashTransfer));

        return redirect()->route('cash-transfers.index')->with('success', 'اتعدّل التحويل');
    }

    private function form(CashTransfer $transfer): View
    {
        $currentIds = array_filter([$transfer->from_account_id, $transfer->to_account_id]);

        return view('cash-transfers.form', [
            'transfer' => $transfer,
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $currentIds))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?CashTransfer $transfer = null): array
    {
        // الخزن المسموح بيها: الشغالة، أو اللي التحويل ده كان عليها من قبل
        $currentIds = array_filter([$transfer?->from_account_id, $transfer?->to_account_id]);
        $accountRule = fn () => Rule::exists('cash_accounts', 'id')
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $currentIds));

        return $request->validate([
            'transfer_date' => ['required', 'date'],
            'from_account_id' => ['required', 'integer', $accountRule()],
            // different = متحوّلش من خزنة لنفسها
            'to_account_id' => ['required', 'integer', 'different:from_account_id', $accountRule()],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'to_account_id.different' => 'مينفعش تحوّل من خزنة لنفس الخزنة.',
        ]);
    }
}
