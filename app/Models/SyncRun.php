<?php

namespace App\Models;

use App\Enums\SyncStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// (جهاز المحطة) محاولة مزامنة واحدة: بدأت وخلصت إمتى، ونجحت ولا لأ
// الجدول: sync_runs
#[Fillable(['started_at', 'finished_at', 'status', 'rows_sent', 'error'])]
class SyncRun extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'status' => SyncStatus::class,
            'rows_sent' => 'integer',
        ];
    }
}
