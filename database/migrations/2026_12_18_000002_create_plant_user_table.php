<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// (السيرفر المركزي) مين من المستخدمين يشوف أنهي محطة
// جدول وسيط (pivot): المالك ممكن يبقى عنده أكتر من محطة، والمحطة ممكن يشوفها أكتر من حد
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plant_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // نفس المستخدم مع نفس المحطة مرة واحدة بس
            $table->unique(['plant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_user');
    }
};
