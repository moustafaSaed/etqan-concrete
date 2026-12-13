<?php

namespace App\Enums;

// البرنامج شغال فين: على جهاز المحطة ولا على السيرفر المركزي (من ETQAN_MODE في .env)
enum AppMode: string
{
    case Plant = 'plant';     // جهاز المحطة: كل الشاشات، وبيبعت للسيرفر
    case Central = 'central'; // السيرفر المركزي: بيستقبل من المحطات + لوحة المالك

    // الوضع الحالي. لو القيمة في .env غلط بنعتبره محطة (الأأمن: مفيش API مفتوح)
    public static function current(): self
    {
        return self::tryFrom((string) config('etqan.mode')) ?? self::Plant;
    }

    // هل البرنامج شغال في الوضع ده دلوقتي؟ مثال: AppMode::Central->isActive()
    public function isActive(): bool
    {
        return self::current() === $this;
    }
}
