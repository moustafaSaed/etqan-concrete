{{-- صفحة تسجيل الدخول --}}
@extends('layouts.base')

@section('title', 'تسجيل الدخول')

@section('body')
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
            <h1 class="mb-6 text-center text-2xl font-bold">{{ config('app.name') }}</h1>

            <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1 block text-sm font-medium">اسم المستخدم</label>
                    {{-- old() بيرجّع اللي اتكتب قبل كده لو الدخول فشل، عشان المستخدم ميكتبش تاني --}}
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                           class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:outline-none">
                    {{-- @error بيعرض رسالة الغلط الخاصة بالخانة دي لو موجودة --}}
                    @error('username')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium">كلمة السر</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded border border-slate-300 px-3 py-2 focus:border-slate-500 focus:outline-none">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1">
                    افتكرني على الجهاز ده
                </label>

                <button type="submit" class="w-full rounded bg-slate-800 py-2 font-medium text-white hover:bg-slate-700">
                    دخول
                </button>
            </form>
        </div>
    </div>
@endsection
