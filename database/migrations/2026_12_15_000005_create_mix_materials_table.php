<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// وصفة الخلطة: كل خلطة محتاجة كام من كل خامة في المتر المكعب
// مثلًا خلطة 350: 0.350 طن أسمنت، 0.400 م³ رمل، 0.800 م³ سن
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mix_materials', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete هنا عادي: الوصفة إعدادات، ولو الخلطة اتمسحت (مش بيحصل) وصفتها تتمسح معاها
            $table->foreignId('mix_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            // الكمية لكل متر مكعب خرسانة، بوحدة الخامة نفسها
            $table->decimal('quantity_per_m3', 10, 3);
            $table->timestamps();

            // الخامة متتكتبش مرتين في نفس الوصفة
            $table->unique(['mix_type_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mix_materials');
    }
};
