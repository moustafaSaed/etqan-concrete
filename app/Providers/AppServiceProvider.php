<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Modules;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    // boot بتشتغل مرة واحدة مع بداية كل طلب للبرنامج
    public function boot(): void
    {
        // Gate = بوابة صلاحية ليها اسم. بنسأل عليها في أي حتة بـ:
        // في الكود: Gate::allows('edit-data')
        // في الـ Blade: @can('edit-data') ... @endcan
        // في الـ Routes: ->middleware('can:edit-data')
        Gate::define('edit-data', fn (User $user) => $user->canEditData());

        // شرط جديد للـ Blade: @module('payroll') ... @endmodule = الجزء ده يظهر بس لو الموديول مفتوح
        Blade::if('module', fn (string $key) => Modules::enabled($key));

        // حد الطلبات لروابط المزامنة: 600 في الدقيقة لكل جهاز
        // ليه اسم لوحده (sync-api) بدل throttle:600,1؟ عشان العداد يبقى منفصل عن عداد صفحة الدخول.
        // من غير كده، بعد مزامنة فيها طلبات كتير، المالك اللي على نفس النت كان بياخد "طلبات كتير" (429) وهو بيدخل
        RateLimiter::for('sync-api', fn (Request $request) => Limit::perMinute(600)->by('sync|'.$request->ip()));
    }
}
