<?php

use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

// روابط موديول المزامنة على جهاز المحطة (الاستقبال على السيرفر المركزي في routes/api.php)

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    // زرار "زامن دلوقتي"
    Route::post('/sync', [SyncController::class, 'store'])->name('sync.store');
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
