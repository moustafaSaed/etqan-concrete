<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Support\SupplierStatement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الموردين وكشف حساب كل مورد. مفيش مسح: المورد عليه مشتريات ودفعات، فبنوقفه بدل المسح
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: suppliers.form، suppliers.index، suppliers.show
// الحسابات والشغل الأساسي في: App\Support\SupplierStatement
class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        // q = كلمة البحث (اسم أو تليفون)
        $search = trim((string) $request->query('q'));

        $suppliers = Supplier::query()
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            // اللي علينا لكل مورد: [رقم المورد => الرصيد]
            'balances' => SupplierStatement::allBalances(),
        ]);
    }

    // صفحة المورد = كشف حسابه: كل المشتريات والدفعات ومعاها الرصيد، بفلتر فترة
    public function show(Request $request, Supplier $supplier): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'filters' => $filters,
            'statement' => SupplierStatement::for($supplier, $filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['opening_balance' => '0', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')->with('success', 'اتضاف المورد');
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request, $supplier));

        return redirect()->route('suppliers.index')->with('success', 'اتعدّلت بيانات المورد');
    }

    private function validated(Request $request, ?Supplier $supplier = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers')->ignore($supplier)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            // اللي كان علينا للمورد أول ما بدأنا: صفر أو أكتر
            'opening_balance' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
