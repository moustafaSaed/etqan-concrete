<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// بيتأكد إن الموديول مفتوح قبل ما يفتح أي صفحة من صفحاته
// السكة: routes/web.php بيحط module:payroll على كل روابط المرتبات ← الكلاس ده ← الكنترولر، أو 404 لو الموديول مقفول
// ليه محتاجينه والقايمة أصلًا بتخبّي الروابط؟ عشان لو حد كتب الرابط بإيده أو حافظه عنده
class EnsureModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(Modules::enabled($module), 404);

        return $next($request);
    }
}
