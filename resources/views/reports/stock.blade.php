{{-- تقرير المخزن: لكل خامة أول الفترة + الشرا − الاستهلاك ± التسويات = آخر الفترة --}}
{{-- جاية من: MaterialReportController::stock() --}}
@extends('layouts.app')

@section('title', 'تقرير المخزن')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">تقرير المخزن</h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    <form method="GET" action="{{ route('reports.stock') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'to'])
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow print:shadow-none">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الخامة</th>
                    <th class="p-3">أول الفترة</th>
                    <th class="p-3">مشتريات</th>
                    <th class="p-3">استهلاك</th>
                    <th class="p-3">تسويات</th>
                    <th class="p-3">آخر الفترة</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php($material = $row['material'])
                    {{-- لو آخر الفترة تحت حد الطلب أو بالسالب: أحمر --}}
                    @php($isLow = $row['closing'] < 0 || ($material->reorder_level !== null && $row['closing'] <= $material->reorder_level))
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">
                            <a href="{{ route('materials.show', $material) }}" class="text-blue-700 hover:underline">{{ $material->name }}</a>
                            <span class="text-sm text-slate-500">({{ $material->unit->label() }})</span>
                        </td>
                        <td class="p-3" dir="ltr">{{ $row['opening'] + 0 }}</td>
                        <td class="p-3 text-green-700">{{ $row['purchased'] + 0 }}</td>
                        <td class="p-3 text-red-700">{{ $row['consumed'] + 0 }}</td>
                        <td class="p-3" dir="ltr">{{ $row['adjusted'] + 0 }}</td>
                        <td dir="ltr" @class(['p-3 text-right font-bold', 'text-red-700' => $isLow])>{{ $row['closing'] + 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش خامات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-sm text-slate-500">الاستهلاك محسوب من وصفة كل خلطة × كمية النقلات. الأحمر = تحت حد الطلب.</p>
@endsection
