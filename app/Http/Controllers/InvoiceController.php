<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Trip;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// شاشات الفواتير
// الفاتورة بتتعمل على خطوتين:
// 1) تختار العميل (والمشروع لو عايز) والفترة، فالبرنامج يعرض النقلات اللي لسه متفوترتش
// 2) تشيل العلامة من أي نقلة مش عايزها، وتحفظ
// السكة: routes/modules/sales.php ← الكنترولر ده ← الشاشات: invoices.create، invoices.edit، invoices.index، invoices.show
class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::query()
            ->with(['customer', 'project'])
            ->withCount('trips') // عدد النقلات في كل فاتورة، من غير ما نجيبها كلها
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(50);

        return view('invoices.index', compact('invoices'));
    }

    public function create(Request $request): View
    {
        // الفلتر اللي اختاره المستخدم (لو لسه فاتح الصفحة يبقى فاضي)
        $filters = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'project_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        // النقلات بتظهر بس لما العميل والفترة يبقوا متحددين
        $trips = null;
        if (! empty($filters['customer_id']) && ! empty($filters['from']) && ! empty($filters['to'])) {
            $trips = $this->uninvoicedTrips($filters['customer_id'], $filters['project_id'] ?? null, $filters['from'], $filters['to'])->get();
        }

        return view('invoices.create', [
            'filters' => $filters,
            'trips' => $trips,
            'customers' => Customer::with(['projects' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('customer_id', $request->input('customer_id'))],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'invoice_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // أرقام النقلات اللي متعلّم عليها. لازم نقلة واحدة على الأقل
            'trip_ids' => ['required', 'array', 'min:1'],
            'trip_ids.*' => ['integer'],
        ], [
            'trip_ids.required' => 'لازم تختار نقلة واحدة على الأقل.',
        ]);

        // transaction = يا كل الخطوات اللي جوه تحصل، يا ولا حاجة منها
        // عشان ميحصلش إن الفاتورة تتعمل والنقلات متتربطش بيها لو حصل غلط في النص
        $invoice = DB::transaction(function () use ($data) {
            // بنجيب النقلات تاني من قاعدة البيانات بنفس شروط الفلتر،
            // عشان محدش يبعت رقم نقلة تبع عميل تاني أو متفوترة قبل كده
            $trips = $this->uninvoicedTrips($data['customer_id'], $data['project_id'] ?? null, $data['period_from'], $data['period_to'])
                ->whereIn('trips.id', $data['trip_ids'])
                ->get();

            if ($trips->count() !== count(array_unique($data['trip_ids']))) {
                throw ValidationException::withMessages([
                    'trip_ids' => 'فيه نقلة مش ينفع تدخل الفاتورة دي (يمكن اتفوترت قبل كده أو مش تبع العميل ده). افتح الصفحة تاني وجرّب.',
                ]);
            }

            $invoice = Invoice::create([
                ...collect($data)->except('trip_ids')->all(), // كل البيانات ماعدا أرقام النقلات
                'total' => $this->sumOf($trips),
            ]);

            // بنربط النقلات بالفاتورة مرة واحدة
            Trip::whereIn('id', $trips->pluck('id'))->update(['invoice_id' => $invoice->id]);

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'اتعملت الفاتورة');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['customer', 'project', 'trips' => fn ($q) => $q->with(['project', 'mixType'])->orderBy('trip_date')->orderBy('id')]);

        return view('invoices.show', compact('invoice'));
    }

    // في التعديل بنغيّر التاريخ والملاحظات بس. النقلات نفسها متتغيّرش من هنا
    // (لو الفاتورة غلط في النقلات: الغيها واعمل واحدة جديدة)
    public function edit(Invoice $invoice): View
    {
        return view('invoices.edit', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $invoice->update($request->validate([
            'invoice_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]));

        return redirect()->route('invoices.show', $invoice)->with('success', 'اتعدّلت الفاتورة');
    }

    // إلغاء الفاتورة: النقلات بترجع "متفوترتش" والفاتورة بتتمسح
    // ده آمن على الحسابات، لأن المديونية جاية من النقلات مش من الفواتير
    public function destroy(Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($invoice) {
            $invoice->trips()->update(['invoice_id' => null]);
            $invoice->delete();
        });

        return redirect()->route('invoices.index')->with('success', 'اتلغت الفاتورة، ونقلاتها رجعت متاحة لفاتورة جديدة');
    }

    // النقلات اللي ينفع تدخل فاتورة: تبع العميل (والمشروع لو اتحدد)، في الفترة، ولسه متفوترتش
    private function uninvoicedTrips(int|string $customerId, int|string|null $projectId, string $from, string $to): Builder
    {
        return Trip::query()
            ->with(['project', 'mixType'])
            ->whereNull('invoice_id')
            // whereHas = النقلة لازم مشروعها يكون تبع العميل ده
            ->whereHas('project', fn ($q) => $q->where('customer_id', $customerId))
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            // whereDate بيقارن التاريخ بس من غير الساعة (Laravel بيخزّن التاريخ "2026-12-13 00:00:00")
            ->whereDate('trip_date', '>=', $from)
            ->whereDate('trip_date', '<=', $to)
            ->orderBy('trip_date')
            ->orderBy('id');
    }

    // إجمالي مجموعة نقلات (خرسانة + مضخات) من غير float
    private function sumOf(Collection $trips): string
    {
        $sum = BigDecimal::zero();
        foreach ($trips as $trip) {
            $sum = $sum->plus($trip->amountDue());
        }

        return (string) $sum->toScale(2);
    }
}
