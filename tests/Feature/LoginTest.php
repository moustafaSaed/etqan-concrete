<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Feature Test = بنجرّب البرنامج كأننا مستخدم بيفتح الصفحات ويبعت فورمات
class LoginTest extends TestCase
{
    // RefreshDatabase بيعمل قاعدة بيانات نضيفة في الذاكرة لكل تيست،
    // فالتيستات متأثرش على بعض ومتلمسش بياناتك الحقيقية
    use RefreshDatabase;

    public function test_login_page_opens(): void
    {
        $this->get('/login')
            ->assertOk()              // الصفحة فتحت (كود 200)
            ->assertSee('اسم المستخدم'); // وفيها خانة اسم المستخدم
    }

    public function test_guest_is_sent_to_login(): void
    {
        // لو حد مش داخل فتح الرئيسية، لازم يتحوّل لصفحة الدخول
        $this->get('/')->assertRedirect('/login');
    }

    public function test_user_can_login_with_correct_password(): void
    {
        // نعمل مستخدم وهمي (كلمة السر الافتراضية في الـ Factory هي password)
        $user = User::factory()->create(['username' => 'ahmed']);

        $this->post('/login', ['username' => 'ahmed', 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user); // نتأكد إنه دخل فعلًا
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['username' => 'ahmed']);

        $this->post('/login', ['username' => 'ahmed', 'password' => 'wrong'])
            ->assertSessionHasErrors('username'); // ظهرت رسالة غلط

        $this->assertGuest(); // ومدخلش
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['username' => 'ahmed']);

        $this->post('/login', ['username' => 'ahmed', 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        // actingAs = اعتبر المستخدم ده داخل بالفعل
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
