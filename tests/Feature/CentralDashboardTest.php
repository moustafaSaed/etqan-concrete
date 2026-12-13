<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\SyncedRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات لوحة المالك على السيرفر المركزي
class CentralDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Plant $cairo;

    private Plant $giza;

    protected function setUp(): void
    {
        parent::setUp();
        config(['etqan.mode' => 'central']);
        $this->cairo = Plant::create(['name' => 'محطة القاهرة', 'code' => 'cairo', 'token_hash' => Plant::hashToken('a'), 'last_synced_at' => now(), 'summary' => $this->summary()]);
        $this->giza = Plant::create(['name' => 'محطة الجيزة', 'code' => 'giza', 'token_hash' => Plant::hashToken('b')]);
    }

    // ملخص بنفس شكل SyncSummary::build
    private function summary(): array
    {
        $period = ['trips' => 3, 'quantity' => '24.00', 'sales' => '24500.00', 'payments' => '10000.00'];

        return [
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'today' => $period,
            'month' => $period + ['from' => today()->startOfMonth()->format('Y-m-d'), 'expenses' => '1500.00'],
            'customers' => ['debt' => '87654.32', 'debtors' => 2, 'top_debtors' => [['name' => 'شركة النور', 'balance' => '50000.00']]],
            'suppliers_debt' => '12000.00',
            'suppliers_count' => 1,
            'cash' => ['total' => '-300.00', 'accounts' => [['name' => 'الخزنة الرئيسية', 'balance' => '-300.00']]],
            'low_stock' => [['name' => 'أسمنت', 'stock' => '2.500', 'unit' => 'طن']],
        ];
    }

    private function owner(Plant ...$plants): User
    {
        $user = User::factory()->owner()->create();
        $user->plants()->attach(collect($plants)->pluck('id'));

        return $user;
    }

    public function test_owner_sees_only_their_plants(): void
    {
        $this->actingAs($this->owner($this->cairo));

        $this->get('/central')->assertOk()
            ->assertSee('محطة القاهرة')->assertSee('87,654.32')
            ->assertDontSee('محطة الجيزة');
        $this->get('/central/plants/'.$this->giza->id)->assertNotFound();
    }

    public function test_plant_page_shows_summary_and_recent_trips(): void
    {
        foreach ([
            ['customers', 7, ['id' => 7, 'name' => 'شركة النور']],
            ['projects', 3, ['id' => 3, 'customer_id' => 7, 'name' => 'برج الأمل']],
            ['mix_types', 1, ['id' => 1, 'name' => 'خلطة 350']],
            ['trips', 10, ['id' => 10, 'trip_date' => '2026-12-01 00:00:00', 'order_number' => 'A-100', 'project_id' => 3, 'mix_type_id' => 1, 'quantity' => '8.00', 'total' => '8000.00', 'pump_price' => '500.00']],
            ['trips', 11, ['id' => 11, 'trip_date' => '2026-12-05 00:00:00', 'order_number' => 'A-101', 'project_id' => 3, 'mix_type_id' => 1, 'quantity' => '6.00', 'total' => '6000.00', 'pump_price' => null]],
        ] as [$table, $id, $data]) {
            SyncedRecord::create(['plant_id' => $this->cairo->id, 'table_name' => $table, 'record_id' => $id, 'data' => $data]);
        }
        $this->actingAs($this->owner($this->cairo));

        $this->get('/central/plants/'.$this->cairo->id)->assertOk()
            ->assertSee('24,500.00')->assertSee('1,500.00')->assertSee('12,000.00')
            ->assertSee('شركة النور')->assertSee('أسمنت')
            // الأحدث الأول، وبالأسماء مش الأرقام
            ->assertSeeInOrder(['A-101', 'A-100'])->assertSee('برج الأمل')->assertSee('خلطة 350');
    }

    public function test_plant_without_data_shows_stale_warning(): void
    {
        $this->actingAs($this->owner($this->giza));

        $this->get('/central/plants/'.$this->giza->id)->assertOk()
            ->assertSee('لسه مبعتتش أرقام')->assertSee('الأرقام ممكن تكون قديمة');
    }

    public function test_yesterdays_summary_is_not_shown_as_today(): void
    {
        // آخر مزامنة امبارح 11:50 بالليل (أقل من يوم، فمش "متأخرة")
        $this->travelTo(today()->setTime(9, 0));
        $this->cairo->update([
            'last_synced_at' => today()->subDay()->setTime(23, 50),
            'summary' => ['generated_at' => today()->subDay()->format('Y-m-d').' 23:50:00'] + $this->summary(),
        ]);
        $this->actingAs($this->owner($this->cairo));

        // مبيعات "النهارده" = — (أرقام امبارح مش بتتعرض على إنها النهارده)، ومبيعات الشهر عادي (نفس الشهر)
        $this->get('/central')->assertOk()->assertSee('<td class="p-3">—</td>', false);
        $this->get('/central/plants/'.$this->cairo->id)->assertOk()
            ->assertSee('يوم '.today()->subDay()->format('Y-m-d'))
            ->assertDontSee('>النهارده<', false);
    }

    public function test_incomplete_summary_from_other_version_does_not_break_page(): void
    {
        // محطة بنسخة قديمة بعتت جزء من الملخص بس
        $this->cairo->update(['summary' => ['generated_at' => now()->format('Y-m-d H:i:s'), 'today' => ['trips' => 2]]]);
        $this->actingAs($this->owner($this->cairo));

        $this->get('/central')->assertOk();
        $this->get('/central/plants/'.$this->cairo->id)->assertOk()->assertSee('كل الخامات تمام');
    }

    public function test_old_sync_is_flagged_as_stale(): void
    {
        $this->cairo->update(['last_synced_at' => now()->subDays(2)]);
        $this->assertTrue($this->cairo->isStale());
        $this->cairo->update(['last_synced_at' => now()->subHour()]);
        $this->assertFalse($this->cairo->isStale());
    }

    public function test_plant_pages_redirect_to_central_dashboard_on_server(): void
    {
        $this->actingAs($this->owner($this->cairo));

        $this->get('/')->assertRedirect('/central');
        $this->get('/trips')->assertRedirect('/central');
        // أي إضافة أو تعديل من صفحات المحطة مقفول على السيرفر
        $this->actingAs(User::factory()->create())->post('/customers', ['name' => 'x'])->assertNotFound();
    }

    public function test_central_pages_are_hidden_on_plant_devices(): void
    {
        config(['etqan.mode' => 'plant']);
        $this->actingAs($this->owner($this->cairo));

        $this->get('/central')->assertNotFound();
    }

    public function test_guests_must_log_in(): void
    {
        $this->get('/central')->assertRedirect('/login');
    }

    public function test_central_user_command_creates_owner_linked_to_plants(): void
    {
        // الكود بيتحوّل بنفس طريقة etqan:plant-create (Cairo ← cairo)
        $this->artisan('etqan:central-user', ['username' => 'ahmed', 'name' => 'أحمد', '--plant' => ['Cairo']])
            ->expectsQuestion('كلمة السر (8 حروف على الأقل)', 'secret-pass')
            ->assertSuccessful();

        $user = User::firstWhere('username', 'ahmed');
        $this->assertTrue($user->isOwner());
        $this->assertSame(['cairo'], $user->plants()->pluck('code')->all());

        // نفس المستخدم تاني: بيضيف محطات من غير ما يسأل على كلمة السر
        $this->artisan('etqan:central-user', ['username' => 'ahmed', 'name' => 'أحمد', '--all' => true])->assertSuccessful();
        $this->assertSame(2, $user->plants()->count());

        $this->artisan('etqan:central-user', ['username' => 'x', 'name' => 'x', '--plant' => ['nope']])->assertFailed();
    }
}
