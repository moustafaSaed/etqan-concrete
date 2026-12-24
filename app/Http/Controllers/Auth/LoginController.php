<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// الكنترولر ده مسؤول عن الدخول والخروج من البرنامج
// السكة: routes/web.php ← الكنترولر ده ← الشاشات: auth.login
class LoginController extends Controller
{
    // يعرض صفحة تسجيل الدخول
    public function show(): View
    {
        return view('auth.login');
    }

    // يستقبل اسم المستخدم وكلمة السر ويتأكد منهم
    public function login(Request $request): RedirectResponse
    {
        // 1) نتأكد إن الخانات مش فاضية. لو فيه غلط، Laravel يرجّع للصفحة ومعاه الأخطاء
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'اكتب اسم المستخدم',
            'password.required' => 'اكتب كلمة السر',
        ]);

        // 2) Auth::attempt بيدوّر على المستخدم ويقارن كلمة السر المتشفّرة
        //    وزوّدنا شرط is_active عشان المستخدم الموقوف ميدخلش
        $loggedIn = Auth::attempt(
            [...$credentials, 'is_active' => true],
            $request->boolean('remember'), // لو علّم على "افتكرني"
        );

        if (! $loggedIn) {
            // 3) بيانات غلط: نرجّع رسالة واحدة عامة، من غير ما نقول أنهي خانة الغلط (أأمن)
            throw ValidationException::withMessages([
                'username' => 'اسم المستخدم أو كلمة السر غلط',
            ]);
        }

        // 4) نجدد رقم الجلسة بعد الدخول، دي حماية معروفة ضد سرقة الجلسات
        $request->session()->regenerate();

        // 5) نوديه للصفحة اللي كان عايزها، أو للوحة الرئيسية
        return redirect()->intended(route('dashboard'));
    }

    // تسجيل الخروج
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();      // نمسح بيانات الجلسة
        $request->session()->regenerateToken(); // نغيّر رمز الحماية CSRF

        return redirect()->route('login');
    }
}
