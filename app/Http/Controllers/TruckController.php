<?php

namespace App\Http\Controllers;

use App\Models\Truck;
use App\Support\FleetReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// شاشات العربيات. مفيش مسح: العربية عليها نقلات، فبنوقفها بدل المسح
class TruckController extends Controller
{
    public function index(): View
    {
        return view('trucks.index', ['trucks' => Truck::orderBy('code')->orderBy('plate_number')->get()]);
    }

    // صفحة العربية: أرقامها ونقلاتها وسولارها وصيانتها في فترة (افتراضي الشهر الحالي)
    public function show(Request $request, Truck $truck): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        if (! $request->hasAny(['from', 'to'])) {
            $filters = ['from' => today()->startOfMonth()->format('Y-m-d'), 'to' => today()->format('Y-m-d')];
        }

        return view('trucks.show', [
            'truck' => $truck,
            'filters' => $filters,
            'report' => FleetReport::truck($truck, $filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    public function create(): View
    {
        return view('trucks.form', ['truck' => new Truck(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Truck::create($this->validated($request));

        return redirect()->route('trucks.index')->with('success', 'اتضافت العربية');
    }

    public function edit(Truck $truck): View
    {
        return view('trucks.form', compact('truck'));
    }

    public function update(Request $request, Truck $truck): RedirectResponse
    {
        $truck->update($this->validated($request, $truck));

        return redirect()->route('trucks.index')->with('success', 'اتعدّلت العربية');
    }

    private function validated(Request $request, ?Truck $truck = null): array
    {
        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:50', Rule::unique('trucks')->ignore($truck)],
            'code' => ['nullable', 'string', 'max:50'],
            // سعة العربية بالمتر المكعب (اختياري)
            'capacity_m3' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.5', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // checkbox مش متعلّم عليه = المتصفح مش بيبعته = false
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
