<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول التعديلات على حساب العميل: خصم للعميل، أو مبلغ زيادة عليه، أو تسوية
// الأنواع وأثر كل نوع على المديونية في App\Enums\AdjustmentType
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('adjustment_date')->index();
            $table->string('type');
            // المبلغ زي ما اتكتب. في الخصم والزيادة دايمًا موجب، وفي التسوية ممكن يبقى سالب
            $table->decimal('amount', 12, 2);
            // السبب إجباري: أي تعديل على الحساب لازم يبقى مفهوم ليه اتعمل
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_adjustments');
    }
};
