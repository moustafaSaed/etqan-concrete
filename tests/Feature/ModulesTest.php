<?php

namespace Tests\Feature;

use App\Enums\FuelPaymentMethod;
use App\Models\CashAccount;
use App\Models\Truck;
use App\Models\User;
use App\Support\CashLedger;
use App\Support\MaterialStock;
use App\Support\Modules;
use App\Support\SupplierStatement;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

// بنتأكد إن كل موديول مستقل: كل الشاشات بتفتح بالبيانات التجريبية، وقفل أي موديول ميبوّظش الباقي
class ModulesTest extends TestCase
{
    use RefreshDatabase;

    // كل شاشة في البرنامج بتفتح لمدخل البيانات وللمالك، والمالك ممنوع من شاشات التعديل بس
    // التيست بيلفّ على كل الروابط لوحده، فأي شاشة جديدة بتدخل فيه من غير ما نكتبها
    public function test_every_page_opens_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);

        foreach ([User::factory()->create(), User::factory()->owner()->create()] as $user) {
            $this->actingAs($user);
            foreach ($this->pages() as $url => $route) {
                $editOnly = in_array('can:edit-data', $route->gatherMiddleware(), true);
                $expected = $editOnly && $user->isOwner() ? 403 : 200;
                $this->assertSame($expected, $this->get($url)->status(), "{$url} ({$user->role->value})");
            }
        }
    }

    // البيانات التجريبية بتتحسب من تاريخ النهارده، فبنجرّب أول ونص وآخر الشهر: ولا خزنة ولا خامة تبقى بالسالب
    #[TestWith(['2026-03-01'])]
    #[TestWith(['2026-08-15'])]
    #[TestWith(['2026-12-31'])]
    public function test_demo_data_is_realistic_on_any_day(string $today): void
    {
        $this->travelTo($today.' 12:00');
        $this->seed(DemoSeeder::class);

        foreach ([...CashLedger::allBalances(), ...MaterialStock::allStock()] as $balance) {
            $this->assertStringStartsNotWith('-', $balance);
        }
        // فيه خامة واحدة على الأقل ظاهرة في تنبيه النواقص
        $this->assertNotEmpty(MaterialStock::lowStock());
    }

    public function test_turning_a_module_off_hides_it_and_leaves_the_rest_working(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::factory()->create());
        $cash = CashLedger::allBalances();
        $suppliers = SupplierStatement::allBalances();

        foreach (['materials', 'fleet', 'payroll', 'sync'] as $off) {
            config(['modules.disabled' => [$off]]);

            // الروابط اللي المفروض تتقفل، والباقي
            [$closed, $open] = collect($this->pages())->partition(fn (RoutingRoute $route) => in_array("module:{$off}", $route->gatherMiddleware(), true));
            $this->assertNotEmpty($closed);
            foreach ($closed->keys() as $url) {
                $this->get($url)->assertNotFound();
            }
            foreach ($open->keys() as $url) {
                $html = $this->get($url)->assertOk()->getContent();
                // ومفيش أي صفحة لسه فيها رابط لشاشة مقفولة
                preg_match_all('/href="([^"]+)"/', $html, $links);
                foreach ($links[1] as $link) {
                    $this->assertFalse($this->belongsTo($off, html_entity_decode($link)), "{$url} فيها رابط لموديول مقفول ({$off}): {$link}");
                }
            }

            // الفلوس اللي خرجت قبل القفل لسه محسوبة
            $this->assertSame($cash, CashLedger::allBalances());
            $this->assertSame($suppliers, SupplierStatement::allBalances());
        }
    }

    public function test_core_modules_cannot_be_turned_off(): void
    {
        config(['modules.disabled' => ['sales', 'cash']]);

        $this->assertTrue(Modules::enabled('sales'));
        $this->actingAs(User::factory()->create())->get('/trips')->assertOk();
    }

    public function test_fuel_on_credit_needs_the_suppliers_module(): void
    {
        config(['modules.disabled' => ['materials']]);
        $this->actingAs(User::factory()->create());
        $fill = ['fill_date' => '2026-12-14', 'truck_id' => Truck::factory()->create()->id, 'liters' => '10', 'price_per_liter' => '17.5'];

        $this->post('/fuel-fills', $fill + ['paid_by' => FuelPaymentMethod::Credit->value])->assertSessionHasErrors('paid_by');
        $this->post('/fuel-fills', $fill + ['paid_by' => FuelPaymentMethod::Cash->value, 'cash_account_id' => CashAccount::value('id')])->assertSessionHasNoErrors();
    }

    // لو حد عمل كلاس مصدر جديد ونسي يكتبه في config/modules.php، فلوسه مش هتدخل في الرصيد. التيست ده بيفكّره
    public function test_every_ledger_source_is_registered(): void
    {
        foreach (['Cash' => 'cash_sources', 'Supplier' => 'supplier_sources'] as $folder => $type) {
            $files = array_map(fn ($path) => "App\\Support\\Ledger\\{$folder}\\".basename($path, '.php'), glob(app_path("Support/Ledger/{$folder}/*.php")));
            $registered = array_map(fn ($source) => $source::class, Modules::sources($type));
            $this->assertEqualsCanonicalizing($files, $registered);
        }
    }

    // كل صفحات المحطة (GET): [الرابط => الـ route]، وأي {customer} في الرابط بنحط مكانه آخر رقم في جدوله
    private function pages(): array
    {
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! in_array('mode:plant', $route->gatherMiddleware(), true)) {
                continue;
            }
            $url = preg_replace_callback('/\{(\w+)\}/', function ($match) {
                $table = str($match[1])->snake()->plural()->value();

                return DB::table($table === 'adjustments' ? 'account_adjustments' : $table)->max('id');
            }, $route->uri());
            $pages['/'.ltrim($url, '/')] = $route;
        }

        return $pages;
    }

    private function belongsTo(string $module, string $link): bool
    {
        $path = parse_url($link, PHP_URL_PATH) ?: '/';
        foreach (Route::getRoutes() as $route) {
            if (in_array("module:{$module}", $route->gatherMiddleware(), true) && preg_match($route->toSymfonyRoute()->compile()->getRegex(), $path)) {
                // /trucks/create بيطابق شكل /trucks/{truck}، بس هو تبع المبيعات
                return ! str_ends_with($path, '/create') || str_ends_with($route->uri(), '/create');
            }
        }

        return false;
    }
}
