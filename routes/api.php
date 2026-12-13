<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

// روابط الـ API: بيكلّمها برنامج (المحطة) مش إنسان من المتصفح
// كلها بتبدأ بـ /api تلقائي، ومن غير session ولا CSRF (المحطة بتتعرّف بالمفتاح)

// mode:central = الروابط دي على السيرفر المركزي بس
// throttle:sync-api = أقصى 600 طلب في الدقيقة لكل جهاز (متعرّف في AppServiceProvider):
// كفاية لمزامنة أول مرة (كل البيانات)، وبيحمي السيرفر لو حد بيبعت طلبات كتير
Route::middleware(['mode:central', 'throttle:sync-api'])->prefix('sync')->group(function () {
    Route::post('/push', [SyncController::class, 'push'])->name('api.sync.push');
    Route::post('/finish', [SyncController::class, 'finish'])->name('api.sync.finish');
});
