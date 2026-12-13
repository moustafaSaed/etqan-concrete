<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول تموين السولار: كل مرة عربية بتفوّل
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_fills', function (Blueprint $table) {
            $table->id();
            $table->date('fill_date')->index();
            $table->foreignId('truck_id')->constrained()->restrictOnDelete();
            $table->decimal('liters', 10, 2);
            $table->decimal('price_per_liter', 12, 2);
            // الإجمالي = اللترات × السعر، بيتحسب في الكنترولر ويتحفظ هنا
            $table->decimal('total', 12, 2);
            // عداد الكيلومترات وقت التفويل (اختياري)
            $table->unsignedInteger('odometer')->nullable();
            // اتدفع إزاي: واحدة بس من الاتنين دول بتتملي (الكنترولر بيتأكد)
            // كاش من خزنة ← بيقلّل الخزنة
            $table->foreignId('cash_account_id')->nullable()->constrained()->restrictOnDelete();
            // آجل على مورد (البنزينة) ← بيزوّد اللي علينا للمورد
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('expenses', function (Blueprint $table) {
            // العربية اللي المصروف ده عليها (صيانة، كاوتش...). اختياري
            $table->foreignId('truck_id')->nullable()->after('cash_account_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('truck_id');
        });
        Schema::dropIfExists('fuel_fills');
    }
};
