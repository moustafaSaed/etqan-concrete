<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// الـ Migration ده ملف بيوصف شكل الجدول في قاعدة البيانات
// لما تشغّل php artisan migrate، Laravel بينفّذ دالة up وبيعمل الجداول
return new class extends Migration
{
    public function up(): void
    {
        // جدول المستخدمين: كل واحد هيفتح البرنامج ليه سطر هنا
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // رقم تلقائي لكل مستخدم
            $table->string('name'); // الاسم اللي بيظهر في البرنامج
            $table->string('username')->unique(); // اسم الدخول، ومينفعش يتكرر بين مستخدمين
            $table->string('role')->default('data_entry'); // الصلاحية: data_entry (مدخل بيانات) أو owner (مالك للاطلاع)
            $table->boolean('is_active')->default(true); // نقدر نوقف مستخدم من غير ما نمسحه
            $table->string('password'); // كلمة السر بتتخزن متشفّرة، مش زي ما اتكتبت
            $table->rememberToken(); // لخاصية "افتكرني"
            $table->timestamps(); // created_at و updated_at بيتملوا تلقائي
        });

        // جدول الجلسات: Laravel بيسجل فيه مين فاتح البرنامج دلوقتي
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    // دالة down بتعكس اللي عملته up، بنستخدمها لو عايزين نرجع خطوة لورا
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
