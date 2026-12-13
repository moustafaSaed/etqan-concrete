{{-- قالب الصفحات الداخلية (بعد الدخول): فيه شريط علوي ومكان للمحتوى --}}
@extends('layouts.base')

@section('body')
    <header class="bg-slate-800 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="text-lg font-bold">{{ config('app.name') }}</a>

                {{-- روابط الشاشات. request()->routeIs بيلوّن الرابط بتاع الصفحة اللي إحنا فيها --}}
                <nav class="flex gap-4 text-sm">
                    {{-- كل رابط: [اسم الـ route، الكلام اللي بيظهر]. النقلات الأول لأنها أكتر شاشة بتتفتح --}}
                    @foreach ([
                        'trips' => 'النقلات',
                        'invoices' => 'الفواتير',
                        'payments' => 'المدفوعات',
                        'adjustments' => 'التعديلات',
                        'customers' => 'العملاء',
                        'projects' => 'المشاريع',
                        'price-lists' => 'الأسعار الخاصة',
                        'mix-types' => 'الخلطات',
                        'trucks' => 'العربيات',
                        'drivers' => 'السواقين',
                    ] as $section => $label)
                        <a href="{{ route($section.'.index') }}" @class(['hover:text-white', 'text-white font-bold' => request()->routeIs($section.'.*'), 'text-slate-300' => ! request()->routeIs($section.'.*')])>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-4 text-sm">
                {{-- auth()->user() = المستخدم اللي داخل دلوقتي --}}
                <span>{{ auth()->user()->name }}</span>
                <span class="rounded bg-slate-600 px-2 py-0.5 text-xs">{{ auth()->user()->role->label() }}</span>

                {{-- الخروج لازم يكون POST مش رابط عادي، عشان محدش يقدر يخرّجك برابط --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf {{-- رمز حماية بيتأكد إن الفورم جاي من البرنامج نفسه --}}
                    <button type="submit" class="rounded bg-slate-700 px-3 py-1 hover:bg-slate-600">خروج</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        {{-- رسالة النجاح اللي الكنترولر بعتها بـ with('success') بتظهر هنا مرة واحدة --}}
        @if (session('success'))
            <p class="mb-4 rounded bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif
        {{-- ورسالة التحذير اللي الكنترولر بعتها بـ with('error') --}}
        @if (session('error'))
            <p class="mb-4 rounded bg-red-50 p-3 text-red-800">{{ session('error') }}</p>
        @endif

        @yield('content')
    </main>
@endsection
