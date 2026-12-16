{{-- القايمة الجانبية: فيها كل شاشات البرنامج متقسّمة مجموعات.
     ليه جانبية مش شريط فوق؟ عشان الروابط كتير (30 شاشة تقريبًا)، والقايمة الجانبية بتاخد طولها براحتها
     من غير ما تكبّر الشريط أو تغطي على المحتوى. على الموبايل بتستخبى وبتطلع بزرار "القايمة". --}}
<aside id="sidebar" class="sidebar print:hidden" aria-label="القايمة الرئيسية">
    {{-- الشعار: شريط أصفر وأسود زي علامات الأمان على عربيات الخلاطة --}}
    <div class="sidebar-brand">
        @if (\App\Enums\AppMode::Central->isActive())
            <a href="{{ route('central.index') }}" class="text-xl font-bold text-white">{{ config('app.name') }}</a>
            <span class="text-xs text-stone-400">لوحة المالك</span>
        @else
            <a href="{{ route('dashboard') }}" class="text-xl font-bold text-white">{{ config('app.name') }}</a>
            <span class="text-xs text-stone-400">حسابات محطة الخرسانة</span>
        @endif
        {{-- زرار القفل بيظهر على الموبايل بس (lg:hidden) --}}
        <button type="button" data-sidebar-close class="sidebar-close lg:hidden" aria-label="قفل القايمة">✕</button>
    </div>

    <nav class="sidebar-scroll">
        {{-- على السيرفر المركزي مفيش شاشات محطة، فيه قايمة المحطات بس --}}
        @if (\App\Enums\AppMode::Central->isActive())
            <a href="{{ route('central.index') }}" @class(['sidebar-link', 'is-active' => request()->routeIs('central.*')])>المحطات</a>
        @else
            {{-- أكتر حاجة بتتعمل في اليوم: تسجيل نقلة، فليها زرار واضح فوق (لمدخل البيانات بس) --}}
            @can('edit-data')
                <a href="{{ route('trips.create') }}" class="sidebar-cta">+ نقلة جديدة</a>
            @endcan

            <a href="{{ route('dashboard') }}" @class(['sidebar-link mb-2', 'is-active' => request()->routeIs('dashboard')])>الرئيسية</a>

            {{-- كل رابط: [اسم الـ route => الكلام اللي بيظهر] --}}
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
                {{-- التقارير كلها بتبدأ بـ "reports." فبنقارن اسم الـ route كامل، عشان ميتلوّنوش كلهم مع بعض.
                     غير كده: Str::before بياخد أول جزء ("trips.index" ← "trips") عشان أي صفحة في القسم (إضافة، تعديل، عرض) تلوّن الرابط --}}
                @php($isActive = fn ($route) => str_starts_with($route, 'reports.') ? request()->routeIs($route) : request()->routeIs(Str::before($route, '.').'.*'))
                @php($groupActive = collect(array_keys($links))->contains($isActive))

                {{-- كل مجموعة <details>: بتفتح وتقفل من غير JavaScript.
                     لما تفتح بتزق اللي تحتها لتحت جوه القايمة الجانبية (مش بتطلع فوق المحتوى).
                     المجموعة اللي فيها الصفحة الحالية بتبقى مفتوحة لوحدها (open) --}}
                <details class="sidebar-group" @if ($groupActive) open @endif>
                    <summary @class(['sidebar-group-title', 'text-white' => $groupActive])>
                        <span>{{ $group }}</span>
                        {{-- سهم صغير: بيشاور لتحت لما المجموعة مفتوحة، وللشمال لما تكون مقفولة --}}
                        <svg class="sidebar-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </summary>
                    <div class="sidebar-group-links">
                        @foreach ($links as $route => $label)
                            <a href="{{ route($route) }}" @class(['sidebar-link', 'is-active' => $isActive($route)])
                               @if ($isActive($route)) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                </details>
            @endforeach
        @endif
    </nav>

    {{-- تحت خالص: مين اللي داخل، وزرار الخروج --}}
    <div class="sidebar-user">
        <div class="min-w-0">
            {{-- auth()->user() = المستخدم اللي داخل دلوقتي --}}
            <p class="truncate text-sm font-medium text-white">{{ auth()->user()->name }}</p>
            <p class="text-xs text-stone-400">{{ auth()->user()->role->label() }}</p>
        </div>
        {{-- الخروج لازم يكون POST مش رابط عادي، عشان محدش يقدر يخرّجك برابط --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf {{-- رمز حماية بيتأكد إن الفورم جاي من البرنامج نفسه --}}
            <button type="submit" class="rounded-md border border-white/15 px-3 py-1.5 text-sm text-stone-200 hover:bg-white/10">خروج</button>
        </form>
    </div>
</aside>
