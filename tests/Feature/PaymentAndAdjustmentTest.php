<?php

namespace Tests\Feature;

use App\Enums\AdjustmentType;
use App\Enums\PaymentMethod;
use App\Models\AccountAdjustment;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// تيستات المدفوعات والتعديلات على الحساب
class PaymentAndAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::factory()->create();
        $this->actingAs(User::factory()->create());
    }

    public function test_payment_can_be_recorded_and_edited(): void
    {
        $this->post('/payments', [
            'customer_id' => $this->project->customer_id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-12-13',
            'amount' => '25000.50',
            'method' => 'cheque',
            'reference' => 'شيك 1234',
            'notes' => 'على حساب الدور الأول',
        ])->assertRedirect('/payments');

        $payment = Payment::sole();
        $this->assertSame('25000.50', $payment->amount);
        $this->assertSame(PaymentMethod::Cheque, $payment->method);

        $this->put("/payments/{$payment->id}", [
            'customer_id' => $this->project->customer_id,
            'payment_date' => '2026-12-13',
            'amount' => '20000',
            'method' => 'cash',
            // الكاش لازم يدخل خزنة: الخزنة الرئيسية اللي الـ Migration عملها
            'cash_account_id' => CashAccount::value('id'),
        ])->assertSessionHasNoErrors();
        $this->assertSame('20000.00', $payment->fresh()->amount);
    }

    public function test_payment_amount_must_be_positive_and_method_valid(): void
    {
        $this->post('/payments', [
            'customer_id' => $this->project->customer_id,
            'payment_date' => '2026-12-13',
            'amount' => '-100',
            'method' => 'bitcoin',
        ])->assertSessionHasErrors(['amount', 'method']);
    }

    public function test_payment_project_must_belong_to_customer(): void
    {
        $this->post('/payments', [
            'customer_id' => Customer::factory()->create()->id,
            'project_id' => $this->project->id,
            'payment_date' => '2026-12-13',
            'amount' => '100',
            'method' => 'cash',
        ])->assertSessionHasErrors('project_id');
    }

    // أثر كل نوع تعديل على المديونية
    #[DataProvider('adjustmentEffects')]
    public function test_adjustment_debt_effect(AdjustmentType $type, string $amount, string $expectedEffect): void
    {
        $adjustment = AccountAdjustment::factory()->create(['type' => $type, 'amount' => $amount]);

        $this->assertSame($expectedEffect, $adjustment->debtEffect());
    }

    public static function adjustmentEffects(): array
    {
        return [
            'خصم للعميل بيقلّل' => [AdjustmentType::CustomerDiscount, '500.00', '-500.00'],
            'خصم لينا بيزوّد' => [AdjustmentType::Charge, '300.25', '300.25'],
            'تسوية موجبة بتزوّد' => [AdjustmentType::Settlement, '100.00', '100.00'],
            'تسوية سالبة بتقلّل' => [AdjustmentType::Settlement, '-75.50', '-75.50'],
        ];
    }

    public function test_settlement_can_be_negative(): void
    {
        $this->post('/adjustments', [
            'customer_id' => $this->project->customer_id,
            'adjustment_date' => '2026-12-13',
            'type' => 'settlement',
            'amount' => '-250',
            'reason' => 'تصحيح غلط في نقلة قديمة',
        ])->assertRedirect('/adjustments');

        $this->assertSame('-250.00', AccountAdjustment::sole()->amount);
    }

    public function test_discount_and_charge_cannot_be_negative(): void
    {
        foreach (['customer_discount', 'charge'] as $type) {
            $this->post('/adjustments', [
                'customer_id' => $this->project->customer_id,
                'adjustment_date' => '2026-12-13',
                'type' => $type,
                'amount' => '-250',
                'reason' => 'أي سبب',
            ])->assertSessionHasErrors('amount');
        }
    }

    public function test_adjustment_needs_reason_and_non_zero_amount(): void
    {
        $this->post('/adjustments', [
            'customer_id' => $this->project->customer_id,
            'adjustment_date' => '2026-12-13',
            'type' => 'settlement',
            'amount' => '0',
            'reason' => '',
        ])->assertSessionHasErrors(['amount', 'reason']);
    }

    public function test_adjustments_list_shows_direction(): void
    {
        AccountAdjustment::factory()->create(['type' => AdjustmentType::CustomerDiscount, 'amount' => '500', 'reason' => 'خصم كمية']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/adjustments')
            ->assertOk()
            ->assertSee('خصم كمية')
            ->assertSee('−500.00');
    }
}
