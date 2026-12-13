<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الوارد والمنصرف اليدوي: فلوس دخلت أو خرجت من الخزنة
// ومش دفعة عميل ولا مصروف (صاحب المحطة حط أو سحب فلوس، تصحيح جرد...)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date')->index();
            $table->foreignId('cash_account_id')->constrained()->restrictOnDelete();
            // وارد ولا منصرف. القيم في App\Enums\CashDirection
            $table->string('direction');
            $table->decimal('amount', 12, 2); // دايمًا موجب، والاتجاه بيحدد بيزوّد ولا بيقلّل
            // البيان إجباري: لازم نعرف الفلوس دي جت منين أو راحت فين
            $table->string('description');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
