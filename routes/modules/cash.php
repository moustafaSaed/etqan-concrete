<?php

use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\CashTransferController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// روابط موديول الخزنة والمصروفات (أساسي): الخزن، الوارد والمنصرف، التحويلات، المصروفات وبنودها

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    Route::resource('cash-accounts', CashAccountController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('expense-categories', ExpenseCategoryController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('expenses', ExpenseController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('cash-transactions', CashTransactionController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('cash-transfers', CashTransferController::class)->only(['create', 'store', 'edit', 'update']);
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
// show = كشف حساب الخزنة
Route::resource('cash-accounts', CashAccountController::class)->only(['index', 'show']);
Route::get('/cash-transactions', [CashTransactionController::class, 'index'])->name('cash-transactions.index');
Route::get('/cash-transfers', [CashTransferController::class, 'index'])->name('cash-transfers.index');
Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
Route::get('/reports/cash-daily', [ReportController::class, 'cashDaily'])->name('reports.cash-daily');
