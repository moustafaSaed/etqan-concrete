<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// الجدولة: الأوامر اللي بتشتغل لوحدها كل فترة
// عشان الجدولة تشتغل لازم يكون فيه أمر شغال على الجهاز: php artisan schedule:work (شوف docs/phase-6-plan.md)

// المزامنة كل 15 دقيقة، على جهاز المحطة بس، ولو المزامنة متظبطة في .env
// withoutOverlapping = لو المرة اللي فاتت لسه مخلصتش (النت بطيء) متبدأش واحدة جديدة فوقها
Schedule::command('etqan:sync')
    ->everyFifteenMinutes()
    ->when(fn () => config('etqan.mode') === 'plant' && filled(config('etqan.sync_url')))
    ->withoutOverlapping();
