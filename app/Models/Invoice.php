<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// فاتورة: بتجمّع نقلات عميل (أو مشروع) في فترة
// total بيتحسب في الكنترولر من النقلات، مش من الفورم
// الجدول: invoices ← شاشاته في: InvoiceController
#[Fillable(['customer_id', 'project_id', 'invoice_date', 'period_from', 'period_to', 'total', 'notes'])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'period_from' => 'date',
            'period_to' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // النقلات اللي جوه الفاتورة
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
