<?php

namespace App\Enums;

// حالة محاولة المزامنة
enum SyncStatus: string
{
    case Running = 'running'; // شغالة دلوقتي
    case Success = 'success'; // خلصت كلها
    case Failed = 'failed';   // وقفت في النص (غالبًا النت)

    public function label(): string
    {
        return match ($this) {
            self::Running => 'شغالة',
            self::Success => 'نجحت',
            self::Failed => 'فشلت',
        };
    }

    // لون الحالة في الشاشة
    public function color(): string
    {
        return match ($this) {
            self::Running => 'text-blue-700',
            self::Success => 'text-green-700',
            self::Failed => 'text-red-700',
        };
    }
}
