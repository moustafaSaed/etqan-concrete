{{-- قايمة الخامات --}}
@extends('layouts.app')

@section('title', 'الخامات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الخامات</h1>
        @can('edit-data')
            <a href="{{ route('materials.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ خامة جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الخامة</th>
                    <th class="p-3">الوحدة</th>
                    <th class="p-3">رصيد أول المدة</th>
                    <th class="p-3">حد الطلب</th>
                    <th class="p-3">الحالة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($materials as $material)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $material->name }}</td>
                        <td class="p-3">{{ $material->unit->label() }}</td>
                        <td class="p-3">{{ $material->opening_stock + 0 }}</td>
                        <td class="p-3">{{ $material->reorder_level !== null ? $material->reorder_level + 0 : '—' }}</td>
                        <td class="p-3">
                            @if ($material->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغالة</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوفة</span>
                            @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('materials.edit', $material) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش خامات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
