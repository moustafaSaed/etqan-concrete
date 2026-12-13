<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشات العربيات والسواقين
class TruckAndDriverTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_can_add_and_deactivate_a_truck(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/trucks', ['plate_number' => 'ن ص ر 456', 'code' => 'خلاط 3', 'is_active' => '1'])
            ->assertRedirect('/trucks');
        $truck = Truck::sole();
        $this->assertTrue($truck->is_active);
        $this->assertSame('خلاط 3 (ن ص ر 456)', $truck->label());

        // من غير is_active = اتوقفت
        $this->put("/trucks/{$truck->id}", ['plate_number' => 'ن ص ر 456']);
        $this->assertFalse($truck->fresh()->is_active);
    }

    public function test_plate_number_is_unique(): void
    {
        Truck::factory()->create(['plate_number' => 'أ ب 1']);

        $this->actingAs(User::factory()->create())
            ->post('/trucks', ['plate_number' => 'أ ب 1'])
            ->assertSessionHasErrors('plate_number');
    }

    public function test_data_entry_can_add_and_edit_a_driver(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/drivers', ['name' => 'محمود', 'phone' => '01012345678', 'is_active' => '1'])
            ->assertRedirect('/drivers');
        $driver = Driver::sole();

        $this->put("/drivers/{$driver->id}", ['name' => 'محمود علي', 'is_active' => '1']);
        $this->assertSame('محمود علي', $driver->fresh()->name);
    }

    public function test_owner_can_see_trucks_and_drivers(): void
    {
        Truck::factory()->create(['plate_number' => 'لوحة للمالك']);
        Driver::factory()->create(['name' => 'سواق للمالك']);

        $this->actingAs(User::factory()->owner()->create());
        $this->get('/trucks')->assertOk()->assertSee('لوحة للمالك');
        $this->get('/drivers')->assertOk()->assertSee('سواق للمالك');
    }
}
