{{-- تقرير الأسطول: لكل عربية شغلها (نقلات، أمتار، ساعات) ومصروفها (سولار، صيانة) وكفاءتها --}}
{{-- جاية من: FleetReportController::index() --}}
@extends('layouts.app')

@section('title', 'تقرير الأسطول')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">تقرير الأسطول</h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    @include('partials.period-filter', ['action' => route('reports.fleet'), 'filters' => $filters])
    <p class="mb-2 text-sm text-slate-500">الفترة: {{ $filters['from'] ?? 'من الأول' }} ← {{ $filters['to'] ?? 'لحد النهارده' }}</p>

    {{-- "—" = مفيش رقم نقسم عليه (مثلًا مفيش ساعات تشغيل متسجّلة) --}}
    @php($show = fn ($value, $suffix = '') => $value === null ? '—' : number_format($value, 2).$suffix)

    <div class="overflow-x-auto rounded-lg bg-white shadow print:shadow-none">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-2">العربية</th>
                    <th class="p-2">نقلات</th>
                    <th class="p-2">أمتار</th>
                    <th class="p-2">متوسط النقلة</th>
                    <th class="p-2">ساعات</th>
                    <th class="p-2">سولار (لتر)</th>
                    <th class="p-2">لتر/م³</th>
                    <th class="p-2">لتر/ساعة</th>
                    <th class="p-2">تكلفة السولار</th>
                    <th class="p-2">صيانة</th>
                    <th class="p-2">تكلفة المتر</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr class="border-t border-slate-200">
                        <td class="p-2 font-medium"><a href="{{ route('trucks.show', ['truck' => $row['truck'], 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null]) }}" class="text-blue-700 hover:underline">{{ $row['truck']->label() }}</a></td>
                        <td class="p-2">{{ $row['trips'] }}</td>
                        <td class="p-2">{{ number_format($row['quantity'], 2) }}</td>
                        <td class="p-2">
                            {{ $show($row['avg_per_trip']) }}
                            {{-- نسبة المتوسط من سعة العربية: لو قليلة يبقى العربية بتطلع مش مليانة --}}
                            @if ($row['capacity_use'] !== null) <span class="text-xs text-slate-500">({{ $row['capacity_use'] }}% من السعة)</span> @endif
                        </td>
                        <td class="p-2">{{ number_format($row['hours'], 2) }}</td>
                        <td class="p-2">{{ number_format($row['liters'], 2) }}</td>
                        <td class="p-2">{{ $show($row['liters_per_m3']) }}</td>
                        <td class="p-2">{{ $show($row['liters_per_hour']) }}</td>
                        <td class="p-2">{{ number_format($row['fuel_cost'], 2) }}</td>
                        <td class="p-2">{{ number_format($row['maintenance'], 2) }}</td>
                        <td class="p-2 font-medium">{{ $show($row['cost_per_m3']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="p-6 text-center text-slate-500">مفيش عربيات.</td></tr>
                @endforelse
            </tbody>
            @php($t = $report['totals'])
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td class="p-2">الإجمالي</td>
                    <td class="p-2">{{ $t['trips'] }}</td>
                    <td class="p-2">{{ number_format($t['quantity'], 2) }}</td>
                    <td class="p-2">{{ $show($t['avg_per_trip']) }}</td>
                    <td class="p-2">{{ number_format($t['hours'], 2) }}</td>
                    <td class="p-2">{{ number_format($t['liters'], 2) }}</td>
                    <td class="p-2">{{ $show($t['liters_per_m3']) }}</td>
                    <td class="p-2">{{ $show($t['liters_per_hour']) }}</td>
                    <td class="p-2">{{ number_format($t['fuel_cost'], 2) }}</td>
                    <td class="p-2">{{ number_format($t['maintenance'], 2) }}</td>
                    <td class="p-2">{{ $show($t['cost_per_m3']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="mt-2 text-sm text-slate-500">
        تكلفة المتر = (السولار + الصيانة) ÷ الأمتار. الصيانة = المصروفات اللي اخترت فيها العربية.
        <br>لتر/ساعة بيظهر بس لو كل نقلات العربية في الفترة متسجّل لها ساعات تشغيل (عشان الرقم ميطلعش غلط).
    </p>
@endsection
