<?php

namespace App\Http\Controllers;

use App\Models\MixType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات أنواع الخلطات: العرض، والإضافة، والتعديل
// مفيش مسح، عشان الخلطة هيبقى عليها نقلات. بدل المسح بنوقفها (is_active)
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: mix-types.form، mix-types.index
class MixTypeController extends Controller
{
    // قايمة كل الخلطات
    public function index(): View
    {
        return view('mix-types.index', [
            'mixTypes' => MixType::orderBy('name')->get(),
        ]);
    }

    // فورم إضافة خلطة جديدة
    public function create(): View
    {
        // بنبعت خلطة فاضية عشان نفس الفورم يشتغل للإضافة والتعديل
        return view('mix-types.form', ['mixType' => new MixType(['is_active' => true])]);
    }

    // حفظ الخلطة الجديدة
    public function store(Request $request): RedirectResponse
    {
        MixType::create($this->validated($request));

        // with('success') = رسالة بتظهر مرة واحدة في الصفحة اللي جاية
        return redirect()->route('mix-types.index')->with('success', 'اتضافت الخلطة');
    }

    // فورم تعديل خلطة موجودة
    // Laravel بيجيب الخلطة من الرقم اللي في الرابط تلقائي (Route Model Binding)
    public function edit(MixType $mixType): View
    {
        return view('mix-types.form', ['mixType' => $mixType]);
    }

    // حفظ التعديل
    public function update(Request $request, MixType $mixType): RedirectResponse
    {
        // تغيير السعر هنا مش بيأثر على النقلات القديمة، لأن كل نقلة هتحفظ سعرها جواها
        $mixType->update($this->validated($request, $mixType));

        return redirect()->route('mix-types.index')->with('success', 'اتعدّلت الخلطة');
    }

    // قواعد التحقق، مشتركة بين الإضافة والتعديل
    private function validated(Request $request, ?MixType $mixType = null): array
    {
        $data = $request->validate([
            // ignore = وإحنا بنعدّل، متعتبرش الخلطة نفسها مكررة
            'name' => ['required', 'string', 'max:50', Rule::unique('mix_types')->ignore($mixType)],
            // decimal:0,2 = من غير قروش أو بقرشين بالكتير. والسعر ميبقاش سالب
            'default_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ]);

        // الـ checkbox لو مش متعلّم عليه المتصفح مش بيبعته خالص،
        // فـ boolean() بيرجّع false في الحالة دي
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
