{{-- قايمة الموردين مع بحث --}}
@extends('layouts.app')

@section('title', 'الموردين')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الموردين</h1>
        @can('edit-data')
            <a href="{{ route('suppliers.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ مورد جديد</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('suppliers.index') }}" class="mb-4 flex gap-2">
        <input name="q" type="search" value="{{ $search }}" placeholder="دوّر بالاسم أو التليفون"
               class="w-full max-w-sm rounded border border-slate-300 px-3 py-2">
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">بحث</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المورد</th>
                    <th class="p-3">التليفون</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">
                            {{ $supplier->name }}
                        </td>
                        <td class="p-3" dir="ltr">{{ $supplier->phone ?: '—' }}</td>
                        <td class="p-3">
                            @if ($supplier->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغال</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوف</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @can('edit-data')
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="text-blue-700 hover:underline">تعديل</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش موردين.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $suppliers->links() }}</div>
@endsection
