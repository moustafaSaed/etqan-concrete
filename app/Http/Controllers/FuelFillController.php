<?php

namespace App\Http\Controllers;

use App\Enums\CashAccountType;
use App\Enums\FuelPaymentMethod;
use App\Models\CashAccount;
use App\Models\FuelFill;
use App\Models\Supplier;
use App\Models\Truck;
use App\Support\Modules;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات تموين السولار. مفيش مسح: لو تموين اتسجّل غلط بيتعدّل
// السكة: routes/modules/fleet.php ← الكنترولر ده ← الشاشات: fuel-fills.form، fuel-fills.index
class FuelFillController extends Controller
{
    // القايمة بفلتر (فترة، عربية) وإجمالي اللترات والفلوس
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'truck_id' => ['nullable', 'integer'],
        ]);

        $query = FuelFill::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('fill_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('fill_date', '<=', $to))
            ->when($filters['truck_id'] ?? null, fn ($q, $id) => $q->where('truck_id', $id));

        return view('fuel-fills.index', [
            'fills' => (clone $query)->with(['truck', 'cashAccount', 'supplier'])
                ->orderByDesc('fill_date')->orderByDesc('id')
                ->paginate(50)->withQueryString(),
            // الإجماليات بـ BigDecimal في PHP مش SUM في SQLite
            'totalLiters' => Money::sum((clone $query)->pluck('liters')),
            'totalCost' => Money::sum($query->pluck('total')),
            'filters' => $filters,
            'trucks' => Truck::orderBy('code')->orderBy('plate_number')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        // آخر سعر لتر اتسجّل: غالبًا هو نفس السعر النهارده، فبنكتبه لوحده
        // (ولو العربية اللي في الرابط موقوفة منختارهاش، لأن الحفظ هيرفضها)
        $truckId = Truck::active()->whereKey($request->integer('truck_id'))->value('id');
        $lastPrice = FuelFill::orderByDesc('fill_date')->orderByDesc('id')->value('price_per_liter');

        return $this->form(new FuelFill([
            'fill_date' => today(),
            'truck_id' => $truckId,
            'price_per_liter' => $lastPrice,
            'cash_account_id' => CashAccount::active()->where('type', CashAccountType::Cash)->orderBy('id')->value('id'),
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        FuelFill::create($this->validated($request));

        return redirect()->route('fuel-fills.index')->with('success', 'اتسجّل التموين');
    }

    public function edit(FuelFill $fuelFill): View
    {
        return $this->form($fuelFill);
    }

    public function update(Request $request, FuelFill $fuelFill): RedirectResponse
    {
        $fuelFill->update($this->validated($request, $fuelFill));

        return redirect()->route('fuel-fills.index')->with('success', 'اتعدّل التموين');
    }

    private function creditAllowed(?FuelFill $fill): bool
    {
        return Modules::enabled('materials') || $fill?->supplier_id !== null;
    }

    private function form(FuelFill $fill): View
    {
        return view('fuel-fills.form', [
            'fill' => $fill,
            'creditAllowed' => $this->creditAllowed($fill), // نعرض اختيار "آجل على مورد"؟
            // الشغالين بس، بالإضافة للي التموين ده عليه
            'trucks' => Truck::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill->truck_id))->orderBy('code')->orderBy('plate_number')->get(),
            'accounts' => CashAccount::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill->cash_account_id))->orderBy('name')->get(),
            'suppliers' => Supplier::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill->supplier_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?FuelFill $fill = null): array
    {
        $data = $request->validate([
            'fill_date' => ['required', 'date'],
            'truck_id' => ['required', 'integer', Rule::exists('trucks', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill?->truck_id))],
            'liters' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'price_per_liter' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999'],
            'odometer' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            // اتدفع إزاي: كاش من خزنة أو آجل على مورد (Enum FuelPaymentMethod)
            // الآجل محتاج موديول الموردين. لو مقفول يبقى كاش بس (إلا لو التموين ده آجل من قبل ما يتقفل)
            'paid_by' => ['required', Rule::enum(FuelPaymentMethod::class)
                ->when(! $this->creditAllowed($fill), fn ($rule) => $rule->only(FuelPaymentMethod::Cash))],
            // الخزنة مطلوبة بس للكاش، والمورد مطلوب بس للآجل
            'cash_account_id' => ['nullable', 'required_if:paid_by,cash', 'integer', Rule::exists('cash_accounts', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill?->cash_account_id))],
            'supplier_id' => ['nullable', 'required_if:paid_by,credit', 'integer', Rule::exists('suppliers', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $fill?->supplier_id))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['paid_by' => 'طريقة الدفع', 'odometer' => 'العداد']);

        // واحدة بس من الاتنين بتتحفظ: لو كاش نشيل المورد، ولو آجل نشيل الخزنة
        if (FuelPaymentMethod::from($data['paid_by']) === FuelPaymentMethod::Cash) {
            $data['supplier_id'] = null;
        } else {
            $data['cash_account_id'] = null;
        }
        unset($data['paid_by']); // دي مش خانة في الجدول، دي اختيار في الفورم بس

        // الإجمالي = اللترات × سعر اللتر، بيتحسب هنا دايمًا
        $data['total'] = Money::multiply($data['liters'], $data['price_per_liter']);

        return $data;
    }
}
