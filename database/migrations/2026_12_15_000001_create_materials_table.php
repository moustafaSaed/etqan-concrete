<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الخامات: أسمنت، رمل، سن، إضافات...
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // الوحدة: ton / m3 / kg / liter / bag (Enum MaterialUnit)
            $table->string('unit', 20);
            // رصيد أول المدة: اللي كان في المخزن يوم ما بدأنا نستخدم البرنامج
            // 3 أرقام بعد العلامة عشان الطن محتاج دقة الكيلو (0.350 طن)
            $table->decimal('opening_stock', 12, 3)->default(0);
            // حد الطلب: لو الرصيد نزل عنه يبان بالأحمر. اختياري
            $table->decimal('reorder_level', 12, 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
