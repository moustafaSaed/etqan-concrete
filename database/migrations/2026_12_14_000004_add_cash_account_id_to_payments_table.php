<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// بنربط دفعة العميل بالخزنة اللي الفلوس دخلتها
// (Migration جديد بدل ما نعدّل Migration المدفوعات، لأنه اتدمج في main خلاص)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // nullable: الشيك اللي لسه متصرفش مش في أي خزنة
            $table->foreignId('cash_account_id')->nullable()->after('method')->constrained()->restrictOnDelete();
        });

        // المدفوعات الكاش اللي اتسجّلت قبل كده: بنحطها في أول خزنة كاش (الخزنة الرئيسية)
        // عشان رصيد الخزنة يبقى فيه كل الكاش اللي دخل
        $mainBoxId = DB::table('cash_accounts')->where('type', 'cash')->orderBy('id')->value('id');
        if ($mainBoxId) {
            DB::table('payments')->where('method', 'cash')->update(['cash_account_id' => $mainBoxId]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_account_id');
        });
    }
};
