<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// نقلة خرسانة لمشروع
// unit_price و total بيتحسبوا في الكنترولر وقت الحفظ، إلا لو مدخل البيانات اختار "سعر يدوي"
// الجدول: trips ← شاشاته في: TripController
#[Fillable([
    'order_number', 'trip_date', 'project_id', 'mix_type_id', 'quantity',
    'unit_price', 'price_is_manual', 'total', 'truck_id', 'driver_id', 'operating_hours', 'has_pump', 'pump_price', 'notes',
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
            'price_is_manual' => 'boolean',
            'total' => 'decimal:2',
            'has_pump' => 'boolean',
            'pump_price' => 'decimal:2',
            'operating_hours' => 'decimal:2',
        ];
    }

    // المبلغ اللي النقلة دي بتزوّده على العميل = الخرسانة + المضخة (لو فيه)
    // بنستخدمه في إجمالي الفاتورة، وبعدين في كشف الحساب
    public function amountDue(): string
    {
        return (string) BigDecimal::of($this->total)->plus($this->pump_price ?? '0');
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

    // الفاتورة اللي النقلة دخلت فيها (أو null لو لسه متفوترتش)
    // invoice_id مش في Fillable عن قصد: بيتحط بس من شاشة الفاتورة، مش من فورم النقلة
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    // الخامات اللي النقلة دي استهلكتها (بتتحسب من وصفة الخلطة وقت الحفظ)
    public function consumptions(): HasMany
    {
        return $this->hasMany(MaterialConsumption::class);
    }
}
