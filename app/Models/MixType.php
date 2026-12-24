<?php

namespace App\Models;

use Database\Factories\MixTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// نوع خلطة (250، 300، 350...) والسعر العام للمتر بتاعها
// الجدول: mix_types ← شاشاته في: MixTypeController
#[Fillable(['name', 'default_price', 'is_active'])]
class MixType extends Model
{
    /** @use HasFactory<MixTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            // decimal:2 = السعر بيرجع نص زي "1250.00" مش float، عشان الفلوس متتقرّبش غلط
            'default_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    // Scope = فلتر جاهز. MixType::active()->get() بيجيب الخلطات الشغالة بس
    // هنستخدمه بعدين في شاشة النقلة عشان الخلطات الموقوفة متظهرش في الاختيارات
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    // وصفة الخلطة: الخامات اللي بتدخل فيها وكمية كل واحدة لكل متر مكعب
    public function recipe(): HasMany
    {
        return $this->hasMany(MixMaterial::class);
    }
}
