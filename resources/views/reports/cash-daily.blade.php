{{-- تقرير الخزنة اليومي: رصيد أول اليوم + الوارد − المنصرف = رصيد آخر اليوم، لكل خزنة --}}
{{-- جاية من: ReportController::cashDaily() --}}
@extends('layouts.app')

@section('title', 'الخزنة يوم '.$date)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">تقرير الخزنة — يوم {{ $date }}</h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    {{-- اختيار اليوم، وزراير اليوم اللي قبله واللي بعده --}}
    <form method="GET" action="{{ route('reports.cash-daily') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
        <a href="{{ route('reports.cash-daily', ['date' => $previousDate]) }}" class="rounded bg-slate-200 px-3 py-2 hover:bg-slate-300">→ اليوم اللي قبله</a>
        <div>
            <label for="date" class="mb-1 block text-sm font-medium">اليوم</label>
            <input id="date" name="date" type="date" value="{{ $date }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        <a href="{{ route('reports.cash-daily', ['date' => $nextDate]) }}" class="rounded bg-slate-200 px-3 py-2 hover:bg-slate-300">اليوم اللي بعده ←</a>
        @include('partials.field-error', ['field' => 'date'])
    </form>

    {{-- الملخص: سطر لكل خزنة وسطر للإجمالي --}}
    <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow print:shadow-none">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الخزنة</th>
                    <th class="p-3">رصيد أول اليوم</th>
                    <th class="p-3">وارد</th>
                    <th class="p-3">منصرف</th>
                    <th class="p-3">رصيد آخر اليوم</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['accounts'] as $row)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium"><a href="{{ route('cash-accounts.show', $row['account']) }}" class="text-blue-700 hover:underline">{{ $row['account']->name }}</a></td>
                        <td class="p-3" dir="ltr">{{ number_format($row['opening'], 2) }}</td>
                        <td class="p-3 text-green-700">{{ number_format($row['in'], 2) }}</td>
                        <td class="p-3 text-red-700">{{ number_format($row['out'], 2) }}</td>
                        <td @class(['p-3 font-bold', 'text-red-700' => str_starts_with($row['closing'], '-')]) dir="ltr">{{ number_format($row['closing'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td class="p-3">الإجمالي <span class="block text-xs font-normal text-slate-500">من غير التحويلات بين الخزن</span></td>
                    <td class="p-3" dir="ltr">{{ number_format($report['totals']['opening'], 2) }}</td>
                    <td class="p-3 text-green-700">{{ number_format($report['totals']['in'], 2) }}</td>
                    <td class="p-3 text-red-700">{{ number_format($report['totals']['out'], 2) }}</td>
                    <td class="p-3" dir="ltr">{{ number_format($report['totals']['closing'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- التفاصيل: حركات اليوم لكل خزنة فيها حركات --}}
    @foreach ($report['accounts'] as $row)
        @continue($row['entries'] === [])
        <h2 class="mb-2 text-lg font-bold">حركات {{ $row['account']->name }}</h2>
        <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow print:shadow-none">
            <table class="w-full text-right text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="p-2">الحركة</th>
                        <th class="p-2">البيان</th>
                        <th class="p-2">وارد</th>
                        <th class="p-2">منصرف</th>
                        <th class="p-2">الرصيد</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row['entries'] as $entry)
                        <tr class="border-t border-slate-200">
                            <td class="p-2">{{ $entry['kind']->label() }}</td>
                            <td class="p-2">{{ $entry['description'] }}</td>
                            <td class="p-2 text-green-700">{{ $entry['in'] ? number_format($entry['in'], 2) : '' }}</td>
                            <td class="p-2 text-red-700">{{ $entry['out'] ? number_format($entry['out'], 2) : '' }}</td>
                            <td class="p-2 font-medium" dir="ltr">{{ number_format($entry['balance'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @if (collect($report['accounts'])->every(fn ($row) => $row['entries'] === []))
        <p class="rounded bg-slate-100 p-4 text-slate-600">مفيش حركات خزنة في اليوم ده.</p>
    @endif
@endsection
