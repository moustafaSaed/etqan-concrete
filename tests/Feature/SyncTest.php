<?php

namespace Tests\Feature;

use App\Enums\SyncStatus;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Plant;
use App\Models\PriceList;
use App\Models\SyncCursor;
use App\Models\SyncedRecord;
use App\Models\SyncRun;
use App\Models\Trip;
use App\Models\User;
use App\Support\Sync\SyncPusher;
use App\Support\Sync\SyncSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// تيستات المزامنة: الإرسال من المحطة، والاستقبال على السيرفر، والاتنين مع بعض
class SyncTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://central.test';

    private const TOKEN = 'plant-secret-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['etqan.mode' => 'plant', 'etqan.sync_url' => self::URL, 'etqan.sync_token' => self::TOKEN]);
    }

    // محطة على "السيرفر" بنفس المفتاح اللي المحطة بتبعته
    private function plant(array $attributes = []): Plant
    {
        return Plant::create($attributes + ['name' => 'محطة القاهرة', 'code' => 'cairo-1', 'token_hash' => Plant::hashToken(self::TOKEN)]);
    }

    // بنزيّف السيرفر: كل طلب بيرجّع ok، وبنحفظ الطلبات عشان نفحصها
    private function fakeServer(): void
    {
        Http::fake([self::URL.'/*' => Http::response(['ok' => true])]);
    }

    // الطلبات اللي راحت على push، مجمّعة: [الجدول => [أرقام السطور]]
    private function pushedIds(): array
    {
        $pushed = [];
        foreach (Http::recorded() as [$request]) {
            if (str_ends_with($request->url(), '/api/sync/push')) {
                foreach ($request['rows'] as $row) {
                    $pushed[$request['table']][] = $row['id'];
                }
            }
        }

        return $pushed;
    }

    // ===== جهاز المحطة: الإرسال =====

    public function test_first_sync_sends_all_rows_ids_and_summary(): void
    {
        $this->fakeServer();
        $trip = Trip::factory()->create();

        $run = SyncPusher::run();

        $this->assertSame(SyncStatus::Success, $run->status);
        $pushed = $this->pushedIds();
        $this->assertSame([$trip->id], $pushed['trips']);
        $this->assertSame([$trip->project->customer_id], $pushed['customers']);
        // المستخدمين (كلمات السر) مش بيتبعتوا أبدًا
        $this->assertArrayNotHasKey('users', $pushed);

        // الطلب الأخير: أرقام كل السطور + الملخص، وبالمفتاح
        Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/api/sync/finish')
            && $request['ids']['trips'] === [$trip->id]
            && $request['summary']['today']['trips'] === 1
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN));

        // اتحفظ آخر وقت للجداول اللي فيها بيانات
        $this->assertNotNull(SyncCursor::where('table_name', 'trips')->value('last_updated_at'));
        $this->assertSame($run->rows_sent, array_sum(array_map('count', $pushed)));
    }

    public function test_next_sync_sends_only_changed_rows(): void
    {
        $this->fakeServer();
        $old = Customer::factory()->create();
        $changed = Customer::factory()->create();
        $this->travel(1)->minutes();
        SyncPusher::run();

        // بعد ساعة: عميل واحد بس اتعدّل
        $this->travel(1)->hours();
        $changed->update(['name' => 'اسم جديد']);
        Http::fake([self::URL.'/*' => Http::response(['ok' => true])]);
        SyncPusher::run();

        $pushed = $this->pushedIds();
        $this->assertSame([$changed->id], $pushed['customers']);
        $this->assertNotContains($old->id, $pushed['customers']);
    }

    public function test_full_option_resends_everything(): void
    {
        $this->fakeServer();
        $customers = Customer::factory()->count(2)->create();
        SyncPusher::run();

        $this->travel(1)->hours();
        Http::fake([self::URL.'/*' => Http::response(['ok' => true])]);
        $this->artisan('etqan:sync', ['--full' => true])->assertSuccessful();

        $this->assertEqualsCanonicalizing($customers->pluck('id')->all(), $this->pushedIds()['customers']);
    }

    public function test_offline_sync_fails_without_moving_cursors(): void
    {
        Customer::factory()->create();
        // مفيش نت: أي طلب بيرمي ConnectionException
        Http::fake(fn () => throw new ConnectionException('no network'));

        $run = SyncPusher::run();

        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('مفيش اتصال', $run->error);
        $this->assertSame(0, SyncCursor::count());
    }

    public function test_server_rejecting_token_fails_with_hint(): void
    {
        Customer::factory()->create();
        Http::fake([self::URL.'/*' => Http::response(['message' => 'x'], 401)]);

        $run = SyncPusher::run();

        $this->assertSame(SyncStatus::Failed, $run->status);
        $this->assertStringContainsString('401', $run->error);
        $this->assertSame(0, SyncCursor::count());
    }

    public function test_sync_without_settings_does_nothing(): void
    {
        Http::fake();
        config(['etqan.sync_url' => null]);

        $run = SyncPusher::run();

        $this->assertSame(SyncStatus::Failed, $run->status);
        Http::assertNothingSent();
        $this->artisan('etqan:sync')->assertFailed();
    }

    public function test_summary_numbers_match_plant_reports(): void
    {
        $trip = Trip::factory()->withPump('500')->create(['total' => '8000.00']);
        Trip::factory()->create(['trip_date' => today()->subMonths(2), 'total' => '1000.00', 'project_id' => $trip->project_id]);
        Payment::factory()->create(['customer_id' => $trip->project->customer_id, 'amount' => '2000', 'payment_date' => today(), 'cash_account_id' => CashAccount::first()->id]);

        $summary = SyncSummary::build();

        $this->assertSame(1, $summary['today']['trips']);
        // 8000 + مضخة 500
        $this->assertSame('8500.00', $summary['today']['sales']);
        $this->assertSame('2000.00', $summary['today']['payments']);
        // المديونية: 8500 + 1000 − 2000
        $this->assertSame('7500.00', $summary['customers']['debt']);
        $this->assertSame(1, $summary['customers']['debtors']);
        $this->assertSame('7500.00', $summary['customers']['top_debtors'][0]['balance']);
        // الدفعة الكاش دخلت الخزنة
        $this->assertSame('2000.00', $summary['cash']['total']);
    }

    // ===== جهاز المحطة: صفحة المزامنة =====

    public function test_owner_sees_sync_page_but_cannot_trigger_sync(): void
    {
        SyncRun::create(['started_at' => now(), 'finished_at' => now(), 'status' => SyncStatus::Failed, 'error' => 'مفيش اتصال بالسيرفر']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/sync')->assertOk()->assertSee('central.test')->assertSee('مفيش اتصال بالسيرفر')->assertDontSee('زامن دلوقتي');
        $this->post('/sync')->assertForbidden();
    }

    public function test_data_entry_can_sync_now(): void
    {
        $this->fakeServer();
        Customer::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/sync')->assertSee('زامن دلوقتي');
        $this->from('/sync')->post('/sync')->assertRedirect('/sync')->assertSessionHas('success');
        $this->assertSame(SyncStatus::Success, SyncRun::latest('id')->first()->status);
    }

    public function test_sync_page_explains_setup_when_not_configured(): void
    {
        config(['etqan.sync_url' => null]);
        $this->actingAs(User::factory()->create());

        $this->get('/sync')->assertOk()->assertSee('المزامنة مقفولة')->assertDontSee('زامن دلوقتي');
    }

    // ===== السيرفر المركزي: الاستقبال =====

    public function test_api_is_hidden_on_plant_devices(): void
    {
        $this->plant();
        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => []])->assertNotFound();
    }

    public function test_api_rejects_wrong_or_inactive_token(): void
    {
        config(['etqan.mode' => 'central']);
        $plant = $this->plant();

        $this->withToken('wrong')->postJson('/api/sync/push', ['table' => 'customers', 'rows' => []])->assertUnauthorized();
        $this->postJson('/api/sync/push', ['table' => 'customers', 'rows' => []])->assertUnauthorized();

        $plant->update(['is_active' => false]);
        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => []])->assertForbidden();
    }

    public function test_api_stores_and_overwrites_rows_per_plant(): void
    {
        config(['etqan.mode' => 'central']);
        $plant = $this->plant();
        // محطة تانية عندها عميل بنفس الرقم: لازم ميتلخبطوش
        $other = Plant::create(['name' => 'تانية', 'code' => 'giza', 'token_hash' => Plant::hashToken('other')]);
        SyncedRecord::create(['plant_id' => $other->id, 'table_name' => 'customers', 'record_id' => 1, 'data' => ['name' => 'عميل الجيزة']]);

        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => [['id' => 1, 'name' => 'أحمد']]])
            ->assertOk()->assertJson(['received' => 1]);
        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => [['id' => 1, 'name' => 'أحمد علي']]])->assertOk();

        $this->assertSame(1, $plant->records()->count());
        $this->assertSame('أحمد علي', $plant->records()->first()->data['name']);
        $this->assertSame('عميل الجيزة', $other->records()->first()->data['name']);
    }

    public function test_api_rejects_unknown_tables_and_rows_without_id(): void
    {
        config(['etqan.mode' => 'central']);
        $this->plant();

        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'users', 'rows' => [['id' => 1]]])->assertUnprocessable();
        $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => [['name' => 'x']]])->assertUnprocessable();
        $this->withToken(self::TOKEN)->postJson('/api/sync/finish', ['ids' => ['customers' => ['abc']], 'summary' => ['a' => 1]])->assertUnprocessable();
        $this->assertSame(0, SyncedRecord::count());
    }

    public function test_finish_removes_deleted_rows_and_saves_summary(): void
    {
        config(['etqan.mode' => 'central']);
        $plant = $this->plant();
        foreach ([1, 2, 3] as $id) {
            SyncedRecord::create(['plant_id' => $plant->id, 'table_name' => 'invoices', 'record_id' => $id, 'data' => ['id' => $id]]);
        }

        // الفاتورة 2 اتلغت في المحطة
        $this->withToken(self::TOKEN)->postJson('/api/sync/finish', ['ids' => ['invoices' => [1, 3]], 'summary' => ['today' => ['trips' => 4]]])
            ->assertOk()->assertJson(['deleted' => 1]);

        $this->assertEqualsCanonicalizing([1, 3], $plant->records()->pluck('record_id')->all());
        $plant->refresh();
        $this->assertSame(4, $plant->summary['today']['trips']);
        $this->assertNotNull($plant->last_synced_at);
    }

    public function test_sync_requests_do_not_block_login_from_same_network(): void
    {
        config(['etqan.mode' => 'central']);
        $this->plant();
        // مزامنة فيها طلبات كتير من نفس الجهاز
        for ($i = 0; $i < 10; $i++) {
            $this->withToken(self::TOKEN)->postJson('/api/sync/push', ['table' => 'customers', 'rows' => []])->assertOk();
        }

        // الدخول ليه عداد لوحده (5 في الدقيقة) فلسه شغال
        $this->post('/login', ['username' => 'x', 'password' => 'y'])->assertStatus(302);
    }

    public function test_plant_create_command_prints_a_working_token(): void
    {
        config(['etqan.mode' => 'central']);

        $this->artisan('etqan:plant-create', ['name' => 'محطة 6 أكتوبر', 'code' => 'October 6'])
            ->expectsOutputToContain('ETQAN_SYNC_TOKEN=')
            ->assertSuccessful();

        $plant = Plant::firstWhere('code', 'october-6');
        $this->assertNotNull($plant);
        // نفس الكود تاني من غير --rotate مرفوض
        $this->artisan('etqan:plant-create', ['name' => 'x', 'code' => 'october-6'])->assertFailed();
    }

    // ===== الاتنين مع بعض: المحطة بتبعت والسيرفر بيستقبل (نفس قاعدة البيانات في التيست) =====

    public function test_plant_to_central_end_to_end(): void
    {
        $plant = $this->plant();
        $trip = Trip::factory()->create();
        $priceList = PriceList::factory()->create();

        // بدل النت: أي طلب من المحطة بيروح للـ API بتاعنا في وضع السيرفر
        Http::fake(function (HttpRequest $request) {
            config(['etqan.mode' => 'central']);
            $response = $this->withToken(self::TOKEN)->postJson(parse_url($request->url(), PHP_URL_PATH), $request->data());
            config(['etqan.mode' => 'plant']);

            return Http::response($response->json(), $response->status());
        });

        $this->assertSame(SyncStatus::Success, SyncPusher::run()->status);
        $this->assertSame($trip->order_number, $plant->records()->where('table_name', 'trips')->first()->data['order_number']);
        $this->assertSame(1, $plant->records()->where('table_name', 'price_lists')->count());

        // السعر الخاص اتمسح في المحطة ← يتمسح من السيرفر في المزامنة الجاية
        $priceList->delete();
        $this->assertSame(SyncStatus::Success, SyncPusher::run()->status);
        $this->assertSame(0, $plant->records()->where('table_name', 'price_lists')->count());
        $this->assertSame(1, $plant->fresh()->summary['today']['trips']);
    }
}
