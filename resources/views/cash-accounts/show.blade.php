{{-- كشف حساب خزنة: كل الحركات بالترتيب ومعاها الرصيد بعد كل حركة --}}
{{-- جاية من: CashAccountController::show() --}}
@extends('layouts.app')

@section('title', 'كشف '.$account->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">
            كشف {{ $account->name }}
            <span class="text-base font-normal text-slate-500">({{ $account->type->label() }})</span>
        </h1>
        <div class="flex gap-2 print:hidden">
            @can('edit-data')
                <a href="{{ route('cash-transactions.create', ['direction' => 'in']) }}" class="rounded bg-green-700 px-4 py-2 text-white hover:bg-green-600">+ وارد</a>
                <a href="{{ route('cash-transactions.create', ['direction' => 'out']) }}" class="rounded bg-red-700 px-4 py-2 text-white hover:bg-red-600">+ منصرف</a>
            @endcan
            <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">طباعة</button>
        </div>
    </div>

    {{-- فلتر الفترة --}}
    <form method="GET" action="{{ route('cash-accounts.show', $account) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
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
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-2">التاريخ</th>
                    <th class="p-2">الحركة</th>
                    <th class="p-2">البيان</th>
                    <th class="p-2">وارد</th>
                    <th class="p-2">منصرف</th>
                    <th class="p-2">الرصيد</th>
                </tr>
            </thead>
            <tbody>
                {{-- رصيد أول الفترة: الافتتاحي + كل اللي قبل "من تاريخ" --}}
                <tr class="border-t border-slate-200 bg-slate-50">
                    <td class="p-2" colspan="5">
                        {{ empty($filters['from']) ? 'الرصيد الافتتاحي' : 'رصيد قبل '.$filters['from'] }}
                    </td>
                    <td class="p-2 font-medium" dir="ltr">{{ number_format($ledger['opening'], 2) }}</td>
                </tr>

                @forelse ($ledger['entries'] as $entry)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $entry['date']->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $entry['kind']->label() }}</td>
                        <td class="p-2">{{ $entry['description'] }}</td>
                        <td class="p-2 text-green-700">{{ $entry['in'] ? number_format($entry['in'], 2) : '' }}</td>
                        <td class="p-2 text-red-700">{{ $entry['out'] ? number_format($entry['out'], 2) : '' }}</td>
                        {{-- الرصيد السالب بالأحمر. dir="ltr" عشان علامة السالب تبان صح --}}
                        <td @class(['p-2 font-medium', 'text-red-700' => str_starts_with($entry['balance'], '-')]) dir="ltr">{{ number_format($entry['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش حركات في الفترة دي.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td class="p-2" colspan="3">الإجمالي</td>
                    <td class="p-2 text-green-700">{{ number_format($ledger['total_in'], 2) }}</td>
                    <td class="p-2 text-red-700">{{ number_format($ledger['total_out'], 2) }}</td>
                    <td @class(['p-2', 'text-red-700' => str_starts_with($ledger['closing'], '-')]) dir="ltr">{{ number_format($ledger['closing'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="mt-4 text-lg font-bold">
        الرصيد {{ empty($filters['to']) ? 'دلوقتي' : 'في آخر يوم '.$filters['to'] }}: {{ number_format($ledger['closing'], 2) }} ج
    </p>
    @if (str_starts_with($ledger['closing'], '-'))
        <p class="mt-2 rounded bg-red-50 p-3 text-red-800">⚠️ الرصيد بالسالب: غالبًا فيه فلوس دخلت الخزنة ومتسجّلتش، أو مصروف اتسجّل على الخزنة الغلط.</p>
    @endif
@endsection
