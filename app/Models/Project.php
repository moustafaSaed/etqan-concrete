<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
