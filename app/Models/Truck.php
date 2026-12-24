<?php

namespace App\Models;

use Database\Factories\TruckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// عربية (خلاط): نقلاتها وسولارها وصيانتها بتظهر في تقرير الأسطول
// الجدول: trucks ← شاشاته في: TruckController
#[Fillable(['plate_number', 'code', 'capacity_m3', 'is_active', 'notes'])]
class Truck extends Model
{
    /** @use HasFactory<TruckFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'capacity_m3' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // العربيات الشغالة بس، عشان الموقوفة متظهرش في فورم النقلة
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // الاسم اللي بيظهر في القوايم: "خلاط 3 (أ ب ج 123)" أو اللوحة بس لو مفيش كود
    public function label(): string
    {
        return $this->code ? "{$this->code} ({$this->plate_number})" : $this->plate_number;
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function fuelFills(): HasMany
    {
        return $this->hasMany(FuelFill::class);
    }
}
