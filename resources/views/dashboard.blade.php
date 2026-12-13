{{-- اللوحة الرئيسية: أرقام النهارده والمديونيات --}}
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

    <h2 class="mb-2 mt-6 text-lg font-bold">النهارده ({{ today()->format('Y-m-d') }})</h2>
    <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">نقلات النهارده</p>
            <p class="mt-1 text-2xl font-bold">{{ $todayTripsCount }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">أمتار النهارده</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($todayQuantity, 2) }} م³</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">مبيعات النهارده (خرسانة + مضخات)</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($todaySales, 2) }} ج</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">مدفوعات النهارده</p>
            <p class="mt-1 text-2xl font-bold">{{ number_format($todayPayments, 2) }} ج</p>
        </div>
    </div>

    <h2 class="mb-2 mt-6 text-lg font-bold">المديونيات</h2>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي المديونيات</p>
            <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($totalDebts, 2) }} ج</p>
            <p class="mt-1 text-xs text-slate-500">على {{ $debtorsCount }} عميل</p>
            <a href="{{ route('reports.debts') }}" class="mt-2 inline-block text-sm text-blue-700 hover:underline">تقرير المديونيات كامل</a>
        </div>

        <div class="rounded-lg bg-white p-4 shadow sm:col-span-2">
            <p class="mb-2 text-sm text-slate-500">أكبر 5 مديونيات</p>
            @forelse ($topDebts as $customerId => $balance)
                <div class="flex justify-between border-t border-slate-100 py-1.5">
                    <a href="{{ route('customers.statement', $customerId) }}" class="text-blue-700 hover:underline">{{ $customers[$customerId]->name }}</a>
                    <span class="font-medium">{{ number_format($balance, 2) }} ج</span>
                </div>
            @empty
                <p class="text-slate-500">مفيش مديونيات.</p>
            @endforelse
        </div>
    </div>
@endsection
