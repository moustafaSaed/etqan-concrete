<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول أنواع الخلطات (250، 300، 350...) ومعاها السعر العام للمتر
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mix_types', function (Blueprint $table) {
            $table->id();
            // اسم الخلطة زي "250". unique عشان منسجّلش نفس الخلطة مرتين بالغلط
            $table->string('name')->unique();
            // السعر العام للمتر المكعب. ده آخر اختيار لو مفيش سعر خاص للعميل أو المشروع
            // decimal(12, 2) = رقم بقرشين بالظبط. منستخدمش float عشان بيعمل أخطاء تقريب في الفلوس
            $table->decimal('default_price', 12, 2);
            // بدل ما نمسح خلطة بطّلنا نشتغل بيها (وليها نقلات قديمة)، بنوقفها بس
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mix_types');
    }
};
