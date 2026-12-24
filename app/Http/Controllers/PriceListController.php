<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MixType;
use App\Models\PriceList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات الأسعار الخاصة: القايمة، والإضافة، والتعديل، والمسح
// المسح هنا مسموح (عكس باقي البيانات)، لأن كل نقلة حافظة سعرها جواها،
// فمسح سعر خاص مش بيبوّظ أي حسابات قديمة. بيرجّع العميل للسعر العام بس
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: price-lists.form، price-lists.index
class PriceListController extends Controller
{
    public function index(): View
    {
        $priceLists = PriceList::query()
            ->with(['customer', 'project', 'mixType']) // نجيب الأسماء مرة واحدة
            // ترتيب: العميل، وبعدين سعر العميل قبل أسعار مشاريعه، وبعدين الخلطة
            ->join('customers', 'customers.id', '=', 'price_lists.customer_id')
            ->orderBy('customers.name')
            ->orderBy('price_lists.project_id')
            ->orderBy('price_lists.mix_type_id')
            ->select('price_lists.*') // من غير دي أعمدة العميل هتلخبط أعمدة السعر
            ->paginate(50);

        return view('price-lists.index', compact('priceLists'));
    }

    public function create(Request $request): View
    {
        // لو جاي من صفحة عميل، بنختاره جاهز
        return $this->form(new PriceList(['customer_id' => $request->integer('customer_id') ?: null]));
    }

    public function store(Request $request): RedirectResponse
    {
        PriceList::create($this->validated($request));

        return redirect()->route('price-lists.index')->with('success', 'اتضاف السعر الخاص');
    }

    public function edit(PriceList $priceList): View
    {
        return $this->form($priceList);
    }

    public function update(Request $request, PriceList $priceList): RedirectResponse
    {
        // تعديل السعر هنا بيأثر على النقلات الجديدة بس. القديمة حافظة سعرها
        $priceList->update($this->validated($request, $priceList));

        return redirect()->route('price-lists.index')->with('success', 'اتعدّل السعر الخاص');
    }

    public function destroy(PriceList $priceList): RedirectResponse
    {
        $priceList->delete();

        return redirect()->route('price-lists.index')->with('success', 'اتمسح السعر الخاص، والنقلات الجديدة هتاخد السعر اللي بعده في الترتيب');
    }

    // نفس الفورم للإضافة والتعديل
    private function form(PriceList $priceList): View
    {
        return view('price-lists.form', [
            'priceList' => $priceList,
            // العملاء ومعاهم مشاريعهم، عشان نعرض المشاريع متقسّمة تحت كل عميل
            'customers' => Customer::with(['projects' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'mixTypes' => MixType::orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?PriceList $priceList = null): array
    {
        $customerId = $request->input('customer_id');
        $projectId = $request->input('project_id') ?: null; // "" من الفورم = مفيش مشروع

        // نفس الخلطة لنفس العميل/المشروع متتسجّلش مرتين، عشان ميبقاش فيه سعرين ومنعرفش ناخد أنهي
        // (لو $projectId بـ null، الـ where بيتحوّل لوحده لـ "project_id فاضي")
        $notDuplicated = Rule::unique('price_lists', 'mix_type_id')
            ->where('customer_id', $customerId)
            ->where('project_id', $projectId)
            ->ignore($priceList);

        return $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            // المشروع اختياري، بس لو اتختار لازم يكون من مشاريع العميل ده نفسه
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('customer_id', $customerId)],
            'mix_type_id' => ['required', 'integer', 'exists:mix_types,id', $notDuplicated],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ], [
            // رسالة مخصوصة للحالتين دول بس، لأن الرسالة العامة مش هتبقى واضحة
            'project_id.exists' => 'المشروع ده مش تبع العميل اللي اخترته.',
            'mix_type_id.unique' => 'فيه سعر خاص للخلطة دي بالفعل هنا. عدّله بدل ما تضيف واحد جديد.',
        ]);
    }
}
