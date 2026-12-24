<?php

use App\Http\Controllers\AccountAdjustmentController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MixTypeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TruckController;
use Illuminate\Support\Facades\Route;

// روابط موديول المبيعات (الأساسي): العملاء، المشاريع، الأسعار، النقلات، الفواتير، المدفوعات، التعديلات
// السكة: routes/web.php بيحمّل الملف ده ← كل رابط بينادي دالة في الكنترولر ← الدالة بترجّع شاشة من resources/views

// 1) الإضافة والتعديل: لمدخل البيانات بس (المالك بياخد 403)
// ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create ميتفهمش إنه صفحة عميل رقمه "create"
Route::middleware('can:edit-data')->group(function () {
    Route::resource('mix-types', MixTypeController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('customers', CustomerController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('projects', ProjectController::class)->only(['create', 'store', 'edit', 'update']);
    // الأسعار الخاصة ليها مسح (destroy)، لأن النقلات حافظة أسعارها جواها
    Route::resource('price-lists', PriceListController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('trucks', TruckController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('drivers', DriverController::class)->only(['create', 'store', 'edit', 'update']);
    // الرابط اللي فورم النقلة بيسأله عن السعر واقتراح المضخة. لازم قبل resource النقلات
    Route::get('/trips/pricing', [TripController::class, 'pricing'])->name('trips.pricing');
    Route::resource('trips', TripController::class)->only(['create', 'store', 'edit', 'update']);
    // الفاتورة ليها مسح (إلغاء)، لأن إلغاءها بيرجّع النقلات بس ومش بيغيّر المديونية
    Route::resource('invoices', InvoiceController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('payments', PaymentController::class)->only(['create', 'store', 'edit', 'update']);
    Route::resource('adjustments', AccountAdjustmentController::class)->only(['create', 'store', 'edit', 'update']);
});

// 2) العرض والتقارير: للكل (مدخل البيانات والمالك)
Route::get('/mix-types', [MixTypeController::class, 'index'])->name('mix-types.index');
Route::resource('customers', CustomerController::class)->only(['index', 'show']);
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/price-lists', [PriceListController::class, 'index'])->name('price-lists.index');
Route::get('/trucks', [TruckController::class, 'index'])->name('trucks.index');
Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
Route::get('/adjustments', [AccountAdjustmentController::class, 'index'])->name('adjustments.index');
Route::get('/customers/{customer}/statement', [ReportController::class, 'statement'])->name('customers.statement');
Route::get('/reports/debts', [ReportController::class, 'debts'])->name('reports.debts');
