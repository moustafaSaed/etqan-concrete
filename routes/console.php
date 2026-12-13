<?php

use App\Enums\AppMode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// الجدولة: الأوامر اللي بتشتغل لوحدها كل فترة
// عشان الجدولة تشتغل لازم يكون فيه أمر شغال على الجهاز: php artisan schedule:work (شوف docs/phase-6-plan.md)

// المزامنة كل 15 دقيقة، على جهاز المحطة بس، ولو المزامنة متظبطة في .env
// withoutOverlapping(30) = لو المرة اللي فاتت لسه مخلصتش (النت بطيء) متبدأش واحدة جديدة فوقها
// الـ 30 = القفل بيتفك لوحده بعد 30 دقيقة. من غيرها، لو الكهربا قطعت والمزامنة شغالة،
// القفل كان بيفضل 24 ساعة والمزامنة التلقائية تقف يوم كامل من غير ما حد يعرف
Schedule::command('etqan:sync')
    ->everyFifteenMinutes()
    ->when(fn () => AppMode::Plant->isActive() && filled(config('etqan.sync_url')))
    ->withoutOverlapping(30);
