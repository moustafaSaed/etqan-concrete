<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول النقلات: كل نقلة خرسانة طلعت من المحطة لمشروع
// ده أهم جدول في الحسابات: منه بتتعمل الفواتير والمديونيات
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            // رقم أمر الشغل المكتوب على الورق. unique عشان متتسجّلش نفس النقلة مرتين
            $table->string('order_number')->unique();
            // تاريخ النقلة. index عشان التقارير بتدوّر بالتاريخ كتير
            $table->date('trip_date')->index();

            // المشروع. ومن المشروع بنعرف العميل، فمش محتاجين نخزّن العميل هنا تاني
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('mix_type_id')->constrained()->restrictOnDelete();

            // الكمية بالمتر المكعب: decimal(8, 2) زي ما متفقين في القواعد
            $table->decimal('quantity', 8, 2);
            // سعر المتر وقت النقلة (snapshot): بيتحسب ويتحفظ هنا مرة واحدة
            // لو الأسعار اتغيّرت بعدين، النقلة دي مش هتتأثر
            $table->decimal('unit_price', 12, 2);
            // true = السعر ده اتكتب بالإيد في النقلة دي (مش من قايمة الأسعار)
            // بنحفظها عشان يبان في القوايم والكشوف إن السعر استثنائي
            $table->boolean('price_is_manual')->default(false);
            // إجمالي الخرسانة = الكمية × سعر المتر. بنحفظه عشان التقارير متحسبهوش كل مرة
            $table->decimal('total', 12, 2);

            $table->foreignId('truck_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();

            // المضخة اختيارية. لو مفيش مضخة، pump_price بيفضل فاضي (NULL)
            $table->boolean('has_pump')->default(false);
            $table->decimal('pump_price', 12, 2)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
