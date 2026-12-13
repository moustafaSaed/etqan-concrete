<?php

namespace Tests\Feature;

use App\Enums\CashMovementKind;
use App\Enums\PaymentMethod;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CashTransfer;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Support\CashLedger;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات حسابات الخزنة: الرصيد، الكشف، التحويلات، وربط دفعات العملاء
class CashLedgerTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $box;

    private CashAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        // الخزنة الرئيسية (الـ Migration عملها) برصيد افتتاحي 10,000
        $this->box = CashAccount::sole();
        $this->box->update(['opening_balance' => '10000.00']);
        $this->bank = CashAccount::factory()->bank()->create(['name' => 'البنك']);
    }

    public function test_balance_adds_every_kind_of_movement(): void
    {
        Payment::factory()->create(['amount' => '5000.50', 'cash_account_id' => $this->box->id]);
        Expense::factory()->create(['amount' => '1200.25', 'cash_account_id' => $this->box->id]);
        CashTransaction::factory()->create(['amount' => '300.00', 'cash_account_id' => $this->box->id]);
        CashTransaction::factory()->out()->create(['amount' => '100.00', 'cash_account_id' => $this->box->id]);
        CashTransfer::factory()->create(['amount' => '4000.00', 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id]);
        // دفعة شيك مدخلتش خزنة: متأثرش على أي رصيد
        Payment::factory()->create(['amount' => '99999.00', 'method' => PaymentMethod::Cheque, 'cash_account_id' => null]);

        // 10000 + 5000.50 + 300 − 1200.25 − 100 − 4000 = 10000.25
        $this->assertSame('10000.25', CashLedger::balance($this->box));
        // البنك: التحويل بس
        $this->assertSame('4000.00', CashLedger::balance($this->bank));

        // allBalances لازم تدّي نفس الأرقام اللي بيطلعها الكشف
        $this->assertSame([$this->box->id => '10000.25', $this->bank->id => '4000.00'], CashLedger::allBalances());
    }

    public function test_transfer_moves_money_without_changing_the_total(): void
    {
        $before = CashLedger::allBalances();
        CashTransfer::factory()->create(['amount' => '2500.00', 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id]);
        $after = CashLedger::allBalances();

        $this->assertSame('7500.00', $after[$this->box->id]);
        $this->assertSame('2500.00', $after[$this->bank->id]);
        // مجموع الخزن قبل وبعد التحويل واحد
        $this->assertSame(
            (string) BigDecimal::of($before[$this->box->id])->plus($before[$this->bank->id]),
            (string) BigDecimal::of($after[$this->box->id])->plus($after[$this->bank->id]),
        );
    }

    public function test_ledger_period_has_opening_running_balance_and_totals(): void
    {
        Payment::factory()->create(['payment_date' => '2026-12-01', 'amount' => '1000.00', 'cash_account_id' => $this->box->id]);
        // في نفس اليوم: المصروف متسجّل الأول، بس الوارد لازم يظهر قبله في الكشف
        Expense::factory()->create(['expense_date' => '2026-12-05', 'amount' => '500.00', 'cash_account_id' => $this->box->id]);
        Payment::factory()->create(['payment_date' => '2026-12-05', 'amount' => '2000.00', 'cash_account_id' => $this->box->id]);
        CashTransaction::factory()->out()->create(['transaction_date' => '2026-12-20', 'amount' => '50.00', 'cash_account_id' => $this->box->id]);

        $ledger = CashLedger::for($this->box, '2026-12-05', '2026-12-10');

        $this->assertSame('11000.00', $ledger['opening']); // 10000 + دفعة يوم 1
        $this->assertCount(2, $ledger['entries']);         // يوم 20 برّه الفترة
        $this->assertSame(CashMovementKind::CustomerPayment, $ledger['entries'][0]['kind']);
        $this->assertSame('13000.00', $ledger['entries'][0]['balance']);
        $this->assertSame('12500.00', $ledger['entries'][1]['balance']);
        $this->assertSame('2000.00', $ledger['total_in']);
        $this->assertSame('500.00', $ledger['total_out']);
        $this->assertSame('12500.00', $ledger['closing']);
    }

    public function test_balance_up_to_a_date(): void
    {
        Expense::factory()->create(['expense_date' => '2026-12-01', 'amount' => '100.00', 'cash_account_id' => $this->box->id]);
        Expense::factory()->create(['expense_date' => '2026-12-02', 'amount' => '200.00', 'cash_account_id' => $this->box->id]);

        $this->assertSame('9900.00', CashLedger::allBalances('2026-12-01')[$this->box->id]);
        $this->assertSame('9900.00', CashLedger::balance($this->box, '2026-12-01'));
        $this->assertSame('9700.00', CashLedger::balance($this->box));
    }

    public function test_cash_payment_goes_into_the_cash_box_and_editing_it_fixes_the_balance(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs(User::factory()->create());

        // الكاش من غير خزنة: مرفوض
        $this->post('/payments', [
            'customer_id' => $customer->id, 'payment_date' => '2026-12-14', 'amount' => '3000', 'method' => 'cash',
        ])->assertSessionHasErrors('cash_account_id');

        // الشيك من غير خزنة: مقبول
        $this->post('/payments', [
            'customer_id' => $customer->id, 'payment_date' => '2026-12-14', 'amount' => '7000', 'method' => 'cheque',
        ])->assertSessionHasNoErrors();

        $this->post('/payments', [
            'customer_id' => $customer->id, 'payment_date' => '2026-12-14', 'amount' => '3000', 'method' => 'cash',
            'cash_account_id' => $this->box->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('13000.00', CashLedger::balance($this->box));

        // تعديل الدفعة لـ 2500: الخزنة بتتظبط لوحدها
        $payment = Payment::where('method', 'cash')->sole();
        $this->put("/payments/{$payment->id}", [
            'customer_id' => $customer->id, 'payment_date' => '2026-12-14', 'amount' => '2500', 'method' => 'cash',
            'cash_account_id' => $this->box->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('12500.00', CashLedger::balance($this->box));
    }

    public function test_payment_form_defaults_to_main_cash_box(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/payments/create')
            ->assertOk()
            ->assertViewHas('payment', fn ($p) => $p->cash_account_id === $this->box->id);
    }

    public function test_data_entry_can_record_and_edit_manual_in_and_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/cash-transactions/create?direction=out')->assertOk()
            ->assertViewHas('transaction', fn ($t) => $t->direction->value === 'out');

        $this->post('/cash-transactions', [
            'transaction_date' => '2026-12-14', 'cash_account_id' => $this->box->id,
            'direction' => 'out', 'amount' => '1500', 'description' => 'سحب لصاحب المحطة',
        ])->assertRedirect('/cash-transactions');
        $this->assertSame('8500.00', CashLedger::balance($this->box));

        $transaction = CashTransaction::sole();
        $this->put("/cash-transactions/{$transaction->id}", [
            'transaction_date' => '2026-12-14', 'cash_account_id' => $this->box->id,
            'direction' => 'in', 'amount' => '1500', 'description' => 'إيداع من صاحب المحطة',
        ])->assertSessionHasNoErrors();
        $this->assertSame('11500.00', CashLedger::balance($this->box));

        // البيان إجباري، والاتجاه لازم يكون وارد أو منصرف
        $this->post('/cash-transactions', ['direction' => 'sideways'])
            ->assertSessionHasErrors(['transaction_date', 'cash_account_id', 'direction', 'amount', 'description']);
    }

    public function test_data_entry_can_transfer_but_not_to_the_same_account(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/cash-transfers', [
            'transfer_date' => '2026-12-14', 'from_account_id' => $this->box->id, 'to_account_id' => $this->box->id, 'amount' => '100',
        ])->assertSessionHasErrors('to_account_id');

        $this->post('/cash-transfers', [
            'transfer_date' => '2026-12-14', 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id, 'amount' => '6000',
        ])->assertRedirect('/cash-transfers');
        $this->assertSame('4000.00', CashLedger::balance($this->box));
        $this->assertSame('6000.00', CashLedger::balance($this->bank));

        $transfer = CashTransfer::sole();
        $this->get("/cash-transfers/{$transfer->id}/edit")->assertOk();
        $this->put("/cash-transfers/{$transfer->id}", [
            'transfer_date' => '2026-12-14', 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id, 'amount' => '1000',
        ])->assertSessionHasNoErrors();
        $this->assertSame('9000.00', CashLedger::balance($this->box));
    }

    public function test_owner_sees_ledger_and_balances_but_cannot_add(): void
    {
        Expense::factory()->create(['amount' => '15000.00', 'description' => 'مصروف كبير', 'cash_account_id' => $this->box->id]);
        $this->actingAs(User::factory()->owner()->create());

        // الرصيد بالسالب بيظهر مع التنبيه
        $this->get("/cash-accounts/{$this->box->id}")->assertOk()
            ->assertSee('مصروف كبير')
            ->assertSee('-5,000.00')
            ->assertSee('الرصيد بالسالب')
            ->assertDontSee('+ وارد');
        $this->get('/cash-accounts')->assertOk()->assertSee('-5,000.00');
        $this->get('/cash-transactions')->assertOk();
        $this->get('/cash-transfers')->assertOk();

        $this->get('/cash-transactions/create')->assertForbidden();
        $this->post('/cash-transactions', [])->assertForbidden();
        $this->get('/cash-transfers/create')->assertForbidden();
        $this->post('/cash-transfers', [])->assertForbidden();
    }
}
