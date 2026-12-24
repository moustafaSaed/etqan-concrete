<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// سطر في المسير = قسيمة مرتب موظف في شهر (الأرقام محفوظة وقت الصرف)
// الجدول: payroll_lines
#[Fillable(['payroll_run_id', 'employee_id', 'base_salary', 'overtime', 'bonuses', 'absence', 'deductions', 'advances', 'net'])]
class PayrollLine extends Model
{
    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'overtime' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'absence' => 'decimal:2',
            'deductions' => 'decimal:2',
            'advances' => 'decimal:2',
            'net' => 'decimal:2',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
