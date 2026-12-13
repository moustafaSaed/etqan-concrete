<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// بنتأكد إن كل صلاحية بتعمل اللي المفروض تعمله
class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_entry_can_edit_data(): void
    {
        $user = User::factory()->create(); // الافتراضي مدخل بيانات

        $this->assertTrue($user->can('edit-data'));
    }

    public function test_owner_cannot_edit_data(): void
    {
        $owner = User::factory()->owner()->create();

        $this->assertFalse($owner->can('edit-data'));
    }

    public function test_dashboard_shows_the_right_role_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')->assertSee('إضافة وتعديل البيانات');

        $this->actingAs(User::factory()->owner()->create())
            ->get('/')->assertSee('الاطلاع على التقارير');
    }
}
