{{-- قالب الصفحات الداخلية (بعد الدخول): قايمة جانبية على اليمين + مكان للمحتوى --}}
@extends('layouts.base')

@section('body')
    {{-- القايمة الجانبية في ملف لوحدها عشان القالب يفضل قصير وسهل يتقري --}}
    @include('partials.sidebar')

    {{-- خلفية غامقة ورا القايمة على الموبايل: لما تدوس عليها القايمة تتقفل --}}
    <div class="sidebar-backdrop lg:hidden" data-sidebar-close></div>

    {{-- lg:mr-64 = على الشاشات الكبيرة بنسيب مكان القايمة (عرضها 16rem) على اليمين --}}
    <div class="min-h-screen lg:mr-64 print:mr-0">
        {{-- شريط صغير فوق بيظهر على الموبايل بس: فيه زرار فتح القايمة واسم البرنامج --}}
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/95 px-4 py-2.5 backdrop-blur lg:hidden print:hidden">
            {{-- aria-expanded بيقول لقارئ الشاشة القايمة مفتوحة ولا لأ، والـ JS بيغيّره --}}
            <button type="button" data-sidebar-open aria-controls="sidebar" aria-expanded="false"
                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-100">
                ☰ القايمة
            </button>
            <span class="font-bold">{{ config('app.name') }}</span>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 lg:px-8 lg:py-8">
            {{-- رسالة النجاح اللي الكنترولر بعتها بـ with('success') بتظهر هنا مرة واحدة --}}
            @if (session('success'))
                <p class="mb-4 rounded-md border-r-4 border-green-600 bg-green-50 p-3 text-green-800" role="status">{{ session('success') }}</p>
            @endif
            {{-- ورسالة التحذير اللي الكنترولر بعتها بـ with('error') --}}
            @if (session('error'))
                <p class="mb-4 rounded-md border-r-4 border-red-600 bg-red-50 p-3 text-red-800" role="alert">{{ session('error') }}</p>
            @endif

            @yield('content')
        </main>
    </div>
@endsection
