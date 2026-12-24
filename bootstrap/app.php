<?php

use App\Http\Middleware\EnsureMode;
use App\Http\Middleware\EnsureModule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // روابط المزامنة اللي المحطات بتبعت عليها (على السيرفر المركزي)
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // أسماء قصيرة للـ middleware بتاعنا: mode:central أو mode:plant، و module:payroll
        $middleware->alias(['mode' => EnsureMode::class, 'module' => EnsureModule::class]);

        // Laravel بيشيل المسافات من أول وآخر أي كلام جاي في الطلب، وبيحوّل الكلام الفاضي لـ null.
        // ده كويس للفورمز، بس في المزامنة عايزين السطور توصل السيرفر زي ما هي في المحطة بالظبط
        $isSync = fn (Request $request) => $request->is('api/sync/*');
        $middleware->trimStrings(except: [$isSync]);
        $middleware->convertEmptyStringsToNull(except: [$isSync]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
