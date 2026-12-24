<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MixType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// وصفة الخلطة: كام من كل خامة في المتر المكعب
// تغيير الوصفة بيأثر على النقلات الجديدة بس، والقديمة محتفظة باستهلاكها
// السكة: routes/modules/materials.php ← الكنترولر ده ← الشاشات: mix-types.recipe
class MixRecipeController extends Controller
{
    // صفحة الوصفة: كل الخامات الشغالة وقدام كل واحدة كميتها (فاضية = مش داخلة في الخلطة)
    public function edit(MixType $mixType): View
    {
        return view('mix-types.recipe', [
            'mixType' => $mixType,
            // الخامات الشغالة + أي خامة موقوفة لسه في الوصفة
            'materials' => Material::where(fn ($q) => $q->where('is_active', true)
                ->orWhereIn('id', $mixType->recipe()->pluck('material_id')))->orderBy('name')->get(),
            // [رقم الخامة => الكمية لكل متر]
            'quantities' => $mixType->recipe()->pluck('quantity_per_m3', 'material_id'),
        ]);
    }

    public function update(Request $request, MixType $mixType): RedirectResponse
    {
        // quantities[رقم الخامة] = الكمية. الفاضي أو الصفر = الخامة مش في الخلطة
        $data = $request->validate([
            'quantities' => ['array'],
            'quantities.*' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:999999'],
        ], [], ['quantities.*' => 'الكمية']);

        $quantities = array_filter($data['quantities'] ?? [], fn ($qty) => $qty !== null && (float) $qty > 0);

        // الخامات لازم تكون موجودة فعلًا
        $validIds = Material::whereIn('id', array_keys($quantities))->pluck('id')->all();

        // transaction = يا كله يتحفظ يا مفيش حاجة، عشان الوصفة متبقاش نصها قديم ونصها جديد
        DB::transaction(function () use ($mixType, $quantities, $validIds) {
            // الوصفة إعدادات، فعادي نمسحها ونكتبها من جديد
            $mixType->recipe()->delete();
            foreach ($quantities as $materialId => $qty) {
                if (in_array((int) $materialId, $validIds, true)) {
                    $mixType->recipe()->create(['material_id' => $materialId, 'quantity_per_m3' => $qty]);
                }
            }
        });

        return redirect()->route('mix-types.index')->with('success', "اتحفظت وصفة خلطة {$mixType->name}");
    }
}
