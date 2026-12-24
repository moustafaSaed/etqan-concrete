<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockAdjustment;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات تسوية الجرد. مفيش مسح: لو تسوية اتسجّلت غلط بتتعدّل
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: stock-adjustments.form، stock-adjustments.index
class StockAdjustmentController extends Controller
{
    public function index(): View
    {
        return view('stock-adjustments.index', [
            'adjustments' => StockAdjustment::with('material')
                ->orderByDesc('adjustment_date')->orderByDesc('id')->paginate(50),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new StockAdjustment([
            'adjustment_date' => today(),
            'material_id' => $request->integer('material_id') ?: null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $adjustment = StockAdjustment::create($this->validated($request));

        // بعد التسوية بنروح لكارت الخامة عشان تشوف رصيدها الجديد
        return redirect()->route('materials.show', $adjustment->material_id)->with('success', 'اتسجّلت تسوية الجرد');
    }

    public function edit(StockAdjustment $stockAdjustment): View
    {
        return $this->form($stockAdjustment);
    }

    public function update(Request $request, StockAdjustment $stockAdjustment): RedirectResponse
    {
        $stockAdjustment->update($this->validated($request, $stockAdjustment));

        return redirect()->route('materials.show', $stockAdjustment->material_id)->with('success', 'اتعدّلت تسوية الجرد');
    }

    private function form(StockAdjustment $adjustment): View
    {
        return view('stock-adjustments.form', [
            'adjustment' => $adjustment,
            'materials' => Material::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $adjustment->material_id))->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?StockAdjustment $adjustment = null): array
    {
        return $request->validate([
            'adjustment_date' => ['required', 'date'],
            'material_id' => ['required', 'integer', Rule::exists('materials', 'id')
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $adjustment?->material_id))],
            // بالإشارة: موجب أو سالب، بس مش صفر (التسوية بصفر مالهاش معنى)
            // الشرط الأخير دالة صغيرة: بنحوّل الرقم لـ BigDecimal عشان "0.000" و "-0" يتعرفوا إنهم صفر
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:-999999999', 'max:999999999',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (is_numeric($value) && BigDecimal::of($value)->isZero()) {
                        $fail('الكمية مينفعش تبقى صفر.');
                    }
                }],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
