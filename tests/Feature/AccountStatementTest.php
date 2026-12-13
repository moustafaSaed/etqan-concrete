<?php

namespace Tests\Feature;

use App\Enums\AdjustmentType;
use App\Enums\MovementKind;
use App\Models\AccountAdjustment;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Trip;
use App\Support\AccountStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات حساب المديونية وكشف الحساب
// القاعدة: المديونية = النقلات + المضخات + التعديلات الموجبة − المدفوعات − التعديلات السالبة
class AccountStatementTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Project $project;

    private Project $otherProject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::factory()->create();
        $this->project = Project::factory()->for($this->customer)->create();
        $this->otherProject = Project::factory()->for($this->customer)->create();
    }

    // حساب فيه كل أنواع الحركات. الأرقام مختارة بقروش عشان نتأكد إن مفيش تقريب غلط
    private function seedAllMovementTypes(): void
    {
        // نقلات: 10000.10 + (5000.20 + مضخة 1500.30) + مشروع تاني 2000.00 = 18500.60
        Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-01', 'total' => '10000.10']);
        Trip::factory()->for($this->project)->withPump('1500.30')->create(['trip_date' => '2026-12-05', 'total' => '5000.20']);
        Trip::factory()->for($this->otherProject)->create(['trip_date' => '2026-12-06', 'total' => '2000.00']);

        // مدفوعات: 7000.05 على المشروع + 3000 على حساب العميل كله = 10000.05
        Payment::factory()->for($this->customer)->create(['project_id' => $this->project->id, 'payment_date' => '2026-12-03', 'amount' => '7000.05']);
        Payment::factory()->for($this->customer)->create(['payment_date' => '2026-12-10', 'amount' => '3000.00']);

        // تعديلات: خصم للعميل −500.15، خصم لينا +200.25، تسوية سالبة −100.10، تسوية موجبة +50.05
        AccountAdjustment::factory()->for($this->customer)->create(['type' => AdjustmentType::CustomerDiscount, 'amount' => '500.15', 'adjustment_date' => '2026-12-07', 'project_id' => $this->project->id]);
        AccountAdjustment::factory()->for($this->customer)->create(['type' => AdjustmentType::Charge, 'amount' => '200.25', 'adjustment_date' => '2026-12-08']);
        AccountAdjustment::factory()->for($this->customer)->create(['type' => AdjustmentType::Settlement, 'amount' => '-100.10', 'adjustment_date' => '2026-12-09']);
        AccountAdjustment::factory()->for($this->customer)->create(['type' => AdjustmentType::Settlement, 'amount' => '50.05', 'adjustment_date' => '2026-12-11']);
    }

    public function test_customer_debt_with_all_movement_types(): void
    {
        $this->seedAllMovementTypes();

        // 18500.60 + 200.25 + 50.05 − 10000.05 − 500.15 − 100.10 = 8150.60
        $this->assertSame('8150.60', AccountStatement::balance($this->customer));
    }

    public function test_customer_with_no_movements_has_zero_debt(): void
    {
        $this->assertSame('0.00', AccountStatement::balance($this->customer));
    }

    public function test_project_debt_counts_only_that_project_movements(): void
    {
        $this->seedAllMovementTypes();

        // نقلات المشروع 16500.60 − دفعته 7000.05 − خصمه 500.15 = 9000.40
        // (الدفعة والتعديلات اللي على العميل كله مش داخلة)
        $this->assertSame('9000.40', AccountStatement::balance($this->customer, $this->project));
    }

    public function test_other_customers_movements_are_not_included(): void
    {
        $this->seedAllMovementTypes();
        Trip::factory()->create(['total' => '99999.00']);
        Payment::factory()->create(['amount' => '11111.00']);

        $this->assertSame('8150.60', AccountStatement::balance($this->customer));
    }

    public function test_statement_running_balance_and_order(): void
    {
        $this->seedAllMovementTypes();

        $statement = AccountStatement::for($this->customer);
        $entries = $statement['entries'];

        // 9 حركات بترتيب التاريخ
        $this->assertCount(9, $entries);
        $this->assertSame(MovementKind::Trip, $entries[0]['kind']);
        $this->assertSame('10000.10', $entries[0]['debit']);
        $this->assertSame('10000.10', $entries[0]['balance']);

        // التانية: الدفعة يوم 3 بتنزّل الرصيد
        $this->assertSame(MovementKind::Payment, $entries[1]['kind']);
        $this->assertSame('7000.05', $entries[1]['credit']);
        $this->assertSame('3000.05', $entries[1]['balance']);

        // التالتة: النقلة بالمضخة بتظهر بالإجمالي (5000.20 + 1500.30)
        $this->assertSame('6500.50', $entries[2]['debit']);

        // آخر رصيد = المديونية
        $this->assertSame('8150.60', end($entries)['balance']);
        $this->assertSame('8150.60', $statement['closing']);
        $this->assertSame('18750.90', $statement['total_debit']);  // 18500.60 + 200.25 + 50.05
        $this->assertSame('10600.30', $statement['total_credit']); // 10000.05 + 500.15 + 100.10
    }

    public function test_period_filter_moves_earlier_movements_to_opening_balance(): void
    {
        $this->seedAllMovementTypes();

        $statement = AccountStatement::for($this->customer, null, '2026-12-05', '2026-12-08');

        // قبل يوم 5: نقلة 10000.10 − دفعة 7000.05 = 3000.05
        $this->assertSame('3000.05', $statement['opening']);
        // من 5 لـ 8: نقلة بمضخة، نقلة مشروع تاني، خصم للعميل، خصم لينا
        $this->assertCount(4, $statement['entries']);
        // 3000.05 + 6500.50 + 2000 − 500.15 + 200.25 = 11200.65
        $this->assertSame('11200.65', $statement['closing']);
    }

    public function test_same_day_trips_come_before_payments(): void
    {
        Payment::factory()->for($this->customer)->create(['payment_date' => '2026-12-01', 'amount' => '100.00']);
        Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-01', 'total' => '500.00']);

        $entries = AccountStatement::for($this->customer)['entries'];

        $this->assertSame(MovementKind::Trip, $entries[0]['kind']);
        $this->assertSame(MovementKind::Payment, $entries[1]['kind']);
    }

    public function test_all_balances_matches_each_customer_balance(): void
    {
        $this->seedAllMovementTypes();
        $other = Customer::factory()->create();
        Trip::factory()->for(Project::factory()->for($other))->create(['total' => '1000.00']);
        Payment::factory()->for($other)->create(['amount' => '1500.00']); // دافع زيادة: رصيده سالب

        $balances = AccountStatement::allBalances();

        $this->assertSame('8150.60', $balances[$this->customer->id]);
        $this->assertSame('-500.00', $balances[$other->id]);
    }
}
