<?php

namespace Tests\Feature;

use App\Enums\PayrollEntryType;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\CashLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// تيستات مسير المرتبات: المعاينة، الصرف من الخزنة، قفل الشهر، الإلغاء
class PayrollRunTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $box;

    private Employee $ali;

    private Employee $omar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->box = CashAccount::first();
        $this->box->update(['opening_balance' => '50000']);
        $this->ali = Employee::factory()->create(['name' => 'علي', 'monthly_salary' => '7000']);
        $this->omar = Employee::factory()->create(['name' => 'عمر', 'monthly_salary' => '5000.50']);
        $this->actingAs(User::factory()->create());
    }

    private function entry(Employee $employee, PayrollEntryType $type, string $amount, string $date = '2026-12-10', array $extra = []): PayrollEntry
    {
        return PayrollEntry::factory()->create(['employee_id' => $employee->id, 'type' => $type, 'amount' => $amount, 'entry_date' => $date] + $extra);
    }

    private function runPayroll(string $month = '2026-12'): TestResponse
    {
        return $this->post('/payroll-runs', ['month' => $month, 'pay_date' => '2026-12-31', 'cash_account_id' => $this->box->id]);
    }

    public function test_preview_shows_net_per_employee(): void
    {
        $this->entry($this->ali, PayrollEntryType::Overtime, '159.25');
        $this->entry($this->ali, PayrollEntryType::Absence, '466.67');
        $this->entry($this->ali, PayrollEntryType::Advance, '1000', extra: ['cash_account_id' => $this->box->id]);
        // حركة في شهر تاني: متدخلش
        $this->entry($this->ali, PayrollEntryType::Bonus, '999', '2026-11-30');

        $this->get('/payroll-runs/create?month=2026-12')
            ->assertOk()
            // علي: 7000 + 159.25 − 466.67 − 1000 = 5692.58، وعمر 5000.50 ← الإجمالي 10693.08
            ->assertViewHas('preview', fn ($preview) => $preview['total_net'] === '10693.08'
                && collect($preview['lines'])->firstWhere('employee.id', $this->ali->id)['net'] === '5692.58');
    }

    public function test_running_payroll_pays_from_cash_and_locks_the_month(): void
    {
        $bonus = $this->entry($this->ali, PayrollEntryType::Bonus, '500');
        $this->entry($this->ali, PayrollEntryType::Advance, '1000', extra: ['cash_account_id' => $this->box->id]);
        // السلفة خرجت من الخزنة: 50000 − 1000
        $this->assertSame('49000.00', CashLedger::balance($this->box->fresh()));

        $this->runPayroll()->assertRedirect();
        $run = PayrollRun::sole();

        // علي: 7000 + 500 − 1000 = 6500، عمر 5000.50 ← 11500.50
        $this->assertSame('11500.50', $run->total_net);
        $this->assertCount(2, $run->lines);
        $this->assertSame('6500.00', $run->lines()->where('employee_id', $this->ali->id)->sole()->net);

        // الخزنة: 49000 − 11500.50 = 37499.50 (السلفة مش بتتخصم مرتين)
        $this->assertSame('37499.50', CashLedger::balance($this->box->fresh()));
        $this->assertSame('37499.50', CashLedger::allBalances()[$this->box->id]);
        $this->assertSame('مرتبات', collect(CashLedger::for($this->box->fresh())['entries'])->last()['kind']->label());

        // الحركات اتقفلت
        $this->assertSame($run->id, $bonus->fresh()->payroll_run_id);
        $this->get("/payroll-entries/{$bonus->id}/edit")->assertRedirect("/employees/{$this->ali->id}")->assertSessionHas('error');
        $this->put("/payroll-entries/{$bonus->id}", ['entry_date' => '2026-12-10', 'employee_id' => $this->ali->id, 'type' => 'bonus', 'amount' => '1'])
            ->assertSessionHas('error');
        $this->assertSame('500.00', $bonus->fresh()->amount);

        // مينفعش حركة جديدة في شهر مقفول
        $this->post('/payroll-entries', ['entry_date' => '2026-12-20', 'employee_id' => $this->ali->id, 'type' => 'bonus', 'amount' => '10'])
            ->assertSessionHasErrors(['entry_date']);

        // ولا مسير تاني لنفس الشهر
        $this->runPayroll()->assertSessionHasErrors(['month']);

        // القسايم بتفتح
        $this->get("/payroll-runs/{$run->id}")->assertOk()->assertSee('قسيمة مرتب شهر 2026-12')->assertSee('6,500.00');
    }

    public function test_negative_net_blocks_the_run(): void
    {
        $this->entry($this->omar, PayrollEntryType::Advance, '6000', extra: ['cash_account_id' => $this->box->id]);

        $this->runPayroll()->assertSessionHasErrors(['month']);
        $this->assertSame(0, PayrollRun::count());
    }

    public function test_inactive_employee_with_entries_is_included_but_without_entries_is_not(): void
    {
        $left = Employee::factory()->create(['name' => 'ساب الشغل', 'is_active' => false, 'monthly_salary' => '3000']);
        Employee::factory()->create(['name' => 'موقوف من زمان', 'is_active' => false]);
        $this->entry($left, PayrollEntryType::Deduction, '100');

        $this->runPayroll()->assertRedirect();
        $names = PayrollRun::sole()->lines()->with('employee')->get()->pluck('employee.name');

        $this->assertTrue($names->contains('ساب الشغل'));
        $this->assertFalse($names->contains('موقوف من زمان'));
    }

    public function test_cancelling_a_run_reopens_entries_and_returns_cash(): void
    {
        $bonus = $this->entry($this->ali, PayrollEntryType::Bonus, '500');
        $this->runPayroll();
        $run = PayrollRun::sole();

        $this->delete("/payroll-runs/{$run->id}")->assertRedirect('/payroll-runs');

        $this->assertSame(0, PayrollRun::count());
        $this->assertNull($bonus->fresh()->payroll_run_id);
        $this->assertSame('50000.00', CashLedger::balance($this->box->fresh()));

        // الشهر اتفتح تاني: الحركة تتعدّل والمسير يتعمل من جديد
        $this->put("/payroll-entries/{$bonus->id}", ['entry_date' => '2026-12-10', 'employee_id' => $this->ali->id, 'type' => 'bonus', 'amount' => '700'])
            ->assertRedirect("/employees/{$this->ali->id}");
        $this->runPayroll()->assertRedirect();
        $this->assertSame('12700.50', PayrollRun::sole()->total_net);
    }

    public function test_employee_hired_after_the_month_is_not_included_and_pay_date_must_be_in_or_after_month(): void
    {
        Employee::factory()->create(['name' => 'جديد', 'hire_date' => '2027-01-05']);

        $this->post('/payroll-runs', ['month' => '2026-12', 'pay_date' => '2026-11-30', 'cash_account_id' => $this->box->id])
            ->assertSessionHasErrors(['pay_date']);

        $this->runPayroll()->assertRedirect();
        $this->assertFalse(PayrollRun::sole()->lines()->with('employee')->get()->pluck('employee.name')->contains('جديد'));
    }

    public function test_owner_can_view_but_not_run_or_cancel(): void
    {
        $this->runPayroll();
        $run = PayrollRun::sole();
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/payroll-runs')->assertOk()->assertSee('2026-12');
        $this->get("/payroll-runs/{$run->id}")->assertOk()->assertDontSee('إلغاء المسير');
        $this->get('/payroll-runs/create?month=2027-01')->assertOk()->assertDontSee('صرف المسير');
        $this->post('/payroll-runs', [])->assertForbidden();
        $this->delete("/payroll-runs/{$run->id}")->assertForbidden();
    }
}
