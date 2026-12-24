<?php

namespace App\Models;

use App\Enums\MaterialUnit;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// خامة (أسمنت، رمل...). رصيد المخزن مش متخزّن هنا، بيتحسب من الحركات
// الجدول: materials ← شاشاته في: MaterialController
#[Fillable(['name', 'unit', 'opening_stock', 'reorder_level', 'is_active', 'notes'])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'unit' => MaterialUnit::class,
            // decimal:3 = بيرجع نص زي "12.500"
            'opening_stock' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    // الخامات الشغالة بس، عشان الموقوفة متظهرش في الفورمات الجديدة
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
