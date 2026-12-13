<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// جداول المرتبات: المسير الشهري وسطوره، وحركات المرتب (إضافي، غياب، حافز، خصم، سلفة)
return new class extends Migration
{
    public function up(): void
    {
        // مسير شهر: اتعمل مرة واحدة واتصرف من خزنة
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            // الشهر بالشكل "2026-12". unique = مسير واحد بس لكل شهر
            $table->string('month', 7)->unique();
            $table->date('pay_date')->index(); // يوم الصرف: الفلوس بتخرج من الخزنة اليوم ده
            $table->foreignId('cash_account_id')->constrained()->restrictOnDelete();
            $table->decimal('total_net', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // سطر لكل موظف في المسير = قسيمة مرتبه (الأرقام محفوظة وقت الصرف)
        Schema::create('payroll_lines', function (Blueprint $table) {
            $table->id();
            // cascadeOnDelete: لو المسير اتلغى، سطوره تتمسح معاه
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->decimal('base_salary', 12, 2);
            $table->decimal('overtime', 12, 2);
            $table->decimal('bonuses', 12, 2);
            $table->decimal('absence', 12, 2);
            $table->decimal('deductions', 12, 2);
            $table->decimal('advances', 12, 2);
            $table->decimal('net', 12, 2);
            $table->timestamps();

            $table->unique(['payroll_run_id', 'employee_id']);
        });

        Schema::create('payroll_entries', function (Blueprint $table) {
            $table->id();
            $table->date('entry_date')->index();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            // overtime / absence / bonus / deduction / advance (Enum PayrollEntryType)
            $table->string('type', 20);
            // عدد الساعات (للإضافي) أو الأيام (للغياب). فاضي للباقي
            $table->decimal('quantity', 8, 2)->nullable();
            // المبلغ دايمًا موجب. للإضافي والغياب بيتحسب ويتحفظ وقت التسجيل
            $table->decimal('amount', 12, 2);
            // الخزنة اللي السلفة خرجت منها (للسلفة بس)
            $table->foreignId('cash_account_id')->nullable()->constrained()->restrictOnDelete();
            // المسير اللي الحركة اتصرفت فيه. فاضي = لسه مفتوحة
            // nullOnDelete: لو المسير اتلغى، الحركة ترجع مفتوحة
            $table->foreignId('payroll_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_entries');
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
    }
};
