<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول دفعات الموردين: فلوس خرجت من خزنة لمورد، بتقلّل اللي علينا له
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->date('payment_date')->index();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            // الخزنة أو حساب البنك اللي الفلوس خرجت منه. إجباري عشان رصيد الخزنة يفضل مظبوط
            $table->foreignId('cash_account_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2); // دايمًا موجب
            // كاش / تحويل / شيك (نفس Enum PaymentMethod بتاع دفعات العملاء)
            $table->string('method', 20);
            // رقم الشيك أو التحويل. اختياري
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
    }
};
