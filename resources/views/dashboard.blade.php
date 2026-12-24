{{-- اللوحة الرئيسية: أرقام النهارده والمديونيات --}}
{{-- جاية من: DashboardController::__invoke() --}}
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

    {{-- الخزنة: الفلوس اللي معانا دلوقتي، واللي دخل وخرج النهارده --}}
    <h2 class="mb-2 mt-6 text-lg font-bold">الخزنة</h2>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">الفلوس اللي معانا دلوقتي (كل الخزن)</p>
            <p @class(['mt-1 text-2xl font-bold', 'text-red-700' => str_starts_with($cashToday['totals']['closing'], '-')])><span dir="ltr">{{ number_format($cashToday['totals']['closing'], 2) }}</span> ج</p>
            <a href="{{ route('reports.cash-daily') }}" class="mt-2 inline-block text-sm text-blue-700 hover:underline">تقرير الخزنة النهارده</a>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">وارد النهارده <span class="text-xs">(من غير التحويلات بين الخزن)</span></p>
            <p class="mt-1 text-2xl font-bold text-green-700">{{ number_format($cashToday['totals']['in'], 2) }} ج</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">منصرف النهارده <span class="text-xs">(من غير التحويلات بين الخزن)</span></p>
            <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($cashToday['totals']['out'], 2) }} ج</p>
        </div>
    </div>
    {{-- رصيد كل خزنة لوحدها --}}
    <div class="mt-4 rounded-lg bg-white p-4 shadow">
        @foreach ($cashToday['accounts'] as $row)
            <div class="flex justify-between border-t border-slate-100 py-1.5 first:border-t-0">
                <a href="{{ route('cash-accounts.show', $row['account']) }}" class="text-blue-700 hover:underline">{{ $row['account']->name }}</a>
                <span @class(['font-medium', 'text-red-700' => str_starts_with($row['closing'], '-')])><span dir="ltr">{{ number_format($row['closing'], 2) }}</span> ج</span>
            </div>
        @endforeach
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

    {{-- الخامات والموردين: بتظهر بس لو موديول الخامات مفتوح --}}
    @module('materials')
        <h2 class="mb-2 mt-6 text-lg font-bold">الخامات والموردين</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-white p-4 shadow">
                <p class="text-sm text-slate-500">إجمالي اللي علينا للموردين</p>
                <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($supplierDebts, 2) }} ج</p>
                <a href="{{ route('reports.supplier-debts') }}" class="mt-2 inline-block text-sm text-blue-700 hover:underline">مديونيات الموردين</a>
            </div>
            <div class="rounded-lg bg-white p-4 shadow sm:col-span-2">
                <p class="mb-2 text-sm text-slate-500">خامات محتاجة تتطلب (تحت حد الطلب)</p>
                @forelse ($lowStock as $row)
                    <div class="flex justify-between border-t border-slate-100 py-1.5">
                        <a href="{{ route('materials.show', $row['material']) }}" class="text-blue-700 hover:underline">{{ $row['material']->name }}</a>
                        <span class="font-medium text-red-700" dir="ltr">{{ $row['stock'] + 0 }} {{ $row['material']->unit->label() }}</span>
                    </div>
                @empty
                    <p class="text-slate-500">كل الخامات تمام.</p>
                @endforelse
                <a href="{{ route('reports.stock') }}" class="mt-2 inline-block text-sm text-blue-700 hover:underline">تقرير المخزن</a>
            </div>
        </div>
    @endmodule
@endsection
