<?php

namespace App\Http\Controllers;

use App\Enums\MaterialUnit;
use App\Models\Material;
use App\Support\MaterialStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الخامات وكارت كل خامة. مفيش مسح: الخامة عليها مشتريات واستهلاك، فبنوقفها بدل المسح
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: materials.form، materials.index، materials.show
// الحسابات والشغل الأساسي في: App\Support\MaterialStock
class MaterialController extends Controller
{
    public function index(): View
    {
        return view('materials.index', [
            'materials' => Material::orderByDesc('is_active')->orderBy('name')->get(),
            // الرصيد الحالي لكل خامة: [رقم الخامة => الرصيد]
            'stock' => MaterialStock::allStock(),
        ]);
    }

    // كارت الخامة: كل حركات المخزن بالترتيب ومعاها الرصيد، بفلتر فترة
    public function show(Request $request, Material $material): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return view('materials.show', [
            'material' => $material,
            'filters' => $filters,
            'card' => MaterialStock::for($material, $filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    public function create(): View
    {
        return view('materials.form', ['material' => new Material(['unit' => MaterialUnit::Ton, 'opening_stock' => '0', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Material::create($this->validated($request));

        return redirect()->route('materials.index')->with('success', 'اتضافت الخامة');
    }

    public function edit(Material $material): View
    {
        return view('materials.form', compact('material'));
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $material->update($this->validated($request, $material));

        return redirect()->route('materials.index')->with('success', 'اتعدّلت الخامة');
    }

    private function validated(Request $request, ?Material $material = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('materials')->ignore($material)],
            'unit' => ['required', Rule::enum(MaterialUnit::class)],
            // رصيد أول المدة: صفر أو أكتر. 3 أرقام بعد العلامة بالكتير
            'opening_stock' => ['required', 'numeric', 'decimal:0,3', 'min:0', 'max:999999999'],
            'reorder_level' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // checkbox مش متعلّم عليه = المتصفح مش بيبعته = false
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
