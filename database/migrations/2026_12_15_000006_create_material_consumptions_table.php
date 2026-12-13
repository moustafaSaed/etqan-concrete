<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// استهلاك الخامات من كل نقلة = كمية النقلة × وصفة الخلطة
// بيتحفظ هنا وقت تسجيل النقلة (snapshot زي السعر): لو الوصفة اتغيّرت بعدين، النقلات القديمة مش بتتأثر
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_consumptions', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete: الاستهلاك جزء من النقلة، فلو النقلة اتمسحت يتمسح معاها
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();

            $table->unique(['trip_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_consumptions');
    }
};
