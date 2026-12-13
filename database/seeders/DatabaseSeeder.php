<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\MaterialUnit;
use App\Models\ExpenseCategory;
use App\Models\Material;
use App\Models\MixType;
use App\Models\User;
use Illuminate\Database\Seeder;

// الـ Seeder بيحط بيانات أولية في قاعدة البيانات
// بيشتغل بالأمر: php artisan db:seed
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate: لو المستخدم موجود ميعملوش تاني، فتقدر تشغّل الأمر أكتر من مرة بأمان
        User::firstOrCreate(['username' => 'entry'], [
            'name' => 'مدخل البيانات',
            'role' => UserRole::DataEntry,
            'password' => 'password', // ⚠️ غيّرها بعد أول دخول على أي جهاز حقيقي
        ]);

        User::firstOrCreate(['username' => 'owner'], [
            'name' => 'صاحب المحطة',
            'role' => UserRole::Owner,
            'password' => 'password', // ⚠️ غيّرها بعد أول دخول
        ]);

        // الخلطات المشهورة. الأسعار دي أمثلة للتجربة بس، عدّلها من شاشة الخلطات
        foreach (['250' => 1500, '300' => 1600, '350' => 1700] as $name => $price) {
            MixType::firstOrCreate(['name' => $name], ['default_price' => $price]);
        }

        // بنود مصروفات مشهورة عشان تبدأ بيها. تقدر تزوّد أو توقف من شاشة بنود المصروفات
        foreach (['كهربا', 'مية', 'صيانة', 'بوفيه وضيافة', 'إيجار', 'أدوات مكتبية', 'نثريات'] as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }

        // الخامات الأساسية لأي محطة خرسانة، بوحدتها المشهورة
        foreach (['أسمنت' => MaterialUnit::Ton, 'رمل' => MaterialUnit::CubicMeter, 'سن' => MaterialUnit::CubicMeter, 'إضافات' => MaterialUnit::Liter] as $name => $unit) {
            Material::firstOrCreate(['name' => $name], ['unit' => $unit]);
        }
    }
}
