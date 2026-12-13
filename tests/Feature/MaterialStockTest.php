<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Material;
use App\Models\MaterialConsumption;
use App\Models\MixMaterial;
use App\Models\MixType;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Support\MaterialStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات الوصفة والاستهلاك والمخزن
class MaterialStockTest extends TestCase
{
    use RefreshDatabase;

    private MixType $mix;

    private Material $cement;

    private Material $sand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mix = MixType::factory()->create(['name' => '350']);
        $this->cement = Material::factory()->create(['name' => 'أسمنت', 'opening_stock' => '100']);
        $this->sand = Material::factory()->create(['name' => 'رمل', 'opening_stock' => '50']);
        $this->actingAs(User::factory()->create());
    }

    // بيسجّل نقلة من الفورم (عشان الاستهلاك يتحسب زي الحقيقة)
    private function postTrip(string $quantity, string $order = '1'): Trip
    {
        $this->post('/trips', [
            'order_number' => $order,
            'trip_date' => '2026-12-15',
            'project_id' => Project::factory()->create()->id,
            'mix_type_id' => $this->mix->id,
            'quantity' => $quantity,
            'truck_id' => Truck::factory()->create()->id,
            'driver_id' => Driver::factory()->create()->id,
        ])->assertRedirect('/trips');

        return Trip::where('order_number', $order)->sole();
    }

    private function saveRecipe(array $quantities): void
    {
        $this->put("/mix-types/{$this->mix->id}/recipe", ['quantities' => $quantities])->assertRedirect('/mix-types');
    }

    public function test_recipe_is_saved_and_empty_lines_are_ignored(): void
    {
        $this->saveRecipe([$this->cement->id => '0.350', $this->sand->id => '']);

        $recipe = $this->mix->recipe()->get();
        $this->assertCount(1, $recipe);
        $this->assertSame('0.350', $recipe->first()->quantity_per_m3);

        // الصفحة بتفتح للمالك من غير زرار حفظ
        $this->actingAs(User::factory()->owner()->create())
            ->get("/mix-types/{$this->mix->id}/recipe")->assertOk()->assertDontSee('حفظ الوصفة');
        $this->put("/mix-types/{$this->mix->id}/recipe", ['quantities' => []])->assertForbidden();
    }

    public function test_trip_records_consumption_from_the_recipe(): void
    {
        $this->saveRecipe([$this->cement->id => '0.350', $this->sand->id => '0.4']);

        // 8.5 م³ × 0.350 = 2.975 طن أسمنت، و 8.5 × 0.4 = 3.400 م³ رمل
        $trip = $this->postTrip('8.5');

        $this->assertSame('2.975', $trip->consumptions()->where('material_id', $this->cement->id)->sole()->quantity);
        $this->assertSame('3.400', $trip->consumptions()->where('material_id', $this->sand->id)->sole()->quantity);
    }

    public function test_editing_trip_quantity_recalculates_but_recipe_change_does_not_touch_old_trips(): void
    {
        $this->saveRecipe([$this->cement->id => '0.300']);
        $trip = $this->postTrip('10');
        $this->assertSame('3.000', $trip->consumptions()->sole()->quantity);

        // الوصفة اتغيّرت: النقلة القديمة زي ما هي
        $this->saveRecipe([$this->cement->id => '0.400']);
        $this->assertSame('3.000', $trip->consumptions()->sole()->quantity);

        // تعديل حاجة تانية غير الكمية والخلطة (الملاحظات): برضه زي ما هي
        $data = ['order_number' => '1', 'trip_date' => '2026-12-15', 'project_id' => $trip->project_id, 'mix_type_id' => $this->mix->id,
            'quantity' => '10', 'truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id, 'notes' => 'تعديل'];
        $this->put("/trips/{$trip->id}", $data);
        $this->assertSame('3.000', $trip->consumptions()->sole()->quantity);

        // تعديل الكمية بس: الاستهلاك بيتظبط بنفس النسبة على الوصفة القديمة (0.300) مش الجديدة
        $this->put("/trips/{$trip->id}", ['quantity' => '10.5'] + $data);
        $this->assertSame('3.150', $trip->consumptions()->sole()->quantity);

        // تغيير الخلطة: بيتحسب من وصفة الخلطة الجديدة
        $other = MixType::factory()->create();
        MixMaterial::create(['mix_type_id' => $other->id, 'material_id' => $this->sand->id, 'quantity_per_m3' => '0.5']);
        $this->put("/trips/{$trip->id}", ['mix_type_id' => $other->id, 'quantity' => '10'] + $data);
        $consumption = $trip->consumptions()->sole();
        $this->assertSame($this->sand->id, $consumption->material_id);
        $this->assertSame('5.000', $consumption->quantity);
    }

    public function test_trip_saved_before_any_recipe_keeps_no_consumption_on_quantity_edit(): void
    {
        $trip = $this->postTrip('10');
        $this->saveRecipe([$this->cement->id => '0.300']);

        $this->put("/trips/{$trip->id}", ['order_number' => '1', 'trip_date' => '2026-12-15', 'project_id' => $trip->project_id,
            'mix_type_id' => $this->mix->id, 'quantity' => '12', 'truck_id' => $trip->truck_id, 'driver_id' => $trip->driver_id]);

        $this->assertSame(0, $trip->consumptions()->count());
    }

    public function test_stock_is_opening_plus_purchases_minus_consumption_plus_adjustments(): void
    {
        $this->saveRecipe([$this->cement->id => '0.350']);
        Purchase::factory()->create(['material_id' => $this->cement->id, 'quantity' => '20.125', 'purchase_date' => '2026-12-10']);
        $this->postTrip('8.5'); // − 2.975
        StockAdjustment::factory()->create(['material_id' => $this->cement->id, 'quantity' => '-0.150', 'adjustment_date' => '2026-12-20']);

        // 100 + 20.125 − 2.975 − 0.150 = 117.000
        $this->assertSame('117.000', MaterialStock::allStock()[$this->cement->id]);

        $card = MaterialStock::for($this->cement->fresh());
        $this->assertSame('117.000', $card['closing']);
        $this->assertSame('20.125', $card['purchased']);
        $this->assertSame('2.975', $card['consumed']);
        $this->assertSame('-0.150', $card['adjusted']);

        // فترة: رصيد أول الفترة شايل اللي قبلها
        $period = MaterialStock::for($this->cement->fresh(), '2026-12-15', '2026-12-31');
        $this->assertSame('120.125', $period['opening']);
        $this->assertCount(2, $period['entries']);
        $this->assertSame('117.000', $period['closing']);
    }

    public function test_consumption_is_grouped_per_day_on_the_card(): void
    {
        $this->saveRecipe([$this->sand->id => '1']);
        $this->postTrip('2', 'A');
        $this->postTrip('3', 'B');

        $card = MaterialStock::for($this->sand->fresh());
        $this->assertCount(1, $card['entries']);
        $this->assertSame('5.000', $card['entries'][0]['out']);
        $this->assertSame('2 نقلة', $card['entries'][0]['description']);
        $this->assertSame(2, MaterialConsumption::count());
    }

    public function test_stock_adjustment_screens_and_validation(): void
    {
        $this->post('/stock-adjustments', ['adjustment_date' => '2026-12-15', 'material_id' => $this->sand->id, 'quantity' => '0', 'reason' => ''])
            ->assertSessionHasErrors(['quantity', 'reason']);
        // "0.000" برضه صفر
        $this->post('/stock-adjustments', ['adjustment_date' => '2026-12-15', 'material_id' => $this->sand->id, 'quantity' => '0.000', 'reason' => 'x'])
            ->assertSessionHasErrors(['quantity']);

        $this->post('/stock-adjustments', ['adjustment_date' => '2026-12-15', 'material_id' => $this->sand->id, 'quantity' => '-2.5', 'reason' => 'هالك'])
            ->assertRedirect("/materials/{$this->sand->id}");
        $adjustment = StockAdjustment::sole();
        $this->assertSame('-2.500', $adjustment->quantity);

        $this->put("/stock-adjustments/{$adjustment->id}", ['adjustment_date' => '2026-12-15', 'material_id' => $this->sand->id, 'quantity' => '1', 'reason' => 'جرد']);
        $this->assertSame('51.000', MaterialStock::allStock()[$this->sand->id]);

        $this->get('/stock-adjustments')->assertOk()->assertSee('جرد');
    }

    public function test_low_stock_shows_on_dashboard_and_reports_render(): void
    {
        // الرصيد 100 بالظبط = حد الطلب: لازم يظهر
        $this->cement->update(['reorder_level' => '100']);
        $this->get('/')->assertOk()->assertSee('خامات محتاجة تتطلب')->assertSee('أسمنت');
        $this->assertCount(1, MaterialStock::lowStock());

        $this->actingAs(User::factory()->owner()->create());
        $this->get('/reports/stock')->assertOk()->assertSee('أسمنت');
        $this->get("/materials/{$this->cement->id}")->assertOk();
        $this->get('/materials')->assertOk();
        $this->get('/stock-adjustments/create')->assertForbidden();
    }
}
