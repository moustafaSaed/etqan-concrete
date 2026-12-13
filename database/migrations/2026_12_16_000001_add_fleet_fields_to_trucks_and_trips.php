<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// المرحلة الرابعة: خانات جديدة للعربيات والنقلات
// Migration جديد (مش تعديل القديم) لأن القديم اتدمج في main خلاص
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trucks', function (Blueprint $table) {
            // سعة العربية بالمتر المكعب (اختياري)
            $table->decimal('capacity_m3', 8, 2)->nullable()->after('code');
            $table->text('notes')->nullable()->after('is_active');
        });

        Schema::table('trips', function (Blueprint $table) {
            // ساعات تشغيل العربية في النقلة دي (اختياري)
            $table->decimal('operating_hours', 6, 2)->nullable()->after('driver_id');
        });
    }

    public function down(): void
    {
        Schema::table('trucks', function (Blueprint $table) {
            $table->dropColumn(['capacity_m3', 'notes']);
        });
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn('operating_hours');
        });
    }
};
