<?php

namespace App\Models;

use Database\Factories\StockAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// تسوية جرد: كمية بالإشارة (+ لقينا أكتر، − لقينا أقل) وسببها
// الجدول: stock_adjustments ← شاشاته في: StockAdjustmentController
#[Fillable(['adjustment_date', 'material_id', 'quantity', 'reason', 'notes'])]
class StockAdjustment extends Model
{
    /** @use HasFactory<StockAdjustmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'quantity' => 'decimal:3',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
