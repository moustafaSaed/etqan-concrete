<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Support\CashLedger;
use App\Support\SupplierStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات حسابات الموردين: الدفعات، الكشف، المديونيات، وأثرها على الخزنة
class SupplierAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_balance_is_opening_plus_purchases_minus_payments(): void
    {
        $supplier = Supplier::factory()->create(['opening_balance' => '1000.10']);
        Purchase::factory()->create(['supplier_id' => $supplier->id, 'total' => '500.20', 'purchase_date' => '2026-12-01']);
        Purchase::factory()->create(['supplier_id' => $supplier->id, 'total' => '0.10', 'purchase_date' => '2026-12-02']);
        SupplierPayment::factory()->create(['supplier_id' => $supplier->id, 'amount' => '300.00', 'payment_date' => '2026-12-03']);

        // 1000.10 + 500.20 + 0.10 − 300 = 1200.40
        $this->assertSame('1200.40', SupplierStatement::balance($supplier));
        $this->assertSame('1200.40', SupplierStatement::allBalances()[$supplier->id]);
    }

    public function test_statement_period_carries_previous_balance(): void
    {
        $supplier = Supplier::factory()->create(['opening_balance' => '100']);
        Purchase::factory()->create(['supplier_id' => $supplier->id, 'total' => '50', 'purchase_date' => '2026-11-30']);
        Purchase::factory()->create(['supplier_id' => $supplier->id, 'total' => '200', 'purchase_date' => '2026-12-05']);
        SupplierPayment::factory()->create(['supplier_id' => $supplier->id, 'amount' => '120', 'payment_date' => '2026-12-05']);
        Purchase::factory()->create(['supplier_id' => $supplier->id, 'total' => '999', 'purchase_date' => '2027-01-01']);

        $statement = SupplierStatement::for($supplier, '2026-12-01', '2026-12-31');

        $this->assertSame('150.00', $statement['opening']);       // 100 + 50 اللي قبل الفترة
        $this->assertCount(2, $statement['entries']);
        // في نفس اليوم الشرا الأول وبعدين الدفعة
        $this->assertSame('350.00', $statement['entries'][0]['balance']);
        $this->assertSame('230.00', $statement['entries'][1]['balance']);
        $this->assertSame('200.00', $statement['total_credit']);
        $this->assertSame('120.00', $statement['total_debit']);
        $this->assertSame('230.00', $statement['closing']);
    }

    public function test_supplier_payment_comes_out_of_the_cash_box(): void
    {
        $box = CashAccount::sole(); // الخزنة الرئيسية (رصيدها الافتتاحي صفر)
        $box->update(['opening_balance' => '10000']);
        $supplier = Supplier::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post('/supplier-payments', [
            'supplier_id' => $supplier->id,
            'payment_date' => '2026-12-15',
            'amount' => '2500.50',
            'method' => 'cash',
            'cash_account_id' => $box->id,
        ])->assertRedirect("/suppliers/{$supplier->id}");

        $this->assertSame('7499.50', CashLedger::balance($box->fresh()));
        $this->assertSame('7499.50', CashLedger::allBalances()[$box->id]);
        $this->assertSame('-2500.50', SupplierStatement::balance($supplier));

        // بتظهر في كشف الخزنة باسم المورد
        $ledger = CashLedger::for($box->fresh());
        $this->assertSame('دفعة مورد', $ledger['entries'][0]['kind']->label());
        $this->assertStringContainsString($supplier->name, $ledger['entries'][0]['description']);

        // تعديل الدفعة بيظبط رصيد الخزنة
        $payment = SupplierPayment::sole();
        $this->put("/supplier-payments/{$payment->id}", [
            'supplier_id' => $supplier->id, 'payment_date' => '2026-12-15', 'amount' => '1000',
            'method' => 'cash', 'cash_account_id' => $box->id,
        ]);
        $this->assertSame('9000.00', CashLedger::balance($box->fresh()));
    }

    public function test_supplier_payment_requires_a_cash_account(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/supplier-payments', ['supplier_id' => Supplier::factory()->create()->id, 'payment_date' => '2026-12-15', 'amount' => '10', 'method' => 'cheque'])
            ->assertSessionHasErrors(['cash_account_id']);
    }

    public function test_statement_page_and_debts_report(): void
    {
        $big = Supplier::factory()->create(['name' => 'مورد كبير', 'opening_balance' => '9000']);
        $small = Supplier::factory()->create(['name' => 'مورد صغير', 'opening_balance' => '100']);
        Supplier::factory()->create(['name' => 'مورد خالص']); // رصيده صفر: مش هيظهر في التقرير
        $overpaid = Supplier::factory()->create(['name' => 'مورد دفعناله زيادة']);
        SupplierPayment::factory()->create(['supplier_id' => $overpaid->id, 'amount' => '50']);

        $this->actingAs(User::factory()->owner()->create());

        $this->get("/suppliers/{$big->id}")->assertOk()->assertSee('9,000.00');

        $this->get('/reports/supplier-debts')
            ->assertOk()
            ->assertViewHas('totalOwed', '9100.00')
            ->assertViewHas('totalAdvance', '50.00')
            ->assertSeeInOrder(['مورد كبير', 'مورد صغير', 'مورد دفعناله زيادة'])
            ->assertDontSee('مورد خالص');

        // مدخل البيانات بيشوف زراير الإضافة والتعديل في الكشف
        Purchase::factory()->create(['supplier_id' => $big->id]);
        $this->actingAs(User::factory()->create())
            ->get("/suppliers/{$big->id}")->assertOk()->assertSee('+ دفعة')->assertSee('تعديل');
        // 9000 أول المدة + 1000 الشرا اللي لسه متسجّل
        $this->get('/suppliers')->assertOk()->assertSee('10,000.00');
    }

    public function test_owner_cannot_add_supplier_payment(): void
    {
        SupplierPayment::factory()->create();
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/supplier-payments')->assertOk();
        $this->get('/supplier-payments/create')->assertForbidden();
        $this->post('/supplier-payments', [])->assertForbidden();
        $this->put('/supplier-payments/1', [])->assertForbidden();
    }
}
