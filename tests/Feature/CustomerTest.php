<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشات العملاء
class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_can_add_a_customer_with_notes(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->post('/customers', [
                'name' => 'المقاول حسن',
                'phone' => '01001234567',
                'address' => 'المنصورة',
                'notes' => 'بيدفع آخر كل شهر',
            ]);

        $customer = Customer::firstOrFail();
        // بعد الحفظ بيروح لصفحة العميل الجديد
        $response->assertRedirect("/customers/{$customer->id}");
        $this->assertSame('بيدفع آخر كل شهر', $customer->notes);
        // التليفون اتحفظ نص بالصفر اللي في أوله
        $this->assertSame('01001234567', $customer->phone);
    }

    public function test_only_name_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/customers', ['name' => ''])
            ->assertSessionHasErrors('name');

        // باقي الخانات اختيارية
        $this->post('/customers', ['name' => 'عميل من غير تليفون'])
            ->assertSessionHasNoErrors();
    }

    public function test_data_entry_can_edit_a_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'اسم قديم']);

        $this->actingAs(User::factory()->create())
            ->put("/customers/{$customer->id}", ['name' => 'اسم جديد'])
            ->assertRedirect("/customers/{$customer->id}");

        $this->assertSame('اسم جديد', $customer->fresh()->name);
    }

    public function test_search_by_name_or_phone(): void
    {
        Customer::factory()->create(['name' => 'أحمد علي', 'phone' => '0111']);
        Customer::factory()->create(['name' => 'محمود سعيد', 'phone' => '0122']);

        $this->actingAs(User::factory()->owner()->create());

        $this->get('/customers?q=أحمد')->assertSee('أحمد علي')->assertDontSee('محمود سعيد');
        $this->get('/customers?q=0122')->assertSee('محمود سعيد')->assertDontSee('أحمد علي');
    }

    public function test_customer_page_shows_his_projects_only(): void
    {
        $customer = Customer::factory()->create();
        Project::factory()->for($customer)->create(['name' => 'برج النيل']);
        Project::factory()->create(['name' => 'مشروع عميل تاني']); // تبع عميل مختلف

        $this->actingAs(User::factory()->owner()->create())
            ->get("/customers/{$customer->id}")
            ->assertOk()
            ->assertSee('برج النيل')
            ->assertDontSee('مشروع عميل تاني')
            ->assertDontSee('تعديل البيانات'); // المالك مش شايف أزرار التعديل
    }

    public function test_create_page_is_not_confused_with_customer_page(): void
    {
        // لو ترتيب الـ Routes غلط، /customers/create كانت هتدوّر على عميل رقمه "create"
        $this->actingAs(User::factory()->create())
            ->get('/customers/create')
            ->assertOk()
            ->assertSee('عميل جديد');
    }
}
