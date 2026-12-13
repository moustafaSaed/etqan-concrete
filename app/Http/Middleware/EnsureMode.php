<?php

namespace App\Http\Middleware;

use App\Enums\AppMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// بيتأكد إن البرنامج شغال في الوضع المطلوب (plant أو central) قبل ما يفتح الصفحة
// مثال: ->middleware('mode:central') = الرابط ده موجود على السيرفر المركزي بس
// على أي جهاز تاني بيرجّع "مش موجود" (404) كأنه مش موجود أصلًا
// و mode:plant = صفحات المحطة العادية، مقفولة على السيرفر المركزي (مفيهوش بيانات محطة أصلًا)
class EnsureMode
{
    public function handle(Request $request, Closure $next, string $mode): Response
    {
        // على السيرفر المركزي، أي صفحة من صفحات المحطة (زي الرئيسية بعد الدخول) بتحوّل للوحة المالك
        $required = AppMode::from($mode);

        if ($required === AppMode::Plant && AppMode::Central->isActive() && $request->isMethod('GET')) {
            return redirect()->route('central.index');
        }

        abort_unless($required->isActive(), 404);

        return $next($request);
    }
}
