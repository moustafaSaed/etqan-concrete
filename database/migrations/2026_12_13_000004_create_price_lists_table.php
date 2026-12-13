<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الأسعار الخاصة: سعر متر لخلطة معيّنة، لعميل معيّن أو لمشروع معيّن
// - لو project_id فاضي: السعر ده لكل مشاريع العميل
// - لو project_id مليان: السعر ده للمشروع ده بس (وده بيكسب سعر العميل)
// ولو مفيش ولا ده ولا ده، البرنامج بياخد السعر العام من جدول mix_types
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete = ممنوع نمسح خلطة أو عميل أو مشروع ليهم أسعار خاصة
            $table->foreignId('mix_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // nullable = اختياري. فاضي يعني "السعر ده للعميل كله"
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            // سعر المتر المكعب. decimal(12, 2) زي كل الفلوس في البرنامج
            $table->decimal('price', 12, 2);
            $table->timestamps();

            // index بيسرّع البحث عن السعر وإحنا بنسجّل النقلة
            // (التكرار بنمنعه في الكنترولر، لأن SQLite بيعتبر كل NULL مختلف عن التاني
            // فـ unique هنا مكانتش هتمنع سعرين للعميل كله لنفس الخلطة)
            $table->index(['customer_id', 'mix_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_lists');
    }
};
