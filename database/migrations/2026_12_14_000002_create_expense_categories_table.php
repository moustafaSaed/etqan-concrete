<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول بنود المصروفات (كهربا، صيانة، بوفيه...)
// عشان نعرف الفلوس بتروح فين، ونطلع تقرير بكل بند
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // البند اللي مش هنستخدمه تاني بيتوقف، عشان ميظهرش في فورم المصروف الجديد
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
