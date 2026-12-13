{{-- قالب الصفحات الداخلية (بعد الدخول): فيه شريط علوي ومكان للمحتوى --}}
@extends('layouts.base')

@section('body')
    <header class="bg-slate-800 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold">{{ config('app.name') }}</a>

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
        @yield('content')
    </main>
@endsection
