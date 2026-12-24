<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشات المشاريع
class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_can_add_a_project_to_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/projects', [
                'customer_id' => $customer->id,
                'name' => 'فيلا التجمع',
                'location' => 'التجمع الخامس',
                'notes' => 'الصب الصبح بدري',
            ])
            ->assertRedirect("/customers/{$customer->id}");

        // العلاقة شغالة: مشاريع العميل فيها المشروع الجديد
        $this->assertSame(['فيلا التجمع'], $customer->projects()->pluck('name')->all());
        $this->assertSame('الصب الصبح بدري', $customer->projects()->first()->notes);
    }

    public function test_customer_must_exist(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/projects', ['customer_id' => 999, 'name' => 'مشروع'])
            ->assertSessionHasErrors('customer_id');
    }

    public function test_project_name_is_unique_per_customer_only(): void
    {
        $first = Customer::factory()->create();
        $second = Customer::factory()->create();
        Project::factory()->for($first)->create(['name' => 'العمارة']);

        $this->actingAs(User::factory()->create());

        // نفس العميل ومشروع بنفس الاسم = مرفوض
        $this->post('/projects', ['customer_id' => $first->id, 'name' => 'العمارة'])
            ->assertSessionHasErrors('name');

        // عميل تاني عادي يبقى عنده مشروع بنفس الاسم
        $this->post('/projects', ['customer_id' => $second->id, 'name' => 'العمارة'])
            ->assertSessionHasNoErrors();
    }

    public function test_project_can_be_moved_and_edited(): void
    {
        $project = Project::factory()->create(['name' => 'قديم']);
        $newCustomer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put("/projects/{$project->id}", ['customer_id' => $newCustomer->id, 'name' => 'جديد'])
            ->assertRedirect("/customers/{$newCustomer->id}");

        $project = $project->fresh();
        $this->assertSame('جديد', $project->name);
        $this->assertTrue($project->customer->is($newCustomer));
    }

    public function test_create_form_preselects_customer_from_link(): void
    {
        $customer = Customer::factory()->create(['name' => 'عميل مختار']);

        // الرابط اللي في صفحة العميل بيبعت customer_id، فلازم يبقى مختار في القايمة
        $this->actingAs(User::factory()->create())
            ->get("/projects/create?customer_id={$customer->id}")
            ->assertOk()
            ->assertSee('value="'.$customer->id.'" selected', false);
    }

    public function test_customer_with_projects_cannot_be_deleted(): void
    {
        // حماية من قاعدة البيانات نفسها: مسح عميل ليه مشاريع ممنوع، عشان حساباته متضيعش
        $project = Project::factory()->create();

        $this->expectException(QueryException::class);
        $project->customer->delete();
    }

    public function test_projects_list_shows_customer_name(): void
    {
        $customer = Customer::factory()->create(['name' => 'شركة البناء']);
        Project::factory()->for($customer)->create(['name' => 'مول']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/projects')
            ->assertOk()
            ->assertSee('مول')
            ->assertSee('شركة البناء');
    }

    // المشروع اللي عليه حسابات مينفعش يتنقل لعميل تاني:
    // نقلاته كانت هتروح للعميل الجديد، ودفعته تفضل عند القديم، فالمديونيتين يبقوا غلط
    public function test_project_with_account_movements_cannot_move_to_another_customer(): void
    {
        $this->actingAs(User::factory()->create());
        $other = Customer::factory()->create();

        $withTrip = Trip::factory()->create()->project;
        $withPayment = Project::factory()->create();
        Payment::factory()->create(['customer_id' => $withPayment->customer_id, 'project_id' => $withPayment->id]);

        foreach ([$withTrip, $withPayment] as $project) {
            $this->put("/projects/{$project->id}", ['customer_id' => $other->id, 'name' => $project->name])
                ->assertSessionHasErrors('customer_id');
            $this->assertNotSame($other->id, $project->fresh()->customer_id);

            // تعديل الاسم عند نفس العميل عادي
            $this->put("/projects/{$project->id}", ['customer_id' => $project->customer_id, 'name' => 'اسم جديد'])
                ->assertSessionHasNoErrors();
        }
    }
}
