<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// (السيرفر المركزي) نسخة من سطر واحد جالنا من محطة. data = السطر نفسه زي ما هو في المحطة
// الجدول: synced_records
#[Fillable(['plant_id', 'table_name', 'record_id', 'data'])]
class SyncedRecord extends Model
{
    protected function casts(): array
    {
        return [
            'record_id' => 'integer',
            'data' => 'array',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }
}
