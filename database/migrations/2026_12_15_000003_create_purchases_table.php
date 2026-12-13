<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول المشتريات: كل سطر = خامة واحدة اشتريناها من مورد
// الشرا آجل دايمًا: بيزوّد اللي علينا للمورد، والدفع بيتسجّل لوحده في دفعات الموردين
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('purchase_date')->index();
            // restrictOnDelete: ممنوع مسح مورد أو خامة عليها مشتريات
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            // الإجمالي = الكمية × السعر، بيتحسب في الكنترولر ويتحفظ هنا
            $table->decimal('total', 12, 2);
            // رقم فاتورة المورد أو بون الاستلام. اختياري
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
