<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// بيتأكد إن البرنامج شغال في الوضع المطلوب (plant أو central) قبل ما يفتح الصفحة
// مثال: ->middleware('mode:central') = الرابط ده موجود على السيرفر المركزي بس
// على أي جهاز تاني بيرجّع "مش موجود" (404) كأنه مش موجود أصلًا
class EnsureMode
{
    public function handle(Request $request, Closure $next, string $mode): Response
    {
        abort_unless(config('etqan.mode') === $mode, 404);

        return $next($request);
    }
}
