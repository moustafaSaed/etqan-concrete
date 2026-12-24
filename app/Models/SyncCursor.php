<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// (جهاز المحطة) آخر وقت تعديل اتبعت للسيرفر من كل جدول
// الجدول: sync_cursors
#[Fillable(['table_name', 'last_updated_at'])]
class SyncCursor extends Model
{
    protected function casts(): array
    {
        return ['last_updated_at' => 'datetime'];
    }
}
