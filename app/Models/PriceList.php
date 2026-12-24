<?php

namespace App\Models;

use Database\Factories\PriceListFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// سعر خاص: سعر متر لخلطة معيّنة لعميل (كل مشاريعه) أو لمشروع واحد بس
// اختيار السعر الصح للنقلة موجود في App\Support\TripPricing::unitPrice
// الجدول: price_lists ← شاشاته في: PriceListController
#[Fillable(['mix_type_id', 'customer_id', 'project_id', 'price'])]
class PriceList extends Model
{
    /** @use HasFactory<PriceListFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', // نص زي "1450.00" مش float
        ];
    }

    public function mixType(): BelongsTo
    {
        return $this->belongsTo(MixType::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // ممكن يبقى null لو السعر للعميل كله
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
