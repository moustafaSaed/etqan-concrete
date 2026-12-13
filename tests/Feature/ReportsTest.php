<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشات التقارير واللوحة الرئيسية
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_see_customer_statement(): void
    {
        $project = Project::factory()->create(['name' => 'برج النيل']);
        Trip::factory()->for($project)->withPump('1500.00')->create(['order_number' => '777', 'total' => '8000.00']);
        Payment::factory()->for($project->customer)->create(['amount' => '2000.00']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/customers/{$project->customer_id}/statement")
            ->assertOk()
            ->assertSee('أمر 777')
            ->assertSee('9,500.00')  // النقلة بالمضخة
            ->assertSee('7,500.00')  // الرصيد بعد الدفعة
            ->assertSee('على العميل 7,500.00');
    }

    public function test_project_statement_rejects_project_of_another_customer(): void
    {
        $customer = Customer::factory()->create();
        $foreignProject = Project::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/customers/{$customer->id}/statement?project_id={$foreignProject->id}")
            ->assertSessionHasErrors('project_id');
    }

    public function test_debts_report_sorts_biggest_first_and_hides_settled(): void
    {
        $small = Trip::factory()->create(['total' => '1000.00'])->project->customer;
        $big = Trip::factory()->create(['total' => '50000.00'])->project->customer;
        $settled = Trip::factory()->create(['total' => '3000.00'])->project->customer;
        Payment::factory()->for($settled)->create(['amount' => '3000.00']);
        $small->update(['name' => 'عميل صغير']);
        $big->update(['name' => 'عميل كبير']);
        $settled->update(['name' => 'عميل خالص']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/reports/debts')
            ->assertOk()
            ->assertSeeInOrder(['عميل كبير', 'عميل صغير']) // الأكبر فوق
            ->assertDontSee('عميل خالص')
            ->assertSee('51,000.00'); // الإجمالي
    }

    public function test_dashboard_shows_today_numbers_and_debts(): void
    {
        $project = Project::factory()->create();
        $project->customer->update(['name' => 'أكبر مديون']);
        // نقلتين النهارده + نقلة امبارح (متدخلش في أرقام النهارده)
        Trip::factory()->for($project)->create(['trip_date' => today(), 'quantity' => '8.50', 'total' => '12000.00']);
        Trip::factory()->for($project)->withPump('1500.00')->create(['trip_date' => today(), 'quantity' => '6.25', 'total' => '9000.00']);
        Trip::factory()->for($project)->create(['trip_date' => today()->subDay(), 'quantity' => '10.00', 'total' => '15000.00']);
        Payment::factory()->for($project->customer)->create(['payment_date' => today(), 'amount' => '4000.00']);

        $response = $this->actingAs(User::factory()->owner()->create())->get('/');

        $response->assertOk()
            ->assertSee('14.75 م³', false)   // 8.50 + 6.25
            ->assertSee('22,500.00 ج', false) // 12000 + 9000 + مضخة 1500
            ->assertSee('4,000.00 ج', false)  // المدفوعات
            ->assertSee('33,500.00 ج', false) // المديونية: 12000 + 10500 + 15000 − 4000
            ->assertSee('أكبر مديون');
        // عدد نقلات النهارده
        $this->assertSame(2, $response->viewData('todayTripsCount'));
    }
}
