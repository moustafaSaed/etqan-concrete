<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FuelFill;
use App\Models\MixType;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Support\CashLedger;
use App\Support\SupplierStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات المرحلة الرابعة (الخطوة 1): سعة العربية، تموين السولار، ربط المصروف بعربية
class FuelAndTrucksTest extends TestCase
{
    use RefreshDatabase;

    private Truck $truck;

    protected function setUp(): void
    {
        parent::setUp();
        $this->truck = Truck::factory()->create();
        $this->actingAs(User::factory()->create());
    }

    private function fillData(array $overrides = []): array
    {
        return array_merge([
            'fill_date' => '2026-12-16',
            'truck_id' => $this->truck->id,
            'liters' => '120.5',
            'price_per_liter' => '15.25',
            'paid_by' => 'cash',
            'cash_account_id' => CashAccount::first()->id,
        ], $overrides);
    }

    public function test_truck_capacity_and_notes_are_saved(): void
    {
        $this->put("/trucks/{$this->truck->id}", ['plate_number' => $this->truck->plate_number, 'capacity_m3' => '9', 'notes' => 'جديدة', 'is_active' => '1'])
            ->assertRedirect('/trucks');

        $this->assertSame('9.00', $this->truck->fresh()->capacity_m3);
        $this->assertSame('جديدة', $this->truck->fresh()->notes);
    }

    public function test_cash_fuel_total_is_exact_and_comes_out_of_the_cash_box(): void
    {
        $box = CashAccount::first();

        $this->post('/fuel-fills', $this->fillData())->assertRedirect('/fuel-fills');

        // 120.5 × 15.25 = 1837.625 ← 1837.63
        $fill = FuelFill::sole();
        $this->assertSame('1837.63', $fill->total);
        $this->assertNull($fill->supplier_id);
        $this->assertSame('-1837.63', CashLedger::balance($box->fresh()));
        $this->assertSame('-1837.63', CashLedger::allBalances()[$box->id]);
        $this->assertSame('سولار', CashLedger::for($box->fresh())['entries'][0]['kind']->label());
    }

    public function test_credit_fuel_goes_to_the_supplier_not_the_cash_box(): void
    {
        $station = Supplier::factory()->create(['name' => 'بنزينة الطريق']);
        $box = CashAccount::first();

        // حتى لو الفورم بعت خزنة، الآجل بيشيلها
        $this->post('/fuel-fills', $this->fillData(['paid_by' => 'credit', 'supplier_id' => $station->id]))->assertRedirect();

        $fill = FuelFill::sole();
        $this->assertNull($fill->cash_account_id);
        $this->assertSame('0.00', CashLedger::balance($box->fresh()));
        $this->assertSame('1837.63', SupplierStatement::balance($station));
        $this->assertSame('1837.63', SupplierStatement::allBalances()[$station->id]);
        $this->assertSame('سولار', SupplierStatement::for($station)['entries'][0]['kind']->label());

        // كشف المورد بيفتح ومعاه رابط تعديل التموين
        $this->get("/suppliers/{$station->id}")->assertOk()->assertSee("/fuel-fills/{$fill->id}/edit");
    }

    public function test_switching_from_credit_to_cash_on_edit(): void
    {
        $station = Supplier::factory()->create();
        $fill = FuelFill::factory()->onCredit($station)->create(['truck_id' => $this->truck->id]);

        $this->put("/fuel-fills/{$fill->id}", $this->fillData(['supplier_id' => $station->id]))->assertRedirect();

        $this->assertNull($fill->fresh()->supplier_id);
        $this->assertSame('0.00', SupplierStatement::balance($station));
    }

    public function test_fuel_validation(): void
    {
        $this->post('/fuel-fills', ['paid_by' => 'credit', 'liters' => '0'])
            ->assertSessionHasErrors(['fill_date', 'truck_id', 'liters', 'price_per_liter', 'supplier_id']);
        $this->post('/fuel-fills', $this->fillData(['cash_account_id' => '']))->assertSessionHasErrors(['cash_account_id']);
        $this->post('/fuel-fills', $this->fillData(['paid_by' => 'gift']))->assertSessionHasErrors(['paid_by']);
        $this->post('/fuel-fills', $this->fillData(['price_per_liter' => '0']))->assertSessionHasErrors(['price_per_liter']);
    }

    public function test_inactive_truck_is_not_preselected_and_has_no_fuel_button(): void
    {
        $this->truck->update(['is_active' => false]);

        $this->get("/fuel-fills/create?truck_id={$this->truck->id}")->assertOk()->assertViewHas('fill', fn ($fill) => $fill->truck_id === null);
        $this->get("/trucks/{$this->truck->id}")->assertOk()->assertDontSee('+ تموين سولار');
    }

    public function test_fuel_list_totals_and_create_form_suggests_last_price(): void
    {
        FuelFill::factory()->create(['liters' => '0.10', 'total' => '0.10', 'price_per_liter' => '14.00', 'fill_date' => '2026-12-01']);
        FuelFill::factory()->create(['liters' => '0.20', 'total' => '0.20', 'price_per_liter' => '16.50', 'fill_date' => '2026-12-02']);

        $this->get('/fuel-fills')->assertOk()->assertViewHas('totalLiters', '0.30')->assertViewHas('totalCost', '0.30');
        $this->get('/fuel-fills/create')->assertOk()->assertSee('value="16.50"', false);
    }

    public function test_trip_operating_hours_and_expense_truck_are_saved(): void
    {
        $category = ExpenseCategory::factory()->create();
        $this->post('/expenses', [
            'expense_date' => '2026-12-16', 'expense_category_id' => $category->id, 'cash_account_id' => CashAccount::first()->id,
            'truck_id' => $this->truck->id, 'amount' => '800', 'description' => 'تغيير كاوتش',
        ])->assertRedirect('/expenses');
        $this->assertSame($this->truck->id, Expense::sole()->truck_id);
        $this->get('/expenses')->assertSee($this->truck->label());

        $this->post('/trips', [
            'order_number' => '77', 'trip_date' => '2026-12-16', 'project_id' => Project::factory()->create()->id,
            'mix_type_id' => MixType::factory()->create()->id, 'quantity' => '9', 'truck_id' => $this->truck->id,
            'driver_id' => Driver::factory()->create()->id, 'operating_hours' => '2.5',
        ])->assertRedirect('/trips');
        $this->assertSame('2.50', Trip::sole()->operating_hours);

        $this->post('/trips', ['operating_hours' => '30'])->assertSessionHasErrors(['operating_hours']);
    }

    public function test_owner_cannot_add_fuel(): void
    {
        FuelFill::factory()->create();
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/fuel-fills')->assertOk();
        $this->get('/fuel-fills/create')->assertForbidden();
        $this->post('/fuel-fills', [])->assertForbidden();
        $this->put('/fuel-fills/1', [])->assertForbidden();
    }
}
