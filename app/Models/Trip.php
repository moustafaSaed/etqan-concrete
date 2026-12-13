<?php

namespace App\Models;

use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// نقلة خرسانة لمشروع
// unit_price و total بيتحسبوا في الكنترولر وقت الحفظ (مش من الفورم)، عشان محدش يكتبهم غلط
#[Fillable([
    'order_number', 'trip_date', 'project_id', 'mix_type_id', 'quantity',
    'unit_price', 'total', 'truck_id', 'driver_id', 'has_pump', 'pump_price', 'notes',
])]
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'trip_date' => 'date',      // بيرجع تاريخ نقدر نعرضه بأي شكل
            'quantity' => 'decimal:2',  // نص زي "8.50"
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
            'has_pump' => 'boolean',
            'pump_price' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function mixType(): BelongsTo
    {
        return $this->belongsTo(MixType::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
