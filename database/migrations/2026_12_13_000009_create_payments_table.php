<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول المدفوعات: الفلوس اللي العميل دفعها (بتقلّل مديونيته)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // اختياري: لو الدفعة دي على حساب مشروع معيّن
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 12, 2); // دايمًا موجب
            // كاش / تحويل / شيك. القيم في App\Enums\PaymentMethod
            $table->string('method');
            // رقم الشيك أو رقم التحويل. اختياري
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
