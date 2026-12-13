<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// جدول الخزن والحسابات: الأماكن اللي فلوس المحطة موجودة فيها
// (الخزنة الكاش، حساب البنك، محفظة...)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            // الاسم unique عشان منعملش خزنتين بنفس الاسم ونتلخبط بينهم
            $table->string('name')->unique();
            // خزنة كاش ولا بنك. القيم في App\Enums\CashAccountType
            $table->string('type');
            // الفلوس اللي كانت موجودة يوم ما بدأنا نسجّل على البرنامج
            // الرصيد بعد كده بيتحسب من الحركات، مش بيتخزّن
            $table->decimal('opening_balance', 12, 2)->default(0);
            // الخزنة اللي بطّلنا نستخدمها بتتوقف بدل ما تتمسح، عشان حركاتها القديمة
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // بنعمل "الخزنة الرئيسية" من الأول، عشان أي محطة تبدأ تشتغل على طول
        // ومدفوعات الكاش القديمة يبقى ليها خزنة تتربط بيها في الخطوة الجاية
        DB::table('cash_accounts')->insert([
            'name' => 'الخزنة الرئيسية',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_accounts');
    }
};
