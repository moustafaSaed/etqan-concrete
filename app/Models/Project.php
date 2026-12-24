<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// مشروع تبع عميل (مكان بنصب فيه خرسانة)
// الجدول: projects ← شاشاته في: ProjectController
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function accountAdjustments(): HasMany
    {
        return $this->hasMany(AccountAdjustment::class);
    }

    // المشروع عليه أي حاجة بتدخل في حسابات العميل؟ (ProjectController بيمنع نقله لعميل تاني لو آه)
    public function hasAccountMovements(): bool
    {
        return $this->trips()->exists() || $this->payments()->exists()
            || $this->invoices()->exists() || $this->accountAdjustments()->exists();
    }
}
