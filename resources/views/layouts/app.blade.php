{{-- قالب الصفحات الداخلية (بعد الدخول): فيه شريط علوي ومكان للمحتوى --}}
@extends('layouts.base')

@section('body')
    <header class="bg-slate-800 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                {{-- على السيرفر المركزي: الشعار بيودّي لقايمة المحطات، ومفيش قوايم المحطة --}}
                @if (\App\Enums\AppMode::Central->isActive())
                    <a href="{{ route('central.index') }}" class="text-lg font-bold">{{ config('app.name') }} <span class="text-sm font-normal text-slate-300">لوحة المالك</span></a>
                @else
                <a href="{{ route('dashboard') }}" class="text-lg font-bold">{{ config('app.name') }}</a>

                {{-- روابط الشاشات متقسّمة مجموعات، كل مجموعة قايمة بتفتح لما تدوس عليها
                     <details> عنصر HTML جاهز بيفتح ويقفل من غير JavaScript
                     كل رابط: [اسم الـ route => الكلام اللي بيظهر] --}}
                <nav class="flex flex-wrap items-center gap-x-1 gap-y-1 text-sm">
                    @foreach ([
                        'المبيعات' => [
                            'trips.index' => 'النقلات',
                            'invoices.index' => 'الفواتير',
                            'payments.index' => 'المدفوعات',
                            'adjustments.index' => 'التعديلات',
                            'customers.index' => 'العملاء',
                            'projects.index' => 'المشاريع',
                            'price-lists.index' => 'الأسعار الخاصة',
                            'mix-types.index' => 'الخلطات',
                        ],
                        'الخزنة' => [
                            'reports.cash-daily' => 'الخزنة اليومي',
                            'cash-accounts.index' => 'الخزن',
                            'expenses.index' => 'المصروفات',
                            'expense-categories.index' => 'بنود المصروفات',
                        ],
                        'الخامات' => [
                            'purchases.index' => 'المشتريات',
                            'supplier-payments.index' => 'دفعات الموردين',
                            'suppliers.index' => 'الموردين',
                            'materials.index' => 'الخامات',
                            'stock-adjustments.index' => 'تسويات الجرد',
                        ],
                        'الأسطول' => [
                            'fuel-fills.index' => 'السولار',
                            'trucks.index' => 'العربيات',
                            'drivers.index' => 'السواقين',
                        ],
                        'المرتبات' => [
                            'payroll-runs.index' => 'مسيرات المرتبات',
                            'payroll-entries.index' => 'حركات المرتبات',
                            'employees.index' => 'الموظفين',
                        ],
                        'التقارير' => [
                            'reports.debts' => 'مديونيات العملاء',
                            'reports.supplier-debts' => 'مديونيات الموردين',
                            'reports.stock' => 'المخزن',
                            'reports.fleet' => 'الأسطول',
                        ],
                        'النظام' => [
                            'sync.index' => 'المزامنة',
                        ],
                    ] as $group => $links)
                        {{-- التقارير كلها بتبدأ بـ "reports." فبنقارن اسم الـ route كامل، عشان ميتلوّنوش كلهم مع بعض
                             غير كده: Str::before بياخد أول جزء ("trips.index" ← "trips") عشان أي صفحة في القسم تلوّن الرابط --}}
                        @php($isActive = fn ($route) => str_starts_with($route, 'reports.') ? request()->routeIs($route) : request()->routeIs(Str::before($route, '.').'.*'))
                        @php($groupActive = collect(array_keys($links))->contains($isActive))
                        {{-- name واحد لكل القوايم = لما تفتح قايمة، اللي كانت مفتوحة تتقفل لوحدها --}}
                        <details name="main-nav" class="relative">
                            <summary @class(['cursor-pointer list-none rounded px-2 py-1 hover:bg-slate-700', 'bg-slate-700 font-bold text-white' => $groupActive, 'text-slate-300' => ! $groupActive])>
                                {{ $group }} ▾
                            </summary>
                            <div class="absolute right-0 z-10 mt-1 min-w-40 rounded bg-white py-1 text-slate-800 shadow-lg">
                                @foreach ($links as $route => $label)
                                    <a href="{{ route($route) }}" @class(['block px-4 py-2 hover:bg-slate-100', 'font-bold text-blue-700' => $isActive($route)])>{{ $label }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </nav>
                @endif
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
