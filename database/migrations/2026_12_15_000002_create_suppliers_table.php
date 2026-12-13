<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الموردين: اللي بنشتري منهم الخامات
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            // رصيد أول المدة: اللي كان علينا للمورد يوم ما بدأنا نستخدم البرنامج
            $table->decimal('opening_balance', 12, 2)->default(0);
            // مورد بطّلنا نتعامل معاه: بنوقفه بدل ما نمسحه، عشان مشترياته القديمة
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
