<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جداول المزامنة. فيه جداول لجهاز المحطة وجداول للسيرفر المركزي
// بنعملهم كلهم في الوضعين عشان نفس الكود يشتغل في أي مكان، والجدول اللي مش مستخدم بيفضل فاضي
return new class extends Migration
{
    public function up(): void
    {
        // ===== جهاز المحطة =====

        // آخر وقت تعديل اتبعت لكل جدول. المرة الجاية بنبعت اللي اتعدّل من بعده بس
        Schema::create('sync_cursors', function (Blueprint $table) {
            $table->id();
            $table->string('table_name')->unique();
            // أكبر updated_at اتبعت من الجدول ده
            $table->dateTime('last_updated_at')->nullable();
            $table->timestamps();
        });

        // سجل محاولات المزامنة: عشان نعرف آخر مرة نجحت إمتى، ولو فشلت فشلت ليه
        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            // running / success / failed (Enum SyncStatus)
            $table->string('status', 20)->index();
            // كام سطر اتبعت في المحاولة دي
            $table->unsignedInteger('rows_sent')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
        });

        // ===== السيرفر المركزي =====

        // المحطات اللي بتبعتلنا
        Schema::create('plants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // كود قصير ثابت للمحطة (مثلًا cairo-1)
            $table->string('code', 50)->unique();
            // مفتاح المحطة متشفّر بـ sha256. المفتاح نفسه مش متخزّن في أي حتة على السيرفر
            $table->string('token_hash', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_synced_at')->nullable();
            // الملخص اللي المحطة حسبته (مديونيات، خزنة، مبيعات...) بيتعرض في لوحة المالك
            $table->json('summary')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // نسخة من كل سطر جالنا من أي محطة. البيانات نفسها محفوظة JSON
        // ليه مش نفس جداول المحطة؟ عشان كل محطة ليها أرقام (id) بتاعتها، ولو حطيناهم في جدول واحد هيتلخبطوا
        Schema::create('synced_records', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete: لو المحطة اتمسحت، بياناتها تتمسح معاها
            $table->foreignId('plant_id')->constrained()->cascadeOnDelete();
            $table->string('table_name', 64);
            // رقم السطر في المحطة نفسها
            $table->unsignedBigInteger('record_id');
            $table->json('data');
            $table->timestamps();

            // السطر الواحد ليه مكان واحد بس: لو اتبعت تاني بنكتب فوقه (upsert)
            $table->unique(['plant_id', 'table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('synced_records');
        Schema::dropIfExists('plants');
        Schema::dropIfExists('sync_runs');
        Schema::dropIfExists('sync_cursors');
    }
};
