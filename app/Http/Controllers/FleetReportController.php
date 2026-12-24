<?php

namespace App\Http\Controllers;

use App\Models\Truck;
use App\Support\FleetReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

// تقارير موديول الأسطول: تقرير كل العربيات، وصفحة أرقام عربية واحدة. للعرض بس
// السكة: routes/modules/fleet.php ← الكنترولر ده ← الشاشات: reports.fleet، trucks.show
// الحسابات والشغل الأساسي في: App\Support\FleetReport
class FleetReportController extends Controller
{
    // تقرير الأسطول: لكل عربية في فترة شغلها ومصروفها وكفاءتها
    // من غير فترة = الشهر الحالي (عشان التقرير يبقى له معنى من أول ما يتفتح)
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        if (! $request->hasAny(['from', 'to'])) {
            $filters = ['from' => today()->startOfMonth()->format('Y-m-d'), 'to' => today()->format('Y-m-d')];
        }

        return view('reports.fleet', [
            'filters' => $filters,
            'report' => FleetReport::all($filters['from'] ?? null, $filters['to'] ?? null),
        ]);
    }

    // صفحة العربية: أرقامها ونقلاتها وسولارها وصيانتها في فترة (افتراضي الشهر الحالي)
    public function truck(Request $request, Truck $truck): View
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
}
