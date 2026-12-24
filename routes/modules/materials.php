<?php

use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialReportController;
use App\Http\Controllers\MixRecipeController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierPaymentController;
use Illuminate\Support\Facades\Route;

// روابط موديول الخامات والموردين: الخامات، وصفات الخلطات، المشتريات، دفعات الموردين، تسويات الجرد

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    Route::resource('materials', MaterialController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('suppliers', SupplierController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('purchases', PurchaseController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('supplier-payments', SupplierPaymentController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('stock-adjustments', StockAdjustmentController::class)->only(['create', 'store', 'edit', 'update']);
    // حفظ وصفة الخلطة (صفحة الوصفة نفسها متاحة للكل تحت، والمالك بيشوفها من غير زرار حفظ)
    Route::put('/mix-types/{mixType}/recipe', [MixRecipeController::class, 'update'])->name('mix-types.recipe.update');
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
Route::get('/mix-types/{mixType}/recipe', [MixRecipeController::class, 'edit'])->name('mix-types.recipe.edit');
// show = كارت الخامة / كشف حساب المورد
Route::resource('materials', MaterialController::class)->only(['index', 'show']);
Route::resource('suppliers', SupplierController::class)->only(['index', 'show']);
Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
Route::get('/supplier-payments', [SupplierPaymentController::class, 'index'])->name('supplier-payments.index');
Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock-adjustments.index');
Route::get('/reports/supplier-debts', [MaterialReportController::class, 'supplierDebts'])->name('reports.supplier-debts');
Route::get('/reports/stock', [MaterialReportController::class, 'stock'])->name('reports.stock');
