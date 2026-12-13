<?php

namespace Tests\Feature;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات الخزن وبنود المصروفات والمصروفات
class CashAccountAndExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_cash_box_exists_from_the_start(): void
    {
        // الـ Migration بيعمل الخزنة الرئيسية لوحده
        $main = CashAccount::sole();
        $this->assertSame('الخزنة الرئيسية', $main->name);
        $this->assertSame(CashAccountType::Cash, $main->type);
    }

    public function test_data_entry_can_add_and_deactivate_a_cash_account(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/cash-accounts', ['name' => 'البنك الأهلي', 'type' => 'bank', 'opening_balance' => '25000.50', 'is_active' => '1'])
            ->assertRedirect('/cash-accounts');
        $bank = CashAccount::where('name', 'البنك الأهلي')->sole();
        $this->assertSame('25000.50', $bank->opening_balance);
        $this->assertSame(CashAccountType::Bank, $bank->type);

        // من غير is_active = اتوقفت
        $this->put("/cash-accounts/{$bank->id}", ['name' => 'البنك الأهلي', 'type' => 'bank', 'opening_balance' => '25000.50']);
        $this->assertFalse($bank->fresh()->is_active);
    }

    public function test_cash_account_rejects_negative_opening_balance_and_duplicate_name(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/cash-accounts', ['name' => 'الخزنة الرئيسية', 'type' => 'cash', 'opening_balance' => '-10'])
            ->assertSessionHasErrors(['name', 'opening_balance']);
    }

    public function test_data_entry_can_add_and_edit_an_expense_category(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/expense-categories', ['name' => 'كهربا', 'is_active' => '1'])->assertRedirect('/expense-categories');
        $category = ExpenseCategory::sole();

        $this->put("/expense-categories/{$category->id}", ['name' => 'كهربا ومية', 'is_active' => '1']);
        $this->assertSame('كهربا ومية', $category->fresh()->name);
    }

    public function test_data_entry_can_record_and_edit_an_expense(): void
    {
        $category = ExpenseCategory::factory()->create(['name' => 'صيانة']);
        $box = CashAccount::sole();
        $this->actingAs(User::factory()->create());

        $this->post('/expenses', [
            'expense_date' => '2026-12-14',
            'expense_category_id' => $category->id,
            'cash_account_id' => $box->id,
            'amount' => '1250.75',
            'description' => 'تغيير سير الخلاط',
            'paid_to' => 'ورشة الأمل',
        ])->assertRedirect('/expenses');

        $expense = Expense::sole();
        $this->assertSame('1250.75', $expense->amount);
        $this->assertSame('ورشة الأمل', $expense->paid_to);

        $this->put("/expenses/{$expense->id}", [
            'expense_date' => '2026-12-14',
            'expense_category_id' => $category->id,
            'cash_account_id' => $box->id,
            'amount' => '1300',
            'description' => 'تغيير سير الخلاط',
        ]);
        $this->assertSame('1300.00', $expense->fresh()->amount);
    }

    public function test_expense_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/expenses', ['amount' => '0', 'expense_category_id' => 999])
            ->assertSessionHasErrors(['expense_date', 'amount', 'expense_category_id', 'cash_account_id', 'description']);
    }

    public function test_new_expense_cannot_use_inactive_category_or_account_but_old_one_keeps_them(): void
    {
        $category = ExpenseCategory::factory()->create(['is_active' => false]);
        $box = CashAccount::factory()->create(['is_active' => false]);
        $this->actingAs(User::factory()->create());

        // مصروف جديد على بند وخزنة موقوفين: مرفوض
        $this->post('/expenses', [
            'expense_date' => '2026-12-14', 'expense_category_id' => $category->id,
            'cash_account_id' => $box->id, 'amount' => '100', 'description' => 'تجربة',
        ])->assertSessionHasErrors(['expense_category_id', 'cash_account_id']);

        // مصروف قديم كان عليهم قبل ما يتوقفوا: يتعدّل عادي
        $expense = Expense::factory()->create(['expense_category_id' => $category->id, 'cash_account_id' => $box->id]);
        $this->put("/expenses/{$expense->id}", [
            'expense_date' => '2026-12-14', 'expense_category_id' => $category->id,
            'cash_account_id' => $box->id, 'amount' => '200', 'description' => 'تجربة',
        ])->assertSessionHasNoErrors();
        $this->assertSame('200.00', $expense->fresh()->amount);
    }

    public function test_expenses_list_filters_and_totals_exactly(): void
    {
        $power = ExpenseCategory::factory()->create(['name' => 'كهربا']);
        $food = ExpenseCategory::factory()->create(['name' => 'بوفيه']);
        // 0.10 + 0.20 بالـ float بتطلع 0.30000000000000004، فبنتأكد إن الإجمالي مظبوط
        Expense::factory()->create(['expense_category_id' => $power->id, 'amount' => '0.10', 'expense_date' => '2026-12-01']);
        Expense::factory()->create(['expense_category_id' => $power->id, 'amount' => '0.20', 'expense_date' => '2026-12-10']);
        Expense::factory()->create(['expense_category_id' => $food->id, 'amount' => '999.00', 'expense_date' => '2026-12-10']);

        $this->actingAs(User::factory()->owner()->create());

        $this->get("/expenses?expense_category_id={$power->id}")
            ->assertOk()
            ->assertViewHas('total', '0.30');

        // فلتر التاريخ: من يوم 5 بس
        $this->get('/expenses?from=2026-12-05')->assertViewHas('total', '999.20');
    }

    public function test_forms_open_for_data_entry(): void
    {
        $expense = Expense::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/cash-accounts/create')->assertOk();
        $this->get("/cash-accounts/{$expense->cash_account_id}/edit")->assertOk();
        $this->get('/expense-categories/create')->assertOk();
        $this->get("/expense-categories/{$expense->expense_category_id}/edit")->assertOk();
        // فورم المصروف الجديد بيختار الخزنة الرئيسية لوحده
        $this->get('/expenses/create')->assertOk()
            ->assertViewHas('expense', fn ($e) => $e->cash_account_id === CashAccount::where('name', 'الخزنة الرئيسية')->value('id'));
        $this->get("/expenses/{$expense->id}/edit")->assertOk();
    }

    public function test_owner_can_view_but_not_add_or_edit(): void
    {
        $expense = Expense::factory()->create(['description' => 'مصروف للمالك']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/expenses')->assertOk()->assertSee('مصروف للمالك')->assertDontSee('+ مصروف جديد');
        $this->get('/cash-accounts')->assertOk()->assertSee('الخزنة الرئيسية');
        $this->get('/expense-categories')->assertOk();

        $this->get('/expenses/create')->assertForbidden();
        $this->post('/expenses', [])->assertForbidden();
        $this->put("/expenses/{$expense->id}", [])->assertForbidden();
        $this->post('/cash-accounts', [])->assertForbidden();
        $this->post('/expense-categories', [])->assertForbidden();
    }
}
