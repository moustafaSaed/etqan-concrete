{{-- صفحة المورد = كشف حسابه: المشتريات والدفعات بالترتيب ومعاها الرصيد بعد كل حركة --}}
@extends('layouts.app')

@section('title', 'كشف حساب '.$supplier->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold">كشف حساب {{ $supplier->name }}</h1>
            @if ($supplier->phone) <p class="text-slate-500" dir="ltr">{{ $supplier->phone }}</p> @endif
            @if ($supplier->notes) <p class="text-sm text-slate-500">{{ $supplier->notes }}</p> @endif
        </div>
        <div class="flex gap-2 print:hidden">
            @can('edit-data')
                <a href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ شرا</a>
                <a href="{{ route('supplier-payments.create', ['supplier_id' => $supplier->id]) }}" class="rounded bg-green-700 px-4 py-2 text-white hover:bg-green-600">+ دفعة</a>
                <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded px-4 py-2 text-blue-700 hover:bg-slate-100">تعديل البيانات</a>
            @endcan
            <button type="button" onclick="window.print()" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">طباعة</button>
        </div>
    </div>

    {{-- فلتر الفترة --}}
    <form method="GET" action="{{ route('suppliers.show', $supplier) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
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
                    <th class="p-2">علينا</th>
                    <th class="p-2">دفعنا</th>
                    <th class="p-2">الرصيد</th>
                    @can('edit-data') <th class="p-2 print:hidden"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- رصيد أول الفترة: أول المدة + كل اللي قبل "من تاريخ" --}}
                <tr class="border-t border-slate-200 bg-slate-50">
                    <td class="p-2" colspan="5">{{ empty($filters['from']) ? 'رصيد أول المدة' : 'رصيد قبل '.$filters['from'] }}</td>
                    <td class="p-2 font-medium" dir="ltr">{{ number_format($statement['opening'], 2) }}</td>
                    @can('edit-data') <td class="print:hidden"></td> @endcan
                </tr>

                @forelse ($statement['entries'] as $entry)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $entry['date']->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $entry['kind']->label() }}</td>
                        <td class="p-2">{{ $entry['description'] }}</td>
                        <td class="p-2 text-red-700">{{ $entry['credit'] ? number_format($entry['credit'], 2) : '' }}</td>
                        <td class="p-2 text-green-700">{{ $entry['debit'] ? number_format($entry['debit'], 2) : '' }}</td>
                        <td class="p-2 font-medium" dir="ltr">{{ number_format($entry['balance'], 2) }}</td>
                        @can('edit-data')
                            <td class="p-2 print:hidden">
                                {{-- رابط التعديل حسب نوع الحركة --}}
                                <a href="{{ match ($entry['kind']) {
                                    \App\Enums\SupplierMovementKind::Purchase => route('purchases.edit', $entry['model']),
                                    \App\Enums\SupplierMovementKind::Fuel => route('fuel-fills.edit', $entry['model']),
                                    \App\Enums\SupplierMovementKind::Payment => route('supplier-payments.edit', $entry['model']),
                                } }}"
                                   class="text-blue-700 hover:underline">تعديل</a>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">مفيش حركات في الفترة دي.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td class="p-2" colspan="3">الإجمالي</td>
                    <td class="p-2 text-red-700">{{ number_format($statement['total_credit'], 2) }}</td>
                    <td class="p-2 text-green-700">{{ number_format($statement['total_debit'], 2) }}</td>
                    <td class="p-2" dir="ltr">{{ number_format($statement['closing'], 2) }}</td>
                    @can('edit-data') <td class="print:hidden"></td> @endcan
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="mt-4 text-lg font-bold">
        @if (str_starts_with($statement['closing'], '-'))
            دفعنا للمورد زيادة: {{ number_format(ltrim($statement['closing'], '-'), 2) }} ج (رصيد لينا عنده)
        @else
            علينا للمورد {{ empty($filters['to']) ? 'دلوقتي' : 'في آخر يوم '.$filters['to'] }}: {{ number_format($statement['closing'], 2) }} ج
        @endif
    </p>
@endsection
