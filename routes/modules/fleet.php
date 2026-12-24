<?php

use App\Http\Controllers\FleetReportController;
use App\Http\Controllers\FuelFillController;
use Illuminate\Support\Facades\Route;

// روابط موديول الأسطول: السولار، وتقرير الأسطول، وصفحة أرقام كل عربية
// (إضافة وتعديل العربيات والسواقين في sales.php، لأن النقلة محتاجاهم حتى لو الأسطول مقفول)

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    Route::resource('fuel-fills', FuelFillController::class)->only(['create', 'store', 'edit', 'update']);
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
Route::get('/fuel-fills', [FuelFillController::class, 'index'])->name('fuel-fills.index');
Route::get('/reports/fleet', [FleetReportController::class, 'index'])->name('reports.fleet');
Route::get('/trucks/{truck}', [FleetReportController::class, 'truck'])->name('trucks.show');
