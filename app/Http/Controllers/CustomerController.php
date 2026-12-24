<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// شاشات العملاء: القايمة (مع بحث)، وصفحة العميل، والإضافة، والتعديل
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: customers.form، customers.index، customers.show
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        // q = الكلمة اللي اتكتبت في خانة البحث (لو فيه)
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            // when = الفلتر ده بيشتغل بس لو فيه كلمة بحث
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"))
            ->withCount('projects') // بيحسب عدد مشاريع كل عميل في نفس الاستعلام
            ->orderBy('name')
            ->paginate(25) // 25 عميل في الصفحة، والباقي في صفحات بعدها
            ->withQueryString(); // عشان كلمة البحث تفضل موجودة لما نقلب الصفحات

        return view('customers.index', compact('customers', 'search'));
    }

    // صفحة العميل: بياناته ومشاريعه. بعدين هنضيف هنا كشف الحساب
    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'projects' => $customer->projects()->orderBy('name')->get(),
            // أسعاره الخاصة: سعر العميل الأول (project_id فاضي)، وبعدين أسعار المشاريع
            'priceLists' => $customer->priceLists()->with(['project', 'mixType'])->orderBy('project_id')->orderBy('mix_type_id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->validated($request));

        // بعد الإضافة بنروح لصفحة العميل، عشان غالبًا هتضيف له مشروع على طول
        return redirect()->route('customers.show', $customer)->with('success', 'اتضاف العميل');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request));

        return redirect()->route('customers.show', $customer)->with('success', 'اتعدّلت بيانات العميل');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // nullable = الخانة اختيارية، ولو فاضية بتتحفظ null
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
