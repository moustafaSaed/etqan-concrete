<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الموظفين: كل اللي بياخدوا مرتب من المحطة (سواقين، عمال، إداريين...)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('job_title')->nullable(); // الوظيفة: سواق، عامل خلاطة، محاسب...
            $table->string('phone')->nullable();
            $table->date('hire_date')->nullable();
            $table->decimal('monthly_salary', 12, 2);
            // سعر ساعة الإضافي بالجنيه (بيتكتب يدوي لكل موظف)
            $table->decimal('overtime_hour_rate', 12, 2)->default(0);
            // لو الموظف ده سواق متسجّل في النقلات. unique عشان السواق يبقى موظف واحد بس
            $table->foreignId('driver_id')->nullable()->unique()->constrained()->restrictOnDelete();
            // موظف ساب الشغل: بنوقفه بدل ما نمسحه، عشان مرتباته القديمة
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
