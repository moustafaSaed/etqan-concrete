<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول السواقين. مبدئي دلوقتي، وهيترتبط بالمرتبات في مرحلة الرواتب
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // نص مش رقم عشان الصفر اللي في الأول
            $table->string('phone')->nullable();
            // سواق ساب الشغل: بنوقفه بدل ما نمسحه، عشان نقلاته القديمة
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
