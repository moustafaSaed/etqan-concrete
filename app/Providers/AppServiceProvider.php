<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
    }
}
