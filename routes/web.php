<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MixTypeController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

// ملف الـ Routes: هنا بنربط كل رابط (URL) بالكود اللي هيشتغل لما حد يفتحه

// guest = الصفحات دي للي لسه مدخلش بس. لو داخل بالفعل هيتحوّل للوحة الرئيسية
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // throttle:5,1 = أقصى 5 محاولات دخول في الدقيقة، حماية من تخمين كلمة السر
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
});

// auth = الصفحات دي لازم تكون مسجّل دخول. لو مش داخل هيتحوّل لصفحة الدخول
Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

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
    });

    // 2) شاشات العرض: للكل (مدخل البيانات والمالك)
    Route::get('/mix-types', [MixTypeController::class, 'index'])->name('mix-types.index');
    Route::resource('customers', CustomerController::class)->only(['index', 'show']);
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
});
