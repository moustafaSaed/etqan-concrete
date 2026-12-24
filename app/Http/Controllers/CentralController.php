<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use Illuminate\Http\Request;
use Illuminate\View\View;

// (السيرفر المركزي) لوحة المالك: كل مستخدم بيشوف المحطات اللي متربوطة بيه بس
// الأرقام كلها جاية من الملخص اللي المحطة حسبته وبعتته (summary)، فهي نفس أرقام المحطة بالظبط
// السكة: routes/web.php ← الكنترولر ده ← الشاشات: central.index، central.show
class CentralController extends Controller
{
    // عدد النقلات اللي بتظهر في "آخر النقلات"
    public const RECENT_TRIPS = 20;

    // قايمة المحطات وأهم رقم في كل واحدة
    public function index(Request $request): View
    {
        return view('central.index', [
            'plants' => $request->user()->plants()->orderBy('name')->get(),
        ]);
    }

    // صفحة محطة واحدة: الملخص + آخر النقلات
    public function show(Request $request, Plant $plant): View
    {
        // محطة مش بتاعتك = كأنها مش موجودة (404)، عشان محدش يعرف إن فيه محطة بالرقم ده
        abort_unless($request->user()->plants()->whereKey($plant->id)->exists(), 404);

        // آخر النقلات من النسخة اللي على السيرفر. data->trip_date = عمود جوه الـ JSON
        $trips = $plant->records()->where('table_name', 'trips')
            ->orderByDesc('data->trip_date')->orderByDesc('record_id')
            ->limit(self::RECENT_TRIPS)->get()->pluck('data');

        // أسماء المشاريع والعملاء والخلطات عشان نعرضها بدل الأرقام (اللي في النقلات دي بس)
        $projects = $plant->table('projects', $trips->pluck('project_id')->filter()->all());
        $customers = $plant->table('customers', array_column($projects, 'customer_id'));
        $mixTypes = $plant->table('mix_types', $trips->pluck('mix_type_id')->filter()->all());

        return view('central.show', [
            'plant' => $plant,
            // لو المحطة لسه مبعتتش ملخص: array فاضي، والصفحة بتقول كده
            'summary' => $plant->summaryData(),
            'trips' => $trips->map(fn (array $trip) => [
                'date' => substr((string) ($trip['trip_date'] ?? ''), 0, 10),
                'order_number' => $trip['order_number'] ?? '',
                'customer' => $customers[$projects[$trip['project_id'] ?? 0]['customer_id'] ?? 0]['name'] ?? '؟',
                'project' => $projects[$trip['project_id'] ?? 0]['name'] ?? '؟',
                'mix' => $mixTypes[$trip['mix_type_id'] ?? 0]['name'] ?? '؟',
                'quantity' => $trip['quantity'] ?? '0',
                'total' => $trip['total'] ?? '0',
                'pump_price' => $trip['pump_price'] ?? null,
            ]),
        ]);
    }
}
