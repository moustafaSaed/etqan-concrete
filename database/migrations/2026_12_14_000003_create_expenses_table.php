<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول المصروفات: كل فلوس خرجت من خزنة على بند من البنود
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date')->index();
            // restrictOnDelete: ممنوع مسح بند أو خزنة عليها مصروفات
            $table->foreignId('expense_category_id')->constrained()->restrictOnDelete();
            // الخزنة اللي الفلوس خرجت منها
            $table->foreignId('cash_account_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2); // دايمًا موجب
            // اتدفع لمين (الكهربائي، شركة الكهربا...). اختياري
            $table->string('paid_to')->nullable();
            // البيان: المصروف ده على إيه بالظبط
            $table->string('description');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
