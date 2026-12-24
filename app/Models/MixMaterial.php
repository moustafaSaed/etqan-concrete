<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// سطر في وصفة خلطة: خامة واحدة وكميتها لكل متر مكعب
// الجدول: mix_materials
#[Fillable(['mix_type_id', 'material_id', 'quantity_per_m3'])]
class MixMaterial extends Model
{
    protected function casts(): array
    {
        return ['quantity_per_m3' => 'decimal:3'];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
