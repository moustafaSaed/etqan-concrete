<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// موظف: ليه مرتب شهري وسعر ساعة إضافي، وحركات مرتب (إضافي، غياب، حافز، خصم، سلفة)
// الجدول: employees ← شاشاته في: EmployeeController
#[Fillable(['name', 'job_title', 'phone', 'hire_date', 'monthly_salary', 'overtime_hour_rate', 'driver_id', 'is_active', 'notes'])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'monthly_salary' => 'decimal:2',
            'overtime_hour_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // السواق المرتبط بالموظف ده (لو هو سواق)
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function payrollEntries(): HasMany
    {
        return $this->hasMany(PayrollEntry::class);
    }

    public function payrollLines(): HasMany
    {
        return $this->hasMany(PayrollLine::class);
    }
}
