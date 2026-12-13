<?php

namespace App\Models;

use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// سواق. مبدئي لحد مرحلة الرواتب
#[Fillable(['name', 'phone', 'is_active'])]
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    // السواقين الشغالين بس، عشان اللي ساب الشغل ميظهرش في فورم النقلة
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
