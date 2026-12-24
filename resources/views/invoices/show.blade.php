{{-- صفحة الفاتورة: جاهزة للطباعة --}}
{{-- جاية من: InvoiceController::show() --}}
@extends('layouts.app')

@section('title', 'فاتورة رقم '.$invoice->id)

@section('content')
    {{-- print:hidden = الزراير دي متطلعش في الورقة المطبوعة --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
        <h1 class="text-2xl font-bold">فاتورة رقم {{ $invoice->id }}</h1>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">طباعة</button>
            @can('edit-data')
                <a href="{{ route('invoices.edit', $invoice) }}" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">تعديل</a>
            @endcan
        </div>
    </div>

    <div class="rounded-lg bg-white p-6 shadow print:shadow-none">
        <div class="mb-4 grid gap-2 sm:grid-cols-2">
            <div><span class="text-slate-500">العميل:</span> {{ $invoice->customer->name }}</div>
            <div><span class="text-slate-500">المشروع:</span> {{ $invoice->project?->name ?? 'كل المشاريع' }}</div>
            <div><span class="text-slate-500">تاريخ الفاتورة:</span> {{ $invoice->invoice_date->format('Y-m-d') }}</div>
            <div><span class="text-slate-500">الفترة:</span> من {{ $invoice->period_from->format('Y-m-d') }} لحد {{ $invoice->period_to->format('Y-m-d') }}</div>
        </div>

        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-2">التاريخ</th>
                    <th class="p-2">رقم الأمر</th>
                    <th class="p-2">المشروع</th>
                    <th class="p-2">الخلطة</th>
                    <th class="p-2">الكمية م³</th>
                    <th class="p-2">سعر المتر</th>
                    <th class="p-2">الخرسانة</th>
                    <th class="p-2">المضخة</th>
                    <th class="p-2">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->trips as $trip)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $trip->trip_date->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $trip->order_number }}</td>
                        <td class="p-2">{{ $trip->project->name }}</td>
                        <td class="p-2">{{ $trip->mixType->name }}</td>
                        <td class="p-2">{{ $trip->quantity }}</td>
                        <td class="p-2">{{ number_format($trip->unit_price, 2) }}</td>
                        <td class="p-2">{{ number_format($trip->total, 2) }}</td>
                        <td class="p-2">{{ $trip->has_pump ? number_format($trip->pump_price, 2) : '—' }}</td>
                        <td class="p-2 font-medium">{{ number_format($trip->amountDue(), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td colspan="8" class="p-2">إجمالي الفاتورة</td>
                    <td class="p-2">{{ number_format($invoice->total, 2) }} ج</td>
                </tr>
            </tfoot>
        </table>

        @if ($invoice->notes)
            <p class="mt-4 whitespace-pre-line text-sm"><span class="text-slate-500">ملاحظات:</span> {{ $invoice->notes }}</p>
        @endif
    </div>
@endsection
