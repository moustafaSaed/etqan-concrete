{{-- قالب الصفحات الداخلية (بعد الدخول): فيه شريط علوي ومكان للمحتوى --}}
@extends('layouts.base')

@section('body')
    <header class="bg-slate-800 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="text-lg font-bold">{{ config('app.name') }}</a>

                {{-- روابط الشاشات. request()->routeIs بيلوّن الرابط بتاع الصفحة اللي إحنا فيها --}}
                <nav class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    {{-- كل رابط: [اسم الـ route، الكلام اللي بيظهر]. النقلات الأول لأنها أكتر شاشة بتتفتح
                         Str::before بياخد أول جزء من اسم الـ route ("trips.index" ← "trips")
                         عشان الرابط يتلوّن في أي صفحة من نفس القسم (trips.create و trips.edit كمان) --}}
                    @foreach ([
                        'trips.index' => 'النقلات',
                        'invoices.index' => 'الفواتير',
                        'payments.index' => 'المدفوعات',
                        'adjustments.index' => 'التعديلات',
                        'reports.debts' => 'المديونيات',
                        'expenses.index' => 'المصروفات',
                        'reports.cash-daily' => 'الخزنة اليومي',
                        'cash-accounts.index' => 'الخزن',
                        'customers.index' => 'العملاء',
                        'projects.index' => 'المشاريع',
                        'price-lists.index' => 'الأسعار الخاصة',
                        'mix-types.index' => 'الخلطات',
                        'trucks.index' => 'العربيات',
                        'drivers.index' => 'السواقين',
                        'expense-categories.index' => 'بنود المصروفات',
                    ] as $route => $label)
                        {{-- التقارير كلها بتبدأ بـ "reports." فبنقارن اسم الـ route كامل، عشان ميتلوّنوش كلهم مع بعض --}}
                        @php($active = str_starts_with($route, 'reports.') ? request()->routeIs($route) : request()->routeIs(Str::before($route, '.').'.*'))
                        <a href="{{ route($route) }}" @class(['hover:text-white', 'text-white font-bold' => $active, 'text-slate-300' => ! $active])>{{ $label }}</a>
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
