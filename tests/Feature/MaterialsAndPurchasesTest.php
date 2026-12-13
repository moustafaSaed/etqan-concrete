<?php

namespace Tests\Feature;

use App\Enums\MaterialUnit;
use App\Models\Material;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات الخامات والموردين والمشتريات
class MaterialsAndPurchasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_can_add_and_deactivate_a_material(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/materials', ['name' => 'أسمنت', 'unit' => 'ton', 'opening_stock' => '12.350', 'reorder_level' => '5', 'is_active' => '1'])
            ->assertRedirect('/materials');
        $cement = Material::sole();
        $this->assertSame(MaterialUnit::Ton, $cement->unit);
        $this->assertSame('12.350', $cement->opening_stock);
        $this->assertSame('5.000', $cement->reorder_level);

        // من غير is_active = اتوقفت
        $this->put("/materials/{$cement->id}", ['name' => 'أسمنت', 'unit' => 'ton', 'opening_stock' => '12.350', 'reorder_level' => '']);
        $this->assertFalse($cement->fresh()->is_active);
        $this->assertNull($cement->fresh()->reorder_level);
    }

    public function test_material_validation(): void
    {
        Material::factory()->create(['name' => 'رمل']);

        $this->actingAs(User::factory()->create())
            ->post('/materials', ['name' => 'رمل', 'unit' => 'box', 'opening_stock' => '-1'])
            ->assertSessionHasErrors(['name', 'unit', 'opening_stock']);
    }

    public function test_data_entry_can_add_and_edit_a_supplier(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/suppliers', ['name' => 'مصنع أسمنت السويس', 'phone' => '0100', 'opening_balance' => '50000', 'is_active' => '1'])
            ->assertRedirect('/suppliers');
        $supplier = Supplier::sole();
        $this->assertSame('50000.00', $supplier->opening_balance);

        $this->put("/suppliers/{$supplier->id}", ['name' => 'أسمنت السويس', 'opening_balance' => '0', 'is_active' => '1']);
        $this->assertSame('أسمنت السويس', $supplier->fresh()->name);

        $this->get('/suppliers?q=السويس')->assertSee('أسمنت السويس');
    }

    public function test_purchase_total_is_quantity_times_price_exactly(): void
    {
        $supplier = Supplier::factory()->create();
        $cement = Material::factory()->create();
        $this->actingAs(User::factory()->create());

        // 2.5 × 1234.55 = 3086.375 ← بتتقرّب 3086.38
        $this->post('/purchases', [
            'purchase_date' => '2026-12-15',
            'supplier_id' => $supplier->id,
            'material_id' => $cement->id,
            'quantity' => '2.5',
            'unit_price' => '1234.55',
            'reference' => 'ف-100',
            // حتى لو حد بعت إجمالي غلط، البرنامج بيحسبه بنفسه
            'total' => '1',
        ])->assertRedirect('/purchases');

        $purchase = Purchase::sole();
        $this->assertSame('2.500', $purchase->quantity);
        $this->assertSame('3086.38', $purchase->total);

        // التعديل بيعيد حساب الإجمالي
        $this->put("/purchases/{$purchase->id}", [
            'purchase_date' => '2026-12-15',
            'supplier_id' => $supplier->id,
            'material_id' => $cement->id,
            'quantity' => '3',
            'unit_price' => '0.10',
        ]);
        $this->assertSame('0.30', $purchase->fresh()->total);
    }

    public function test_purchase_validation_and_inactive_supplier(): void
    {
        $inactive = Supplier::factory()->create(['is_active' => false]);
        $material = Material::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/purchases', ['supplier_id' => $inactive->id, 'material_id' => $material->id, 'quantity' => '0'])
            ->assertSessionHasErrors(['purchase_date', 'supplier_id', 'quantity', 'unit_price']);
    }

    public function test_purchase_total_too_big_for_the_column_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/purchases', [
                'purchase_date' => '2026-12-15', 'supplier_id' => Supplier::factory()->create()->id,
                'material_id' => Material::factory()->create()->id, 'quantity' => '100000', 'unit_price' => '200000',
            ])->assertSessionHasErrors(['quantity']);

        $this->assertSame(0, Purchase::count());
    }

    public function test_purchases_list_filters_and_totals_exactly(): void
    {
        $sand = Material::factory()->create(['name' => 'رمل', 'unit' => MaterialUnit::CubicMeter]);
        $cement = Material::factory()->create(['name' => 'أسمنت']);
        // 0.10 + 0.20 بالـ float = 0.30000000000000004، فبنتأكد إن الإجمالي مظبوط
        Purchase::factory()->create(['material_id' => $sand->id, 'quantity' => '1.100', 'total' => '0.10', 'purchase_date' => '2026-12-01']);
        Purchase::factory()->create(['material_id' => $sand->id, 'quantity' => '2.200', 'total' => '0.20', 'purchase_date' => '2026-12-02']);
        Purchase::factory()->create(['material_id' => $cement->id, 'total' => '999.00', 'purchase_date' => '2026-12-02']);

        $this->actingAs(User::factory()->owner()->create());

        $this->get("/purchases?material_id={$sand->id}")
            ->assertOk()
            ->assertViewHas('total', '0.30')
            ->assertViewHas('quantity', '3.300');

        $this->get('/purchases?from=2026-12-02&to=2026-12-02')->assertViewHas('total', '999.20');
    }

    public function test_owner_can_view_but_not_add(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/materials')->assertOk();
        $this->get('/suppliers')->assertOk();
        $this->get('/purchases')->assertOk()->assertDontSee('شرا جديد');

        $this->post('/materials', ['name' => 'x'])->assertForbidden();
        $this->post('/suppliers', ['name' => 'x'])->assertForbidden();
        $this->post('/purchases', [])->assertForbidden();
        $this->get('/purchases/create')->assertForbidden();
    }
}
