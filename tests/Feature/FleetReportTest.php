<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\FuelFill;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Support\FleetReport;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات تقرير الأسطول وصفحة العربية
class FleetReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_divide_returns_null_on_zero_and_rounds(): void
    {
        $this->assertNull(Money::divide('10', '0'));
        $this->assertSame('33.33', Money::divide('100', '3'));
        $this->assertSame('0.67', Money::divide('2', '3'));
    }

    public function test_fleet_numbers_per_truck(): void
    {
        $truck = Truck::factory()->create(['code' => 'خلاط 1', 'capacity_m3' => '10']);
        $idle = Truck::factory()->create(['code' => 'خلاط 2']);

        // نقلتين: 8 + 9 = 17 م³، ساعات 2 + 2.5 = 4.5
        Trip::factory()->create(['truck_id' => $truck->id, 'quantity' => '8', 'operating_hours' => '2', 'trip_date' => '2026-12-05', 'total' => '8000', 'pump_price' => '500']);
        Trip::factory()->create(['truck_id' => $truck->id, 'quantity' => '9', 'operating_hours' => '2.5', 'trip_date' => '2026-12-06', 'total' => '9000']);
        // نقلة برا الفترة: متتحسبش
        Trip::factory()->create(['truck_id' => $truck->id, 'quantity' => '50', 'trip_date' => '2026-11-30']);

        // سولار 34 لتر بـ 510 ج
        FuelFill::factory()->create(['truck_id' => $truck->id, 'liters' => '34', 'total' => '510', 'fill_date' => '2026-12-05']);
        // صيانة 340 ج، ومصروف تاني مش على عربية مش بيتحسب
        Expense::factory()->create(['truck_id' => $truck->id, 'amount' => '340', 'expense_date' => '2026-12-07']);
        Expense::factory()->create(['amount' => '99999', 'expense_date' => '2026-12-07']);

        $report = FleetReport::all('2026-12-01', '2026-12-31');
        $row = collect($report['rows'])->firstWhere('truck.id', $truck->id);

        $this->assertSame(2, $row['trips']);
        $this->assertSame('17.00', $row['quantity']);
        $this->assertSame('8.50', $row['avg_per_trip']);
        $this->assertSame('85', $row['capacity_use']);       // 8.5 ÷ 10 = 85%
        $this->assertSame('4.50', $row['hours']);
        $this->assertSame('34.00', $row['liters']);
        $this->assertSame('2.00', $row['liters_per_m3']);    // 34 ÷ 17
        $this->assertSame('7.56', $row['liters_per_hour']);  // 34 ÷ 4.5 = 7.555…
        $this->assertSame('510.00', $row['fuel_cost']);
        $this->assertSame('340.00', $row['maintenance']);
        $this->assertSame('850.00', $row['operating_cost']);
        $this->assertSame('50.00', $row['cost_per_m3']);     // 850 ÷ 17
        $this->assertSame('17000.00', $row['revenue']);      // 8000 + 9000 (المضخة مش من إيراد العربية)

        // العربية اللي مشتغلتش: أرقام صفر، والقسمة "—"
        $idleRow = collect($report['rows'])->firstWhere('truck.id', $idle->id);
        $this->assertSame(0, $idleRow['trips']);
        $this->assertNull($idleRow['liters_per_m3']);
        $this->assertNull($idleRow['avg_per_trip']);

        $this->assertSame(2, $report['totals']['trips']);
        $this->assertSame('850.00', $report['totals']['operating_cost']);
    }

    public function test_liters_per_hour_is_hidden_when_some_trips_have_no_hours(): void
    {
        $truck = Truck::factory()->create();
        Trip::factory()->create(['truck_id' => $truck->id, 'operating_hours' => '2']);
        Trip::factory()->create(['truck_id' => $truck->id, 'operating_hours' => null]);
        FuelFill::factory()->create(['truck_id' => $truck->id, 'liters' => '40']);

        $row = FleetReport::all()['rows'][0];
        $this->assertSame(1, $row['trips_without_hours']);
        // 40 ÷ 2 = 20 كان هيطلع غلط، فمش بيتحسب
        $this->assertNull($row['liters_per_hour']);
        $this->assertNull(FleetReport::truck($truck)['summary']['liters_per_hour']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/trucks/{$truck->id}")->assertSee('نقلة من غير ساعات تشغيل');
    }

    public function test_inactive_truck_without_numbers_is_hidden(): void
    {
        Truck::factory()->create(['is_active' => false, 'code' => 'قديمة']);

        $this->assertCount(0, FleetReport::all()['rows']);
    }

    public function test_truck_page_and_fleet_report_render_for_owner(): void
    {
        $truck = Truck::factory()->create(['capacity_m3' => '9']);
        Trip::factory()->create(['truck_id' => $truck->id, 'operating_hours' => '3']);
        FuelFill::factory()->create(['truck_id' => $truck->id]);
        Expense::factory()->create(['truck_id' => $truck->id, 'description' => 'تغيير زيت']);

        $this->actingAs(User::factory()->owner()->create());

        // من غير فترة = الشهر الحالي، والبيانات معمولة النهارده
        $this->get('/reports/fleet')->assertOk()->assertSee($truck->label())->assertViewHas('filters');
        $this->get("/trucks/{$truck->id}")->assertOk()->assertSee('تغيير زيت')->assertDontSee('+ تموين سولار');

        // فترة فاضية: الصفحة بتفتح والأرقام "—"
        $this->get("/trucks/{$truck->id}?from=2020-01-01&to=2020-01-31")->assertOk()->assertSee('مفيش نقلات في الفترة دي');
    }
}
