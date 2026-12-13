<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول العربيات (الخلاطات). مبدئي دلوقتي، وهيتوسّع في مرحلة الأسطول
// (سعة العربية، ساعات التشغيل، الجاز...)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trucks', function (Blueprint $table) {
            $table->id();
            // رقم اللوحة. unique عشان منسجّلش نفس العربية مرتين
            $table->string('plate_number')->unique();
            // اسم أو كود داخلي بتناديها بيه في المحطة، زي "خلاط 3". اختياري
            $table->string('code')->nullable();
            // عربية اتباعت أو عطلانة على طول: بنوقفها بدل ما نمسحها، عشان نقلاتها القديمة
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trucks');
    }
};
