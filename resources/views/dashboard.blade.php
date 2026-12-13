{{-- اللوحة الرئيسية --}}
@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">أهلًا يا {{ $user->name }}</h1>

    {{-- @can بيعرض الجزء ده لمدخل البيانات بس --}}
    @can('edit-data')
        <p class="rounded bg-green-50 p-4 text-green-800">صلاحيتك: إضافة وتعديل البيانات.</p>
    @else
        <p class="rounded bg-blue-50 p-4 text-blue-800">صلاحيتك: الاطلاع على التقارير والحسابات.</p>
    @endcan

    {{-- هنا هتظهر أرقام النهارده والمديونيات لما نوصل لمرحلة التقارير --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">نقلات النهارده</p>
            <p class="mt-1 text-2xl font-bold">—</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">أمتار النهارده</p>
            <p class="mt-1 text-2xl font-bold">—</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي المديونيات</p>
            <p class="mt-1 text-2xl font-bold">—</p>
        </div>
    </div>
@endsection
