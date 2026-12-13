<?php

use App\Http\Controllers\AccountAdjustmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\CashTransferController;
use App\Http\Controllers\CentralController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FuelFillController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MixRecipeController;
use App\Http\Controllers\MixTypeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayrollEntryController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\PriceListController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TruckController;
use Illuminate\Support\Facades\Route;

// ملف الـ Routes: هنا بنربط كل رابط (URL) بالكود اللي هيشتغل لما حد يفتحه

// guest = الصفحات دي للي لسه مدخلش بس. لو داخل بالفعل هيتحوّل للوحة الرئيسية
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // throttle:5,1 = أقصى 5 محاولات دخول في الدقيقة، حماية من تخمين كلمة السر
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

// الخروج: في الوضعين (المحطة والسيرفر المركزي)
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// (السيرفر المركزي) لوحة المالك: المحطات وأرقام كل محطة. للعرض بس
Route::middleware(['auth', 'mode:central'])->prefix('central')->name('central.')->group(function () {
    Route::get('/', [CentralController::class, 'index'])->name('index');
    Route::get('/plants/{plant}', [CentralController::class, 'show'])->name('plants.show');
});

// auth = الصفحات دي لازم تكون مسجّل دخول. لو مش داخل هيتحوّل لصفحة الدخول
// mode:plant = صفحات المحطة: على السيرفر المركزي بتحوّل للوحة المالك
Route::middleware(['auth', 'mode:plant'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // 1) شاشات الإضافة والتعديل: لمدخل البيانات بس
    //    can:edit-data = لو المالك حاول يفتحها هياخد رسالة "ممنوع" (403)
    //    Route::resource بيعمل كل الروابط مرة واحدة، و only بيحدد أنهي منهم:
    //    create (الفورم) + store (الحفظ) + edit (فورم التعديل) + update (حفظ التعديل)
    //    مفيش destroy (مسح) عن قصد: البيانات دي هيبقى عليها نقلات وحسابات
    //    ⚠️ لازم المجموعة دي تيجي قبل روابط العرض، عشان /customers/create
    //    ميتفهمش إنه صفحة عميل رقمه "create"
    Route::middleware('can:edit-data')->group(function () {
        Route::resource('mix-types', MixTypeController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('customers', CustomerController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('projects', ProjectController::class)->only(['create', 'store', 'edit', 'update']);
        // الأسعار الخاصة: الوحيدة اللي ليها مسح (destroy)، لأن النقلات حافظة أسعارها جواها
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

        // المرحلة التانية: الخزنة والمصروفات. برضه من غير مسح
        Route::resource('cash-accounts', CashAccountController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('expense-categories', ExpenseCategoryController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('expenses', ExpenseController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('cash-transactions', CashTransactionController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('cash-transfers', CashTransferController::class)->only(['create', 'store', 'edit', 'update']);

        // المرحلة التالتة: الخامات والموردين. برضه من غير مسح
        Route::resource('materials', MaterialController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('suppliers', SupplierController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('purchases', PurchaseController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('supplier-payments', SupplierPaymentController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('stock-adjustments', StockAdjustmentController::class)->only(['create', 'store', 'edit', 'update']);
        // حفظ وصفة الخلطة (صفحة الوصفة نفسها متاحة للكل تحت، والمالك بيشوفها من غير زرار حفظ)
        Route::put('/mix-types/{mixType}/recipe', [MixRecipeController::class, 'update'])->name('mix-types.recipe.update');

        // المرحلة الرابعة: الأسطول
        Route::resource('fuel-fills', FuelFillController::class)->only(['create', 'store', 'edit', 'update']);

        // المرحلة الخامسة: المرتبات
        Route::resource('employees', EmployeeController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('payroll-entries', PayrollEntryController::class)->only(['create', 'store', 'edit', 'update']);
        // المسير ليه إلغاء (destroy)، لأن إلغاءه بيرجّع الحركات مفتوحة والفلوس للخزنة من غير ما يضيع حاجة
        Route::resource('payroll-runs', PayrollRunController::class)->only(['store', 'destroy']);
        // زرار "زامن دلوقتي"
        Route::post('/sync', [SyncController::class, 'store'])->name('sync.store');
    });

    // 2) شاشات العرض: للكل (مدخل البيانات والمالك)
    Route::get('/mix-types', [MixTypeController::class, 'index'])->name('mix-types.index');
    Route::get('/mix-types/{mixType}/recipe', [MixRecipeController::class, 'edit'])->name('mix-types.recipe.edit');
    Route::resource('customers', CustomerController::class)->only(['index', 'show']);
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/price-lists', [PriceListController::class, 'index'])->name('price-lists.index');
    // index + show (صفحة العربية بأرقامها)
    Route::resource('trucks', TruckController::class)->only(['index', 'show']);
    Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
    Route::get('/fuel-fills', [FuelFillController::class, 'index'])->name('fuel-fills.index');
    // index + show (صفحة الموظف)
    Route::resource('employees', EmployeeController::class)->only(['index', 'show']);
    Route::get('/payroll-entries', [PayrollEntryController::class, 'index'])->name('payroll-entries.index');
    // index + create (المعاينة، متاحة للمالك يشوفها من غير زرار صرف) + show (القسايم)
    Route::resource('payroll-runs', PayrollRunController::class)->only(['index', 'create', 'show']);
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/adjustments', [AccountAdjustmentController::class, 'index'])->name('adjustments.index');
    // index + show (كشف حساب الخزنة)
    Route::resource('cash-accounts', CashAccountController::class)->only(['index', 'show']);
    Route::get('/cash-transactions', [CashTransactionController::class, 'index'])->name('cash-transactions.index');
    Route::get('/cash-transfers', [CashTransferController::class, 'index'])->name('cash-transfers.index');
    Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    // index + show (كارت الخامة)
    Route::resource('materials', MaterialController::class)->only(['index', 'show']);
    Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock-adjustments.index');
    // index + show (كشف حساب المورد)
    Route::resource('suppliers', SupplierController::class)->only(['index', 'show']);
    Route::get('/supplier-payments', [SupplierPaymentController::class, 'index'])->name('supplier-payments.index');
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');

    // 3) التقارير: للعرض بس، فمتاحة للكل
    Route::get('/customers/{customer}/statement', [ReportController::class, 'statement'])->name('customers.statement');
    Route::get('/reports/debts', [ReportController::class, 'debts'])->name('reports.debts');
    Route::get('/reports/cash-daily', [ReportController::class, 'cashDaily'])->name('reports.cash-daily');
    Route::get('/reports/supplier-debts', [ReportController::class, 'supplierDebts'])->name('reports.supplier-debts');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/fleet', [ReportController::class, 'fleet'])->name('reports.fleet');

    // 4) حالة المزامنة مع السيرفر المركزي
    Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
});
