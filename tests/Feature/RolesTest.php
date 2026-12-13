<?php

namespace Tests\Feature;

use App\Models\AccountAdjustment;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\MixType;
use App\Models\Payment;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    // المالك ميقدرش يفتح أي فورم إضافة أو تعديل، ولا يبعت بيانات حتى لو كتب الرابط بإيده
    // dataProvider = نفس التيست بيشتغل على كل رابط من الروابط اللي تحت
    #[DataProvider('writeRequests')]
    public function test_owner_cannot_add_or_edit(string $method, string $url): void
    {
        MixType::factory()->create();   // رقم 1
        Project::factory()->create();   // بيعمل عميل رقم 1 ومشروع رقم 1
        PriceList::factory()->create(); // سعر خاص رقم 1
        Truck::factory()->create();     // عربية رقم 1
        Driver::factory()->create();    // سواق رقم 1
        Trip::factory()->create();      // نقلة رقم 1
        Invoice::factory()->create();   // فاتورة رقم 1
        Payment::factory()->create();   // دفعة رقم 1
        AccountAdjustment::factory()->create(); // تعديل رقم 1

        $this->actingAs(User::factory()->owner()->create())
            ->call($method, $url, ['name' => 'أي حاجة'])
            ->assertForbidden(); // 403 = ممنوع
    }

    public static function writeRequests(): array
    {
        return [
            'فورم خلطة جديدة' => ['GET', '/mix-types/create'],
            'حفظ خلطة' => ['POST', '/mix-types'],
            'فورم تعديل خلطة' => ['GET', '/mix-types/1/edit'],
            'تعديل خلطة' => ['PUT', '/mix-types/1'],
            'فورم عميل جديد' => ['GET', '/customers/create'],
            'حفظ عميل' => ['POST', '/customers'],
            'فورم تعديل عميل' => ['GET', '/customers/1/edit'],
            'تعديل عميل' => ['PUT', '/customers/1'],
            'فورم مشروع جديد' => ['GET', '/projects/create'],
            'حفظ مشروع' => ['POST', '/projects'],
            'فورم تعديل مشروع' => ['GET', '/projects/1/edit'],
            'تعديل مشروع' => ['PUT', '/projects/1'],
            'فورم سعر خاص جديد' => ['GET', '/price-lists/create'],
            'حفظ سعر خاص' => ['POST', '/price-lists'],
            'فورم تعديل سعر خاص' => ['GET', '/price-lists/1/edit'],
            'تعديل سعر خاص' => ['PUT', '/price-lists/1'],
            'مسح سعر خاص' => ['DELETE', '/price-lists/1'],
            'فورم عربية جديدة' => ['GET', '/trucks/create'],
            'حفظ عربية' => ['POST', '/trucks'],
            'فورم تعديل عربية' => ['GET', '/trucks/1/edit'],
            'تعديل عربية' => ['PUT', '/trucks/1'],
            'فورم سواق جديد' => ['GET', '/drivers/create'],
            'حفظ سواق' => ['POST', '/drivers'],
            'فورم تعديل سواق' => ['GET', '/drivers/1/edit'],
            'تعديل سواق' => ['PUT', '/drivers/1'],
            'فورم نقلة جديدة' => ['GET', '/trips/create'],
            'حساب سعر النقلة' => ['GET', '/trips/pricing'],
            'حفظ نقلة' => ['POST', '/trips'],
            'فورم تعديل نقلة' => ['GET', '/trips/1/edit'],
            'تعديل نقلة' => ['PUT', '/trips/1'],
            'فورم فاتورة جديدة' => ['GET', '/invoices/create'],
            'حفظ فاتورة' => ['POST', '/invoices'],
            'فورم تعديل فاتورة' => ['GET', '/invoices/1/edit'],
            'تعديل فاتورة' => ['PUT', '/invoices/1'],
            'إلغاء فاتورة' => ['DELETE', '/invoices/1'],
            'فورم دفعة جديدة' => ['GET', '/payments/create'],
            'حفظ دفعة' => ['POST', '/payments'],
            'فورم تعديل دفعة' => ['GET', '/payments/1/edit'],
            'تعديل دفعة' => ['PUT', '/payments/1'],
            'فورم تعديل جديد على الحساب' => ['GET', '/adjustments/create'],
            'حفظ تعديل على الحساب' => ['POST', '/adjustments'],
            'فورم تعديل حركة على الحساب' => ['GET', '/adjustments/1/edit'],
            'تعديل حركة على الحساب' => ['PUT', '/adjustments/1'],
        ];
    }
}
