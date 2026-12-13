<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CashTransfer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\User;
use App\Support\CashLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات تقرير الخزنة اليومي، وكروت الخزنة في اللوحة، وملخص المصروفات بالبند
class CashDailyReportTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $box;

    private CashAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->box = CashAccount::sole();
        $this->box->update(['opening_balance' => '1000.00']);
        $this->bank = CashAccount::factory()->bank()->create(['name' => 'البنك']);

        // يوم 1: دفعة 500 في الخزنة
        Payment::factory()->create(['payment_date' => '2026-12-01', 'amount' => '500.00', 'cash_account_id' => $this->box->id]);
        // يوم 2: مصروف 200، ووارد يدوي 50، وتحويل 300 للبنك
        Expense::factory()->create(['expense_date' => '2026-12-02', 'amount' => '200.00', 'cash_account_id' => $this->box->id]);
        CashTransaction::factory()->create(['transaction_date' => '2026-12-02', 'amount' => '50.00', 'cash_account_id' => $this->box->id]);
        CashTransfer::factory()->create(['transfer_date' => '2026-12-02', 'amount' => '300.00', 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id]);
    }

    public function test_daily_numbers_per_account_and_total(): void
    {
        $day = CashLedger::daily('2026-12-02');
        [$box, $bank] = $day['accounts'];

        // الخزنة: أول اليوم 1500، وارد 50، منصرف 200 + 300، آخر اليوم 1050
        $this->assertSame(['1500.00', '50.00', '500.00', '1050.00'], [$box['opening'], $box['in'], $box['out'], $box['closing']]);
        $this->assertCount(3, $box['entries']);
        // البنك: التحويل بس
        $this->assertSame(['0.00', '300.00', '0.00', '300.00'], [$bank['opening'], $bank['in'], $bank['out'], $bank['closing']]);
        // الإجمالي: التحويل مش محسوب وارد ولا منصرف (فلوس اتنقلت من خزنة لخزنة)
        $this->assertSame('50.00', $day['totals']['in']);
        $this->assertSame('200.00', $day['totals']['out']);
        // ورصيد آخر اليوم الكلي = 1500 + 50 − 200
        $this->assertSame('1350.00', $day['totals']['closing']);
    }

    public function test_opening_of_a_day_equals_closing_of_the_day_before(): void
    {
        $dayOne = CashLedger::daily('2026-12-01');
        $dayTwo = CashLedger::daily('2026-12-02');

        $this->assertSame($dayOne['totals']['closing'], $dayTwo['totals']['opening']);
        $this->assertSame($dayOne['accounts'][0]['closing'], $dayTwo['accounts'][0]['opening']);
    }

    public function test_inactive_empty_account_is_hidden_from_the_report(): void
    {
        CashAccount::factory()->create(['name' => 'خزنة قديمة فاضية', 'is_active' => false]);

        $names = collect(CashLedger::daily('2026-12-02')['accounts'])->map(fn ($row) => $row['account']->name);
        $this->assertNotContains('خزنة قديمة فاضية', $names);
    }

    public function test_owner_can_open_the_daily_report_page(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/reports/cash-daily?date=2026-12-02')
            ->assertOk()
            ->assertSee('تقرير الخزنة — يوم 2026-12-02')
            ->assertSee('1,050.00')
            ->assertSee('حركات البنك')
            ->assertSee('2026-12-01') // زرار اليوم اللي قبله
            ->assertSee('2026-12-03'); // وزرار اليوم اللي بعده
    }

    public function test_daily_report_without_date_shows_today(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/reports/cash-daily')
            ->assertOk()
            ->assertViewHas('date', today()->format('Y-m-d'));
    }

    public function test_dashboard_shows_cash_cards(): void
    {
        Payment::factory()->create(['payment_date' => today(), 'amount' => '700.00', 'cash_account_id' => $this->box->id]);
        Expense::factory()->create(['expense_date' => today(), 'amount' => '120.00', 'cash_account_id' => $this->box->id]);

        $response = $this->actingAs(User::factory()->owner()->create())->get('/');

        $response->assertOk()->assertSee('الفلوس اللي معانا دلوقتي');
        $cash = $response->viewData('cashToday');
        $this->assertSame('700.00', $cash['totals']['in']);
        $this->assertSame('120.00', $cash['totals']['out']);
        // 1350 (من الـ setUp) + 700 − 120
        $this->assertSame('1930.00', $cash['totals']['closing']);
    }

    public function test_expenses_list_shows_total_per_category(): void
    {
        $fuel = ExpenseCategory::factory()->create(['name' => 'صيانة']);
        Expense::factory()->create(['expense_category_id' => $fuel->id, 'amount' => '1000.00']);
        Expense::factory()->create(['expense_category_id' => $fuel->id, 'amount' => '0.50']);

        $response = $this->actingAs(User::factory()->owner()->create())->get('/expenses');

        $byCategory = $response->viewData('byCategory');
        // الأكبر فوق: الصيانة (1000.50) قبل البند بتاع الـ setUp (200)
        $this->assertSame('1000.50', reset($byCategory));
        $this->assertSame($fuel->id, array_key_first($byCategory));
        $response->assertSee('صيانة: <strong>1,000.50</strong>', false);
    }
}
