<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول المشاريع: كل مشروع تبع عميل واحد، والعميل ممكن يكون له أكتر من مشروع
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            // العميل صاحب المشروع
            // constrained = لازم يكون رقم عميل موجود فعلًا في جدول customers
            // restrictOnDelete = ممنوع نمسح عميل ليه مشاريع، عشان حساباته متضيعش
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('name'); // اسم المشروع زي "عمارة شارع النصر"
            $table->string('location')->nullable(); // مكان الصب
            $table->text('notes')->nullable();
            $table->timestamps();

            // نفس العميل ميبقاش عنده مشروعين بنفس الاسم (عشان منتلخبطش وإحنا بنختار)
            $table->unique(['customer_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
