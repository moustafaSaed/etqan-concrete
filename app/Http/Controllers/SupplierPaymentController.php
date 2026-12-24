<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Enums\PaymentMethod;
use App\Models\CashAccount;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات دفعات الموردين. مفيش مسح: لو دفعة اتسجّلت غلط بتتعدّل
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: supplier-payments.form، supplier-payments.index
class SupplierPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        $query = SupplierPayment::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('payment_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('payment_date', '<=', $to))
            ->when($filters['supplier_id'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id));

        return view('supplier-payments.index', [
            'payments' => (clone $query)->with(['supplier', 'cashAccount'])
                ->orderByDesc('payment_date')->orderByDesc('id')
                ->paginate(50)->withQueryString(),
            'total' => Money::sum($query->pluck('amount')),
            'filters' => $filters,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new SupplierPayment([
            // ?supplier_id= في الرابط بيختار المورد لوحده (لما تيجي من كشف المورد)
            'supplier_id' => $request->integer('supplier_id') ?: null,
            'payment_date' => today(),
            'method' => PaymentMethod::Cash,
            // أغلب الدفع كاش من الخزنة الرئيسية (أول خزنة كاش شغالة)
            'cash_account_id' => CashAccount::active()->where('type', CashAccountType::Cash)->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $payment = SupplierPayment::create($this->validated($request));

        // بعد الدفع بنرجع لكشف المورد عشان تشوف رصيده الجديد
        return redirect()->route('suppliers.show', $payment->supplier_id)->with('success', 'اتسجّلت دفعة المورد');
    }

    public function edit(SupplierPayment $supplierPayment): View
    {
        return $this->form($supplierPayment);
    }

    public function update(Request $request, SupplierPayment $supplierPayment): RedirectResponse
    {
        $supplierPayment->update($this->validated($request, $supplierPayment));

        return redirect()->route('suppliers.show', $supplierPayment->supplier_id)->with('success', 'اتعدّلت دفعة المورد');
    }

    private function form(SupplierPayment $payment): View
    {
        return view('supplier-payments.form', [
            'payment' => $payment,
            // الشغالين بس، بالإضافة للي الدفعة دي عليه (لو اتوقف بعدين)
            'suppliers' => Supplier::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment->supplier_id))->orderBy('name')->get(),
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment->cash_account_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?SupplierPayment $payment = null): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment?->supplier_id))],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // دفعة المورد لازم تخرج من خزنة أو حساب بنك، عشان رصيد الخزنة يفضل مظبوط
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment?->cash_account_id))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
