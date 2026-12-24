<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CentralController;
use App\Http\Controllers\DashboardController;
use App\Support\Modules;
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

    // روابط كل موديول في ملف لوحده: routes/modules/{المفتاح}.php، والمفاتيح جاية من config/modules.php
    // module:... = لو الموديول مقفول، كل روابطه بترجّع 404 (App\Http\Middleware\EnsureModule)
    foreach (array_keys(Modules::all()) as $module) {
        Route::middleware("module:{$module}")->group(base_path("routes/modules/{$module}.php"));
    }
});
