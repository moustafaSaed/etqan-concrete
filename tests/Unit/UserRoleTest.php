<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

// Unit Test = بنجرّب حتة كود صغيرة لوحدها، من غير قاعدة بيانات ولا صفحات
class UserRoleTest extends TestCase
{
    public function test_roles_have_arabic_labels(): void
    {
        $this->assertSame('مدخل بيانات', UserRole::DataEntry->label());
        $this->assertSame('المالك', UserRole::Owner->label());
    }

    public function test_role_is_read_from_its_database_value(): void
    {
        // القيمة المتخزنة في قاعدة البيانات نص، والـ Enum بيحوّلها للصلاحية الصح
        $this->assertSame(UserRole::Owner, UserRole::from('owner'));
    }
}
