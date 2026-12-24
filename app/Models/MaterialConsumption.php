<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// استهلاك خامة واحدة في نقلة واحدة. بيتعمل لوحده من MaterialStock::recordConsumption
// الجدول: material_consumptions
#[Fillable(['trip_id', 'material_id', 'quantity'])]
class MaterialConsumption extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
