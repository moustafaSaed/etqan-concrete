<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// تسوية الجرد: لما تعدّ المخزن والرقم يطلع مختلف عن البرنامج
// موجب = لقينا أكتر، سالب = لقينا أقل (هالك، فرق وزن...)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->date('adjustment_date')->index();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            // بالإشارة: + أو −
            $table->decimal('quantity', 12, 3);
            // السبب إجباري، عشان نعرف بعدين الفرق ده جه منين
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
