<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

// اللوحة الرئيسية. دلوقتي فاضية، وهنملاها بأرقام النهارده والمديونيات في PR التقارير
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'user' => $request->user(), // المستخدم اللي داخل دلوقتي
        ]);
    }
}
