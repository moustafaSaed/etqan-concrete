<?php

namespace Tests\Feature;

use App\Models\MixType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشات أنواع الخلطات
class MixTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_everyone_can_see_the_list(): void
    {
        MixType::factory()->create(['name' => '300', 'default_price' => 1600]);

        // المالك يقدر يشوف القايمة والسعر مكتوب بفواصل الآلاف
        $this->actingAs(User::factory()->owner()->create())
            ->get('/mix-types')
            ->assertOk()
            ->assertSee('300')
            ->assertSee('1,600.00')
            ->assertDontSee('خلطة جديدة'); // ومش شايف زرار الإضافة
    }

    public function test_data_entry_can_add_a_mix_type(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/mix-types', ['name' => '350', 'default_price' => '1750.50', 'is_active' => '1'])
            ->assertRedirect('/mix-types');

        // نتأكد إن السطر اتحفظ في قاعدة البيانات بالسعر بالظبط (بالقروش)
        $this->assertDatabaseHas('mix_types', ['name' => '350', 'default_price' => '1750.50', 'is_active' => true]);
    }

    public function test_data_entry_can_edit_price_and_deactivate(): void
    {
        $mixType = MixType::factory()->create(['name' => '250', 'default_price' => 1500]);

        // مبعتناش is_active = الـ checkbox مش متعلّم عليه = الخلطة تتوقف
        $this->actingAs(User::factory()->create())
            ->put("/mix-types/{$mixType->id}", ['name' => '250', 'default_price' => '1550'])
            ->assertRedirect('/mix-types');

        // fresh() بيقرا الخلطة تاني من قاعدة البيانات بعد التعديل
        $mixType = $mixType->fresh();
        $this->assertSame('1550.00', $mixType->default_price);
        $this->assertFalse($mixType->is_active);
    }

    public function test_name_must_be_unique_and_price_valid(): void
    {
        MixType::factory()->create(['name' => '300']);

        $this->actingAs(User::factory()->create())
            ->post('/mix-types', ['name' => '300', 'default_price' => '-5'])
            ->assertSessionHasErrors(['name', 'default_price']);

        // أكتر من رقمين بعد العلامة مرفوض، عشان الفلوس بالقرش بالظبط
        $this->post('/mix-types', ['name' => '400', 'default_price' => '10.555'])
            ->assertSessionHasErrors('default_price');

        $this->assertSame(1, MixType::count()); // محدش اتحفظ غلط
    }

    public function test_error_messages_are_in_arabic(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/mix-types', [])
            ->assertSessionHasErrors(['name' => 'خانة الاسم مطلوبة.']);
    }

    public function test_editing_same_mix_keeps_its_name_allowed(): void
    {
        // وإحنا بنعدّل خلطة من غير ما نغيّر اسمها، متتعتبرش مكررة مع نفسها
        $mixType = MixType::factory()->create(['name' => '300']);

        $this->actingAs(User::factory()->create())
            ->put("/mix-types/{$mixType->id}", ['name' => '300', 'default_price' => '1700', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
    }

    public function test_active_scope_hides_inactive_mixes(): void
    {
        MixType::factory()->create(['name' => '250']);
        MixType::factory()->inactive()->create(['name' => '200']);

        $this->assertSame(['250'], MixType::active()->pluck('name')->all());
    }
}
