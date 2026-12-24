<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات المدفوعات. مفيش مسح: لو دفعة اتسجّلت غلط، بتتعدّل
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: payments.form، payments.index
class PaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::query()
            ->with(['customer', 'project', 'cashAccount'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(50);

        return view('payments.index', compact('payments'));
    }

    public function create(Request $request): View
    {
        return $this->form(new Payment([
            'customer_id' => $request->integer('customer_id') ?: null,
            'payment_date' => today(),
            'method' => PaymentMethod::Cash, // أغلب الدفعات كاش
            // والكاش بيدخل الخزنة الرئيسية (أول خزنة كاش شغالة)
            'cash_account_id' => CashAccount::active()->where('type', 'cash')->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        Payment::create($this->validated($request));

        return redirect()->route('payments.index')->with('success', 'اتسجّلت الدفعة');
    }

    public function edit(Payment $payment): View
    {
        return $this->form($payment);
    }

    public function update(Request $request, Payment $payment): RedirectResponse
    {
        $payment->update($this->validated($request, $payment));

        return redirect()->route('payments.index')->with('success', 'اتعدّلت الدفعة');
    }

    private function form(Payment $payment): View
    {
        return view('payments.form', [
            'payment' => $payment,
            'customers' => Customer::with(['projects' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            // الخزن الشغالة، بالإضافة للي الدفعة دي عليها (لو اتوقفت بعدين)
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment->cash_account_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?Payment $payment = null): array
    {
        return $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            // المشروع اختياري، بس لازم يكون تبع نفس العميل
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('customer_id', $request->input('customer_id'))],
            'payment_date' => ['required', 'date'],
            // الدفعة لازم تبقى أكبر من صفر
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            // Rule::enum = لازم القيمة تكون واحدة من قيم PaymentMethod
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // الخزنة اللي الفلوس دخلتها: إجبارية للكاش (الكاش لازم يكون في خزنة)
            // واختيارية للتحويل والشيك (الشيك اللي لسه متصرفش مش في أي خزنة)
            'cash_account_id' => ['nullable', 'required_if:method,cash', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $payment?->cash_account_id))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'project_id.exists' => 'المشروع ده مش تبع العميل اللي اخترته.',
        ]);
    }
}
