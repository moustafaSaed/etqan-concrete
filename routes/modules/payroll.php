<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PayrollEntryController;
use App\Http\Controllers\PayrollRunController;
use Illuminate\Support\Facades\Route;

// روابط موديول المرتبات: الموظفين، حركات المرتب، المسير الشهري

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    Route::resource('employees', EmployeeController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('payroll-entries', PayrollEntryController::class)->only(['create', 'store', 'edit', 'update']);
    // المسير ليه إلغاء (destroy)، لأن إلغاءه بيرجّع الحركات مفتوحة والفلوس للخزنة من غير ما يضيع حاجة
    Route::resource('payroll-runs', PayrollRunController::class)->only(['store', 'destroy']);
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
// show = صفحة الموظف
Route::resource('employees', EmployeeController::class)->only(['index', 'show']);
Route::get('/payroll-entries', [PayrollEntryController::class, 'index'])->name('payroll-entries.index');
// create = المعاينة، متاحة للمالك يشوفها من غير زرار صرف. show = القسايم
Route::resource('payroll-runs', PayrollRunController::class)->only(['index', 'create', 'show']);
