<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// بنتأكد إن القايمة الجانبية بتظهر صح لكل صلاحية، وإن المجموعة الصح بتفتح لوحدها
class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_sees_the_new_trip_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('+ نقلة جديدة')
            ->assertSee(route('trips.create'), false);
    }

    public function test_owner_does_not_see_the_new_trip_button(): void
    {
        // المالك بيشوف بس، فمينفعش يظهرله زرار إضافة
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('+ نقلة جديدة')
            ->assertSee(route('reports.debts'), false);
    }

    public function test_group_of_current_page_is_open_and_its_link_is_marked(): void
    {
        // في صفحة النقلات: مجموعة المبيعات بس اللي مفتوحة، ورابط النقلات عليه aria-current
        $html = $this->actingAs(User::factory()->create())
            ->get(route('trips.index'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, preg_match_all('#<details class="sidebar-group"\s+open#', $html));
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('trips.index'), '#').'"[^>]*\s+aria-current="page"#', $html);
    }
}
