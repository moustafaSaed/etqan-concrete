<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول الفواتير: الفاتورة بتجمّع نقلات عميل (أو مشروع) في فترة معيّنة في ورقة واحدة
// ملاحظة مهمة: الفاتورة مش بتزوّد المديونية. المديونية جاية من النقلات نفسها،
// والفاتورة مجرد ورقة بتلمّ النقلات عشان تتبعت للعميل
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id(); // رقم الفاتورة هو الـ id نفسه
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // اختياري: فاتورة لمشروع واحد بس، أو فاضي = كل مشاريع العميل
            $table->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('invoice_date')->index();
            // الفترة اللي النقلات اتجمعت منها
            $table->date('period_from');
            $table->date('period_to');
            // إجمالي الفاتورة = الخرسانة + المضخات للنقلات اللي فيها. بيتحسب وقت الإنشاء
            $table->decimal('total', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // كل نقلة بتدخل في فاتورة واحدة بس، فبنحط رقم الفاتورة جوه النقلة
        // nullable = النقلة اللي لسه متفوترتش بيبقى invoice_id بتاعها فاضي
        Schema::table('trips', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('driver_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::dropIfExists('invoices');
    }
};
