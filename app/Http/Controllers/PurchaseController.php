<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\Money;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// شاشات المشتريات. مفيش مسح: لو شرا اتسجّل غلط بيتعدّل
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: purchases.form، purchases.index
class PurchaseController extends Controller
{
    // القايمة بفلتر (فترة، مورد، خامة) وإجمالي اللي ظاهر
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'supplier_id' => ['nullable', 'integer'],
            'material_id' => ['nullable', 'integer'],
        ]);

        $query = Purchase::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('purchase_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('purchase_date', '<=', $to))
            ->when($filters['supplier_id'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($filters['material_id'] ?? null, fn ($q, $id) => $q->where('material_id', $id));

        // الإجمالي بـ BigDecimal في PHP مش SUM في SQLite. clone عشان منبوّظش الـ query الأصلي
        $total = Money::sum((clone $query)->pluck('total'));
        // إجمالي الكمية بيبقى له معنى بس لو الفلتر على خامة واحدة (منجمعش طن على متر)
        $quantity = ! empty($filters['material_id']) ? Money::sum((clone $query)->pluck('quantity'), 3) : null;

        $purchases = $query
            ->with(['supplier', 'material'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'filters' => $filters,
            'total' => $total,
            'quantity' => $quantity,
            'suppliers' => Supplier::orderBy('name')->get(),
            'materials' => Material::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        // ?supplier_id= في الرابط بيختار المورد لوحده (لما تيجي من صفحة المورد)
        return $this->form(new Purchase([
            'purchase_date' => today(),
            'supplier_id' => $request->integer('supplier_id') ?: null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        Purchase::create($this->validated($request));

        return redirect()->route('purchases.index')->with('success', 'اتسجّل الشرا');
    }

    public function edit(Purchase $purchase): View
    {
        return $this->form($purchase);
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $purchase->update($this->validated($request, $purchase));

        return redirect()->route('purchases.index')->with('success', 'اتعدّل الشرا');
    }

    private function form(Purchase $purchase): View
    {
        return view('purchases.form', [
            'purchase' => $purchase,
            // الشغالين بس، بالإضافة للي الشرا ده عليه (لو اتوقف بعد ما اتسجّل)
            'suppliers' => Supplier::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $purchase->supplier_id))->orderBy('name')->get(),
            'materials' => Material::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $purchase->material_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?Purchase $purchase = null): array
    {
        $data = $request->validate([
            'purchase_date' => ['required', 'date'],
            // المورد والخامة لازم يكونوا شغالين، إلا لو هما نفس اللي الشرا عليه من قبل
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $purchase?->supplier_id))],
            'material_id' => ['required', 'integer', Rule::exists('materials', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $purchase?->material_id))],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001', 'max:999999999'],
            'unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            // أسماء الخانات في رسايل الغلط، لأن الاسم العام في lang/ar/validation.php معناه مختلف هنا
            'unit_price' => 'سعر الوحدة',
            'reference' => 'رقم فاتورة المورد',
        ]);

        // الإجمالي بيتحسب هنا دايمًا (مش بيتبعت من الفورم)، عشان محدش يكتبه غلط
        $data['total'] = Money::multiply($data['quantity'], $data['unit_price']);

        // الإجمالي لازم يدخل في عمود decimal(12, 2) (أقصاه 9,999,999,999.99)
        if (BigDecimal::of($data['total'])->isGreaterThan('9999999999.99')) {
            throw ValidationException::withMessages(['quantity' => 'الإجمالي (الكمية × السعر) أكبر من المسموح. راجع الكمية والسعر.']);
        }

        return $data;
    }
}
