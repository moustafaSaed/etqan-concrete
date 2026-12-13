<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول العملاء والمقاولين
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            // index بيخلّي البحث بالاسم أسرع لما العملاء يكتروا
            $table->string('name')->index();
            // التليفون نص مش رقم، عشان الصفر اللي في الأول (010...) ميضيعش
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            // ملاحظات حرة، اختيارية. text عشان ممكن تبقى طويلة
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
