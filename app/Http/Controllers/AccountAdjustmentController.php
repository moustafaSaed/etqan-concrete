<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentType;
use App\Models\AccountAdjustment;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات التعديلات على الحساب (خصم للعميل، زيادة عليه، تسوية). مفيش مسح
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: adjustments.form، adjustments.index
class AccountAdjustmentController extends Controller
{
    public function index(): View
    {
        $adjustments = AccountAdjustment::query()
            ->with(['customer', 'project'])
            ->orderByDesc('adjustment_date')
            ->orderByDesc('id')
            ->paginate(50);

        return view('adjustments.index', compact('adjustments'));
    }

    public function create(Request $request): View
    {
        return $this->form(new AccountAdjustment([
            'customer_id' => $request->integer('customer_id') ?: null,
            'adjustment_date' => today(),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        AccountAdjustment::create($this->validated($request));

        return redirect()->route('adjustments.index')->with('success', 'اتسجّل التعديل على الحساب');
    }

    public function edit(AccountAdjustment $adjustment): View
    {
        return $this->form($adjustment);
    }

    public function update(Request $request, AccountAdjustment $adjustment): RedirectResponse
    {
        $adjustment->update($this->validated($request));

        return redirect()->route('adjustments.index')->with('success', 'اتعدّل التعديل على الحساب');
    }

    private function form(AccountAdjustment $adjustment): View
    {
        return view('adjustments.form', [
            'adjustment' => $adjustment,
            'customers' => Customer::with(['projects' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        // tryFrom = بيحوّل النص لنوع، أو null لو النص غلط
        $type = AdjustmentType::tryFrom((string) $request->input('type'));

        return $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('customer_id', $request->input('customer_id'))],
            'adjustment_date' => ['required', 'date'],
            'type' => ['required', Rule::enum(AdjustmentType::class)],
            'amount' => [
                'required', 'numeric', 'decimal:0,2', 'not_in:0', 'max:9999999999',
                // الخصم والزيادة لازم موجب (النوع هو اللي بيحدد الإشارة)
                // التسوية بس اللي ينفع تبقى بالسالب
                $type?->allowsNegative() ? 'min:-9999999999' : 'min:0.01',
            ],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'project_id.exists' => 'المشروع ده مش تبع العميل اللي اخترته.',
            'amount.not_in' => 'المبلغ مينفعش يبقى صفر.',
        ]);
    }
}
