<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// مشروع تبع عميل (مكان بنصب فيه خرسانة)
#[Fillable(['customer_id', 'name', 'location', 'notes'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    // المشروع تبع عميل واحد. $project->customer بيجيب العميل
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // الأسعار الخاصة بالمشروع ده بالذات
    public function priceLists(): HasMany
    {
        return $this->hasMany(PriceList::class);
    }

    // نقلات المشروع. $project->trips
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
