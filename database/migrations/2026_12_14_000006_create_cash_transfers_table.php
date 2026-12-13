<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جدول التحويلات بين الخزن (مثلًا إيداع كاش من الخزنة في البنك)
// حركة واحدة بتطلع من خزنة وتدخل التانية بنفس المبلغ، فإجمالي فلوس المحطة ميتغيّرش
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transfers', function (Blueprint $table) {
            $table->id();
            $table->date('transfer_date')->index();
            // constrained('cash_accounts') لأن اسم العمود مش بيقول اسم الجدول لوحده
            $table->foreignId('from_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transfers');
    }
};
