<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\FuelFill;
use App\Models\Trip;
use App\Models\Truck;
use Brick\Math\BigDecimal;

// حسابات الأسطول: لكل عربية في فترة شغلت قد إيه وصرفت قد إيه
//
// - الشغل: عدد النقلات، الأمتار، ساعات التشغيل، وإيراد الخرسانة (من غير المضخة)
// - المصروف: السولار (لترات وفلوس) + الصيانة (المصروفات المربوطة بالعربية)
// - الكفاءة: لتر/متر، لتر/ساعة، متوسط الأمتار في النقلة ونسبته من السعة، تكلفة المتر
class FleetReport
{
    // تقرير كل العربيات. $from و $to اختياريين بالشكل "2026-12-31"
    // بيرجّع: rows (سطر لكل عربية فيها شغل أو مصروف، أو شغالة) و totals (المجموع)
    public static function all(?string $from = null, ?string $to = null): array
    {
        // [رقم العربية => الأرقام الخام]، بنملاها من كل جدول مرة واحدة
        $raw = [];
        $blank = fn () => [
            'trips' => 0, 'trips_without_hours' => 0, 'quantity' => BigDecimal::zero(), 'hours' => BigDecimal::zero(), 'revenue' => BigDecimal::zero(),
            'liters' => BigDecimal::zero(), 'fuel_cost' => BigDecimal::zero(), 'maintenance' => BigDecimal::zero(),
        ];

        $trips = self::inPeriod(Trip::query(), 'trip_date', $from, $to)
            ->select('truck_id', 'quantity', 'operating_hours', 'total')->cursor();
        foreach ($trips as $trip) {
            $raw[$trip->truck_id] ??= $blank();
            $raw[$trip->truck_id]['trips']++;
            $raw[$trip->truck_id]['quantity'] = $raw[$trip->truck_id]['quantity']->plus($trip->quantity);
            $raw[$trip->truck_id]['hours'] = $raw[$trip->truck_id]['hours']->plus($trip->operating_hours ?? '0');
            // بنعدّ النقلات اللي من غير ساعات، عشان لتر/ساعة ميتحسبش على ساعات ناقصة
            if ($trip->operating_hours === null) {
                $raw[$trip->truck_id]['trips_without_hours']++;
            }
            // الإيراد = إجمالي الخرسانة بس (المضخة معدّة تانية مش شغل الخلاط)
            $raw[$trip->truck_id]['revenue'] = $raw[$trip->truck_id]['revenue']->plus($trip->total);
        }

        $fills = self::inPeriod(FuelFill::query(), 'fill_date', $from, $to)->select('truck_id', 'liters', 'total')->cursor();
        foreach ($fills as $fill) {
            $raw[$fill->truck_id] ??= $blank();
            $raw[$fill->truck_id]['liters'] = $raw[$fill->truck_id]['liters']->plus($fill->liters);
            $raw[$fill->truck_id]['fuel_cost'] = $raw[$fill->truck_id]['fuel_cost']->plus($fill->total);
        }

        $expenses = self::inPeriod(Expense::query()->whereNotNull('truck_id'), 'expense_date', $from, $to)->select('truck_id', 'amount')->cursor();
        foreach ($expenses as $expense) {
            $raw[$expense->truck_id] ??= $blank();
            $raw[$expense->truck_id]['maintenance'] = $raw[$expense->truck_id]['maintenance']->plus($expense->amount);
        }

        $rows = [];
        $totals = $blank();
        // العربيات الشغالة كلها بتظهر (حتى لو مشتغلتش في الفترة دي)، والموقوفة لو ليها أرقام بس
        foreach (Truck::orderByDesc('is_active')->orderBy('code')->orderBy('plate_number')->get() as $truck) {
            if (! $truck->is_active && ! isset($raw[$truck->id])) {
                continue;
            }
            $numbers = $raw[$truck->id] ?? $blank();
            $rows[] = ['truck' => $truck] + self::metrics($numbers, $truck->capacity_m3);

            // المجموع
            $totals['trips'] += $numbers['trips'];
            $totals['trips_without_hours'] += $numbers['trips_without_hours'];
            foreach (['quantity', 'hours', 'revenue', 'liters', 'fuel_cost', 'maintenance'] as $key) {
                $totals[$key] = $totals[$key]->plus($numbers[$key]);
            }
        }

        return ['rows' => $rows, 'totals' => self::metrics($totals, null)];
    }

    // صفحة عربية واحدة: نفس الأرقام + تفاصيل النقلات والسولار والصيانة في الفترة
    public static function truck(Truck $truck, ?string $from = null, ?string $to = null): array
    {
        $trips = self::inPeriod($truck->trips()->getQuery(), 'trip_date', $from, $to)
            ->with(['project.customer', 'mixType', 'driver'])->orderBy('trip_date')->orderBy('id')->get();
        $fills = self::inPeriod($truck->fuelFills()->getQuery(), 'fill_date', $from, $to)
            ->with(['cashAccount', 'supplier'])->orderBy('fill_date')->orderBy('id')->get();
        $expenses = self::inPeriod(Expense::where('truck_id', $truck->id), 'expense_date', $from, $to)
            ->with('category')->orderBy('expense_date')->orderBy('id')->get();

        $numbers = [
            'trips' => $trips->count(),
            'trips_without_hours' => $trips->whereNull('operating_hours')->count(),
            'quantity' => BigDecimal::of(Money::sum($trips->pluck('quantity'))),
            'hours' => BigDecimal::of(Money::sum($trips->pluck('operating_hours'))),
            'revenue' => BigDecimal::of(Money::sum($trips->pluck('total'))),
            'liters' => BigDecimal::of(Money::sum($fills->pluck('liters'))),
            'fuel_cost' => BigDecimal::of(Money::sum($fills->pluck('total'))),
            'maintenance' => BigDecimal::of(Money::sum($expenses->pluck('amount'))),
        ];

        return [
            'summary' => self::metrics($numbers, $truck->capacity_m3),
            'trips' => $trips,
            'fills' => $fills,
            'expenses' => $expenses,
        ];
    }

    // بيحوّل الأرقام الخام لأرقام التقرير (نصوص جاهزة للعرض) ويحسب الكفاءة
    // أي قسمة على صفر بترجّع null والشاشة بتكتب مكانها "—"
    private static function metrics(array $n, ?string $capacity): array
    {
        $operatingCost = $n['fuel_cost']->plus($n['maintenance']);
        $avgPerTrip = Money::divide((string) $n['quantity'], (string) $n['trips']);

        return [
            'trips' => $n['trips'],
            'trips_without_hours' => $n['trips_without_hours'],
            'quantity' => AccountStatement::money($n['quantity']),
            'hours' => AccountStatement::money($n['hours']),
            'revenue' => AccountStatement::money($n['revenue']),
            'liters' => AccountStatement::money($n['liters']),
            'fuel_cost' => AccountStatement::money($n['fuel_cost']),
            'maintenance' => AccountStatement::money($n['maintenance']),
            'operating_cost' => AccountStatement::money($operatingCost),
            // متوسط الأمتار في النقلة، ونسبته من سعة العربية (لو السعة متسجّلة)
            'avg_per_trip' => $avgPerTrip,
            'capacity_use' => ($avgPerTrip !== null && $capacity !== null)
                ? Money::divide(Money::multiply($avgPerTrip, '100'), $capacity, 0) : null,
            'liters_per_m3' => Money::divide((string) $n['liters'], (string) $n['quantity']),
            // لتر/ساعة بيتحسب بس لو كل النقلات ليها ساعات، غير كده الرقم هيطلع أكبر من الحقيقة
            'liters_per_hour' => $n['trips_without_hours'] === 0 ? Money::divide((string) $n['liters'], (string) $n['hours']) : null,
            'cost_per_m3' => Money::divide((string) $operatingCost, (string) $n['quantity']),
        ];
    }

    // شرط الفترة على عمود تاريخ (whereDate عشان SQLite بيخزّن التاريخ بالساعة)
    private static function inPeriod($query, string $column, ?string $from, ?string $to)
    {
        return $query
            ->when($from, fn ($q) => $q->whereDate($column, '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($column, '<=', $to));
    }
}
