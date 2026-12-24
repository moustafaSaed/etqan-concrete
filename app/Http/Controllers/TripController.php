<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Driver;
use App\Models\MixType;
use App\Models\Project;
use App\Models\Trip;
use App\Models\Truck;
use App\Support\MaterialStock;
use App\Support\TripPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات النقلات: القايمة، والإضافة، والتعديل
// مفيش مسح: النقلة فلوس على العميل، ومسحها بالغلط يبوّظ الحساب
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: trips.form، trips.index
// الحسابات والشغل الأساسي في: App\Support\MaterialStock، App\Support\TripPricing
class TripController extends Controller
{
    public function index(): View
    {
        $trips = Trip::query()
            ->with(['project.customer', 'mixType', 'truck', 'driver'])
            ->orderByDesc('trip_date') // الأحدث فوق
            ->orderByDesc('id')
            ->paginate(50);

        return view('trips.index', compact('trips'));
    }

    public function create(Request $request): View
    {
        // التاريخ النهارده جاهز، لأن أغلب النقلات بتتسجّل في نفس اليوم
        return $this->form(new Trip([
            'trip_date' => today(),
            'project_id' => $request->integer('project_id') ?: null,
            'has_pump' => false,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // السعر بيتحسب هنا من الأسعار الحالية ويتحفظ في النقلة (snapshot)
        // إلا لو مدخل البيانات كتب سعر يدوي للنقلة دي بالذات
        $data['unit_price'] = $data['price_is_manual'] ? $data['unit_price'] : $this->currentUnitPrice($data);
        $data['total'] = TripPricing::total($data['quantity'], $data['unit_price']);

        // transaction = النقلة واستهلاكها يتحفظوا مع بعض أو ميتحفظش ولا واحد،
        // عشان منلاقيش نقلة من غير استهلاك لو حصل أي غلط في النص
        DB::transaction(function () use ($data) {
            $trip = Trip::create($data);

            // استهلاك الخامات (كمية النقلة × وصفة الخلطة) بيتحفظ مع النقلة
            MaterialStock::recordConsumption($trip);
        });

        return redirect()->route('trips.index')->with('success', 'اتسجّلت النقلة');
    }

    public function edit(Trip $trip): View|RedirectResponse
    {
        // النقلة اللي دخلت فاتورة متتعدّلش، عشان إجمالي الفاتورة ميبقاش غلط
        if ($trip->invoice_id) {
            return $this->invoicedTripRedirect($trip);
        }

        return $this->form($trip);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        if ($trip->invoice_id) {
            return $this->invoicedTripRedirect($trip);
        }

        $data = $this->validated($request, $trip);

        // هنا أهم نقطة في الـ snapshot:
        // لو المشروع والخلطة زي ما هما، بنفضل على السعر المحفوظ في النقلة
        // حتى لو الأسعار اتغيّرت من ساعتها. يعني تصحيح الكمية مثلًا مش بيغيّر السعر
        // السعر بيتحسب من جديد من قايمة الأسعار في الحالات دي بس:
        // 1) المشروع أو الخلطة اتغيّروا (يبقى السعر القديم مالوش معنى)
        // 2) مدخل البيانات علّم بنفسه على "احسب السعر من جديد"
        // 3) النقلة كانت بسعر يدوي واتشال منها اليدوي
        $mustReprice = $data['project_id'] != $trip->project_id
            || $data['mix_type_id'] != $trip->mix_type_id
            || $request->boolean('reprice')
            || $trip->price_is_manual;

        // لو السعر يدوي، unit_price جاي من الفورم جاهز ومش محتاجين نعمل حاجة
        if (! $data['price_is_manual']) {
            $data['unit_price'] = $mustReprice ? $this->currentUnitPrice($data) : $trip->unit_price;
        }
        // الإجمالي دايمًا بيتحسب من جديد، لأن الكمية ممكن تكون اتعدّلت
        $data['total'] = TripPricing::total($data['quantity'], $data['unit_price']);

        DB::transaction(function () use ($trip, $data) {
            $oldQuantity = $trip->quantity;
            $trip->update($data);

            // الاستهلاك (snapshot زي السعر):
            // - الخلطة اتغيّرت: الاستهلاك القديم مالوش معنى، فبنحسبه من وصفة الخلطة الجديدة
            // - الكمية بس اتغيّرت: بنظبط الاستهلاك المحفوظ بنفس النسبة (من غير ما نرجع للوصفة الحالية)
            // - غير كده: الاستهلاك زي ما هو
            if ($trip->wasChanged('mix_type_id')) {
                MaterialStock::recordConsumption($trip->fresh());
            } elseif ($trip->wasChanged('quantity')) {
                MaterialStock::rescaleConsumption($trip->fresh(), $oldQuantity);
            }
        });

        return redirect()->route('trips.index')->with('success', 'اتعدّلت النقلة');
    }

    // رابط صغير بيرجّع JSON، الفورم بيكلّمه وإنت بتختار المشروع والخلطة
    // عشان يوريك السعر اللي هيتاخد ويقترح سعر المضخة قبل ما تحفظ
    // (الحساب الحقيقي بيحصل تاني وقت الحفظ في store، ده للعرض بس)
    public function pricing(Request $request): JsonResponse
    {
        $project = Project::find($request->integer('project_id'));
        $mixType = MixType::find($request->integer('mix_type_id'));

        $result = ['price' => null, 'source' => null, 'suggested_pump_price' => null];

        if ($project && $mixType) {
            $resolved = TripPricing::unitPrice($project, $mixType);
            $result['price'] = $resolved['price'];
            $result['source'] = $resolved['source']->label();
        }

        if ($project) {
            $result['suggested_pump_price'] = TripPricing::suggestedPumpPrice($project);
        }

        return response()->json($result);
    }

    // رسالة واضحة بدل التعديل: لو عايز تعدّل النقلة، الغي الفاتورة الأول
    private function invoicedTripRedirect(Trip $trip): RedirectResponse
    {
        return redirect()->route('trips.index')
            ->with('error', "النقلة {$trip->order_number} في الفاتورة رقم {$trip->invoice_id}. عشان تعدّلها، الغي الفاتورة الأول وبعدين اعملها تاني.");
    }

    private function currentUnitPrice(array $data): string
    {
        return TripPricing::unitPrice(
            Project::findOrFail($data['project_id']),
            MixType::findOrFail($data['mix_type_id']),
        )['price'];
    }

    private function form(Trip $trip): View
    {
        return view('trips.form', [
            'trip' => $trip,
            // العملاء اللي ليهم مشاريع، ومع كل عميل مشاريعه، عشان نعرضهم متقسّمين في القايمة
            'customers' => Customer::whereHas('projects')
                ->with(['projects' => fn ($q) => $q->orderBy('name')])
                ->orderBy('name')
                ->get(),
            // الموقوف مش بيظهر في الاختيارات، إلا لو هو اللي متسجّل في النقلة اللي بنعدّلها
            'mixTypes' => MixType::where('is_active', true)->orWhere('id', $trip->mix_type_id)->orderBy('name')->get(),
            'trucks' => Truck::where('is_active', true)->orWhere('id', $trip->truck_id)->orderBy('code')->orderBy('plate_number')->get(),
            'drivers' => Driver::where('is_active', true)->orWhere('id', $trip->driver_id)->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?Trip $trip = null): array
    {
        // الخلطة والعربية والسواق لازم يكونوا شغالين، إلا لو هما نفس اللي متسجّلين في النقلة من قبل
        $activeOr = fn (string $table, ?int $currentId) => Rule::exists($table, 'id')
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $currentId));

        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:50', Rule::unique('trips')->ignore($trip)],
            'trip_date' => ['required', 'date'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'mix_type_id' => ['required', 'integer', $activeOr('mix_types', $trip?->mix_type_id)],
            // الكمية لازم تبقى أكبر من صفر، وبحد أقصى رقمين بعد العلامة
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            'truck_id' => ['required', 'integer', $activeOr('trucks', $trip?->truck_id)],
            'driver_id' => ['required', 'integer', $activeOr('drivers', $trip?->driver_id)],
            // ساعات تشغيل العربية في النقلة (اختياري)، بحد أقصى 24 ساعة
            'operating_hours' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:24'],
            'has_pump' => ['boolean'],
            // required_if = سعر المضخة مطلوب بس لو "فيه مضخة" متعلّم عليها
            'pump_price' => ['nullable', 'required_if:has_pump,1', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'price_is_manual' => ['boolean'],
            // سعر المتر اليدوي: مطلوب بس لو "سعر يدوي" متعلّم عليها
            'unit_price' => ['nullable', 'required_if:price_is_manual,1', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ]);

        $data['price_is_manual'] = $request->boolean('price_is_manual');
        // لو مش يدوي، بنشيل أي سعر جه من الفورم، عشان السعر يتحسب من القايمة بس
        if (! $data['price_is_manual']) {
            unset($data['unit_price']);
        }

        $data['has_pump'] = $request->boolean('has_pump');
        // لو مفيش مضخة، بنمسح أي سعر مضخة اتكتب بالغلط، عشان ميتحسبش على العميل
        if (! $data['has_pump']) {
            $data['pump_price'] = null;
        }

        return $data;
    }
}
