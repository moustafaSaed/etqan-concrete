<?php

namespace Tests\Feature;

use App\Enums\PayrollEntryType;
use App\Models\CashAccount;
use App\Models\Driver;
use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\User;
use App\Support\CashLedger;
use App\Support\Payroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// تيستات الموظفين وحركات المرتب
class EmployeesAndPayrollEntriesTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        // مرتب 7000 ← يوم الغياب = 233.333… ، وساعة الإضافي 45.50
        $this->employee = Employee::factory()->create(['monthly_salary' => '7000', 'overtime_hour_rate' => '45.50']);
        $this->actingAs(User::factory()->create());
    }

    private function entry(array $data): TestResponse
    {
        return $this->post('/payroll-entries', array_merge(['entry_date' => '2026-12-10', 'employee_id' => $this->employee->id], $data));
    }

    public function test_data_entry_can_add_an_employee_linked_to_a_driver(): void
    {
        $driver = Driver::factory()->create();

        $this->post('/employees', ['name' => 'عم سيد', 'job_title' => 'سواق', 'monthly_salary' => '6500', 'overtime_hour_rate' => '40', 'driver_id' => $driver->id, 'is_active' => '1'])
            ->assertRedirect();
        $employee = Employee::where('name', 'عم سيد')->sole();
        $this->assertSame('6500.00', $employee->monthly_salary);
        $this->assertSame($driver->id, $employee->driver_id);

        // نفس السواق ميتربطش بموظف تاني
        $this->post('/employees', ['name' => 'تاني', 'monthly_salary' => '1', 'overtime_hour_rate' => '0', 'driver_id' => $driver->id])
            ->assertSessionHasErrors(['driver_id']);
    }

    public function test_overtime_and_absence_amounts_are_calculated_exactly(): void
    {
        // إضافي: 3.5 ساعة × 45.50 = 159.25 (حتى لو الفورم بعت مبلغ تاني)
        $this->entry(['type' => 'overtime', 'quantity' => '3.5', 'amount' => '1'])->assertRedirect("/employees/{$this->employee->id}");
        $this->assertSame('159.25', PayrollEntry::where('type', 'overtime')->sole()->amount);

        // غياب: يومين × (7000 ÷ 30) = 466.666… ← 466.67
        $this->entry(['type' => 'absence', 'quantity' => '2']);
        $this->assertSame('466.67', PayrollEntry::where('type', 'absence')->sole()->amount);

        // يوم واحد: 233.33
        $this->assertSame('233.33', Payroll::amountFor(PayrollEntryType::Absence, $this->employee, '1'));
    }

    public function test_changing_salary_later_does_not_change_old_entries(): void
    {
        $this->entry(['type' => 'overtime', 'quantity' => '2']);
        $this->employee->update(['overtime_hour_rate' => '100']);

        $this->assertSame('91.00', PayrollEntry::sole()->amount);
    }

    public function test_editing_description_keeps_amount_but_changing_quantity_recalculates(): void
    {
        $this->entry(['type' => 'absence', 'quantity' => '2']); // 466.67 على مرتب 7000
        $entry = PayrollEntry::sole();
        $this->employee->update(['monthly_salary' => '9000']);

        $data = ['entry_date' => '2026-12-10', 'employee_id' => $this->employee->id, 'type' => 'absence', 'quantity' => '2.00'];
        $this->put("/payroll-entries/{$entry->id}", $data + ['description' => 'تصحيح البيان']);
        $this->assertSame('466.67', $entry->fresh()->amount);

        // العدد اتغيّر: بيتحسب على المرتب الحالي (9000 ÷ 30 × 1 = 300)
        $this->put("/payroll-entries/{$entry->id}", ['quantity' => '1'] + $data);
        $this->assertSame('300.00', $entry->fresh()->amount);

        // أكتر من 31 يوم غياب: مرفوض
        $this->put("/payroll-entries/{$entry->id}", ['quantity' => '40'] + $data)->assertSessionHasErrors(['quantity']);
    }

    public function test_advance_comes_out_of_the_cash_box(): void
    {
        $box = CashAccount::first();
        $box->update(['opening_balance' => '5000']);

        $this->entry(['type' => 'advance', 'amount' => '1500', 'cash_account_id' => $box->id, 'description' => 'سلفة العيد']);

        $this->assertSame('3500.00', CashLedger::balance($box->fresh()));
        $this->assertSame('3500.00', CashLedger::allBalances()[$box->id]);
        $entry = CashLedger::for($box->fresh())['entries'][0];
        $this->assertSame('سلفة موظف', $entry['kind']->label());
        $this->assertStringContainsString($this->employee->name, $entry['description']);
    }

    public function test_bonus_does_not_touch_cash_and_ignores_quantity(): void
    {
        $box = CashAccount::first();
        $this->entry(['type' => 'bonus', 'amount' => '300', 'quantity' => '5', 'cash_account_id' => $box->id]);

        $entry = PayrollEntry::sole();
        $this->assertNull($entry->quantity);
        $this->assertNull($entry->cash_account_id);
        $this->assertSame('0.00', CashLedger::balance($box->fresh()));
    }

    public function test_entry_validation(): void
    {
        $this->entry(['type' => 'overtime'])->assertSessionHasErrors(['quantity']);
        $this->entry(['type' => 'bonus'])->assertSessionHasErrors(['amount']);
        $this->entry(['type' => 'advance', 'amount' => '10'])->assertSessionHasErrors(['cash_account_id']);
        $this->entry(['type' => 'salary'])->assertSessionHasErrors(['type']);
    }

    public function test_net_line_formula(): void
    {
        $entries = collect([
            new PayrollEntry(['type' => PayrollEntryType::Overtime, 'amount' => '159.25']),
            new PayrollEntry(['type' => PayrollEntryType::Bonus, 'amount' => '300']),
            new PayrollEntry(['type' => PayrollEntryType::Absence, 'amount' => '466.67']),
            new PayrollEntry(['type' => PayrollEntryType::Deduction, 'amount' => '50']),
            new PayrollEntry(['type' => PayrollEntryType::Advance, 'amount' => '1000']),
        ]);

        $line = Payroll::line($this->employee, $entries);

        // 7000 + 159.25 + 300 − 466.67 − 50 − 1000 = 5942.58
        $this->assertSame('5942.58', $line['net']);
        $this->assertSame('7000.00', $line['base_salary']);
        $this->assertSame('1000.00', $line['advances']);
    }

    public function test_pages_render_and_owner_cannot_add(): void
    {
        PayrollEntry::factory()->create(['employee_id' => $this->employee->id, 'entry_date' => today()]);

        $this->get("/employees/{$this->employee->id}")->assertOk()->assertSee('+ إضافي');
        $this->get('/payroll-entries/create?type=absence')->assertOk();

        $this->actingAs(User::factory()->owner()->create());
        $this->get('/employees')->assertOk();
        $this->get("/employees/{$this->employee->id}")->assertOk()->assertDontSee('+ إضافي');
        $this->get('/payroll-entries')->assertOk()->assertSee($this->employee->name);
        $this->get('/employees/create')->assertForbidden();
        $this->post('/payroll-entries', [])->assertForbidden();
        $this->put('/payroll-entries/1', [])->assertForbidden();
    }
}
