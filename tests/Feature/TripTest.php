<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\MixType;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات تسجيل وتعديل النقلات: السعر بيتحفظ صح، ومبيتغيّرش لما الأسعار تتغيّر، والمضخة
class TripTest extends TestCase
{
    use RefreshDatabase;

    private MixType $mix;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mix = MixType::factory()->create(['default_price' => '1000.00']);
        $this->project = Project::factory()->create();
        // كل التيستات هنا بمدخل بيانات
        $this->actingAs(User::factory()->create());
    }

    // بيانات نقلة صحيحة، وكل تيست يغيّر فيها اللي محتاجه
    private function tripData(array $overrides = []): array
    {
        return array_merge([
            'order_number' => '1001',
            'trip_date' => '2026-12-13',
            'project_id' => $this->project->id,
            'mix_type_id' => $this->mix->id,
            'quantity' => '8.5',
            'truck_id' => Truck::factory()->create()->id,
            'driver_id' => Driver::factory()->create()->id,
            'notes' => 'الصب في الدور التالت',
        ], $overrides);
    }

    public function test_trip_saves_the_resolved_price_and_total(): void
    {
        // المشروع ليه سعر خاص 900، فده اللي لازم يتحفظ مش 1000
        PriceList::factory()->forProject($this->project)->create(['mix_type_id' => $this->mix->id, 'price' => '900.00']);

        $this->post('/trips', $this->tripData())->assertRedirect('/trips');

        $trip = Trip::sole(); // sole = لازم يكون فيه نقلة واحدة بالظبط
        $this->assertSame('900.00', $trip->unit_price);
        $this->assertSame('7650.00', $trip->total); // 8.5 × 900
        $this->assertSame('8.50', $trip->quantity);
        $this->assertSame('الصب في الدور التالت', $trip->notes);
        $this->assertFalse($trip->has_pump);
        $this->assertNull($trip->pump_price);
    }

    public function test_price_sent_from_the_form_is_ignored(): void
    {
        // حتى لو حد بعت سعر بإيده، البرنامج بيحسب السعر بنفسه
        $this->post('/trips', $this->tripData(['unit_price' => '1', 'total' => '1']));

        $this->assertSame('1000.00', Trip::sole()->unit_price);
    }

    public function test_changing_prices_later_does_not_change_old_trips(): void
    {
        $this->post('/trips', $this->tripData());

        // بعد النقلة: السعر العام اتغيّر، واتضاف سعر خاص للعميل والمشروع
        $this->mix->update(['default_price' => '1300.00']);
        PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id, 'price' => '1200.00']);
        PriceList::factory()->forProject($this->project)->create(['mix_type_id' => $this->mix->id, 'price' => '1100.00']);

        // النقلة القديمة لسه بسعرها وقت ما اتسجّلت
        $trip = Trip::sole();
        $this->assertSame('1000.00', $trip->unit_price);
        $this->assertSame('8500.00', $trip->total);
    }

    public function test_editing_quantity_keeps_old_price_and_recalculates_total(): void
    {
        $this->post('/trips', $this->tripData());
        $trip = Trip::sole();
        $this->mix->update(['default_price' => '1300.00']); // السعر اتغيّر بعد النقلة

        // تصحيح الكمية بس
        $this->put("/trips/{$trip->id}", $this->tripData(['quantity' => '10', 'truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id]))
            ->assertRedirect('/trips');

        $trip->refresh();
        $this->assertSame('1000.00', $trip->unit_price); // السعر القديم زي ما هو
        $this->assertSame('10000.00', $trip->total);     // والإجمالي اتحسب من الكمية الجديدة
    }

    public function test_changing_mix_type_on_edit_uses_current_price(): void
    {
        $this->post('/trips', $this->tripData());
        $trip = Trip::sole();
        $otherMix = MixType::factory()->create(['default_price' => '1200.00']);

        $this->put("/trips/{$trip->id}", $this->tripData(['mix_type_id' => $otherMix->id, 'truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id]));

        $trip->refresh();
        $this->assertSame('1200.00', $trip->unit_price);
        $this->assertSame('10200.00', $trip->total);
    }

    public function test_reprice_checkbox_takes_current_price(): void
    {
        $this->post('/trips', $this->tripData());
        $trip = Trip::sole();
        // السعر الخاص اتضاف متأخر، ومدخل البيانات عايز النقلة تاخده
        PriceList::factory()->forProject($this->project)->create(['mix_type_id' => $this->mix->id, 'price' => '950.00']);

        $this->put("/trips/{$trip->id}", $this->tripData(['reprice' => '1', 'truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id]));

        $this->assertSame('950.00', $trip->fresh()->unit_price);
    }

    public function test_manual_price_is_used_and_marked(): void
    {
        $this->post('/trips', $this->tripData(['price_is_manual' => '1', 'unit_price' => '875.50']))
            ->assertSessionHasNoErrors();

        $trip = Trip::sole();
        $this->assertTrue($trip->price_is_manual);
        $this->assertSame('875.50', $trip->unit_price);
        $this->assertSame('7441.75', $trip->total); // 8.5 × 875.50

        // القايمة بتوضّح إن السعر يدوي
        $this->get('/trips')->assertSee('يدوي');
    }

    public function test_manual_price_is_required_when_manual_is_checked(): void
    {
        $this->post('/trips', $this->tripData(['price_is_manual' => '1', 'unit_price' => '']))
            ->assertSessionHasErrors('unit_price');
    }

    public function test_removing_manual_price_on_edit_goes_back_to_price_list(): void
    {
        $this->post('/trips', $this->tripData(['price_is_manual' => '1', 'unit_price' => '500']));
        $trip = Trip::sole();

        // اتشال "سعر يدوي": النقلة ترجع للسعر المحسوب (العام هنا 1000)
        $this->put("/trips/{$trip->id}", $this->tripData(['truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id]));

        $trip->refresh();
        $this->assertFalse($trip->price_is_manual);
        $this->assertSame('1000.00', $trip->unit_price);
    }

    public function test_trip_with_pump_saves_pump_price(): void
    {
        $this->post('/trips', $this->tripData(['has_pump' => '1', 'pump_price' => '1500']))
            ->assertSessionHasNoErrors();

        $trip = Trip::sole();
        $this->assertTrue($trip->has_pump);
        $this->assertSame('1500.00', $trip->pump_price);
        // المضخة منفصلة عن إجمالي الخرسانة
        $this->assertSame('8500.00', $trip->total);
    }

    public function test_pump_price_is_required_when_there_is_a_pump(): void
    {
        $this->post('/trips', $this->tripData(['has_pump' => '1', 'pump_price' => '']))
            ->assertSessionHasErrors('pump_price');

        $this->assertSame(0, Trip::count());
    }

    public function test_pump_price_is_dropped_when_there_is_no_pump(): void
    {
        // اتكتب سعر مضخة بالغلط من غير ما يعلّم على "فيه مضخة": ميتحسبش على العميل
        $this->post('/trips', $this->tripData(['pump_price' => '1500']));

        $trip = Trip::sole();
        $this->assertFalse($trip->has_pump);
        $this->assertNull($trip->pump_price);
    }

    public function test_removing_pump_on_edit_clears_its_price(): void
    {
        $trip = Trip::factory()->for($this->project)->withPump('1500.00')->create();

        $this->put("/trips/{$trip->id}", $this->tripData(['order_number' => $trip->order_number]));

        $this->assertNull($trip->fresh()->pump_price);
    }

    public function test_order_number_cannot_be_repeated(): void
    {
        Trip::factory()->create(['order_number' => '1001']);

        $this->post('/trips', $this->tripData(['order_number' => '1001']))
            ->assertSessionHasErrors('order_number');
    }

    public function test_quantity_must_be_more_than_zero(): void
    {
        $this->post('/trips', $this->tripData(['quantity' => '0']))
            ->assertSessionHasErrors('quantity');
    }

    public function test_pricing_link_returns_price_and_pump_suggestion(): void
    {
        PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id, 'price' => '980.00']);
        Trip::factory()->for($this->project)->withPump('1700.00')->create();

        $this->getJson("/trips/pricing?project_id={$this->project->id}&mix_type_id={$this->mix->id}")
            ->assertOk()
            ->assertExactJson([
                'price' => '980.00',
                'source' => 'سعر خاص بالعميل',
                'suggested_pump_price' => '1700.00',
            ]);
    }

    public function test_create_form_shows_only_active_trucks_and_drivers(): void
    {
        Truck::factory()->create(['plate_number' => 'عربية شغالة']);
        Truck::factory()->inactive()->create(['plate_number' => 'عربية واقفة']);
        Driver::factory()->create(['name' => 'سواق شغال']);
        Driver::factory()->inactive()->create(['name' => 'سواق ساب الشغل']);

        $this->get('/trips/create')
            ->assertOk()
            ->assertSee('عربية شغالة')
            ->assertDontSee('عربية واقفة')
            ->assertSee('سواق شغال')
            ->assertDontSee('سواق ساب الشغل');
    }

    public function test_edit_form_still_shows_inactive_truck_of_the_trip(): void
    {
        // عربية اتوقفت بعد النقلة: لازم تفضل ظاهرة في تعديل النقلة دي، وإلا الفورم هيضيّعها
        $truck = Truck::factory()->inactive()->create(['plate_number' => 'عربية قديمة']);
        $trip = Trip::factory()->create(['truck_id' => $truck->id]);

        $this->get("/trips/{$trip->id}/edit")->assertOk()->assertSee('عربية قديمة');
    }

    public function test_owner_can_see_trips_list(): void
    {
        Trip::factory()->for($this->project)->create(['order_number' => '5555']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/trips')
            ->assertOk()
            ->assertSee('5555')
            ->assertSee($this->project->name)
            ->assertDontSee('نقلة جديدة'); // المالك ميشوفش زرار الإضافة
    }

    public function test_stopped_truck_is_refused_for_new_trips_but_kept_on_its_old_trip(): void
    {
        $truck = Truck::factory()->create();
        $this->post('/trips', $this->tripData(['truck_id' => $truck->id]))->assertSessionHasNoErrors();
        $truck->update(['is_active' => false]);

        // نقلة جديدة على عربية موقوفة: مرفوضة
        $this->post('/trips', $this->tripData(['order_number' => '1002', 'truck_id' => $truck->id]))->assertSessionHasErrors('truck_id');
        // تعديل نقلتها القديمة: عادي
        $this->put('/trips/'.Trip::sole()->id, $this->tripData(['truck_id' => $truck->id, 'quantity' => '9']))->assertSessionHasNoErrors();
    }
}
