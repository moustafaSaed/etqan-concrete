{{-- قايمة تسويات الجرد --}}
{{-- جاية من: StockAdjustmentController::index() --}}
@extends('layouts.app')

@section('title', 'تسويات الجرد')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">تسويات الجرد</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('stock-adjustments.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ تسوية جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">الخامة</th>
                    <th class="p-3">الكمية</th>
                    <th class="p-3">السبب</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($adjustments as $adjustment)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $adjustment->adjustment_date->format('Y-m-d') }}</td>
                        <td class="p-3"><a href="{{ route('materials.show', $adjustment->material) }}" class="text-blue-700 hover:underline">{{ $adjustment->material->name }}</a></td>
                        {{-- الموجب أخضر والسالب أحمر. dir="ltr" عشان علامة السالب تبان صح --}}
                        <td dir="ltr" @class(['p-3 text-right font-medium', 'text-green-700' => ! str_starts_with($adjustment->quantity, '-'), 'text-red-700' => str_starts_with($adjustment->quantity, '-')])>
                            {{ $adjustment->quantity + 0 }} {{ $adjustment->material->unit->label() }}
                        </td>
                        <td class="p-3">{{ $adjustment->reason }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('stock-adjustments.edit', $adjustment) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">مفيش تسويات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $adjustments->links() }}</div>
@endsection
