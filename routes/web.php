<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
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

    // الشاشات اللي بتضيف أو تعدّل بيانات هتتحط هنا تحت middleware('can:edit-data')
    // عشان المالك يقدر يشوف بس، وميعدّلش
});
