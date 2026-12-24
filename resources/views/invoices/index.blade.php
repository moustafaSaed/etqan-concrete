{{-- قايمة الفواتير، الأحدث فوق --}}
{{-- جاية من: InvoiceController::index() --}}
@extends('layouts.app')

@section('title', 'الفواتير')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الفواتير</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('invoices.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ فاتورة جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">رقم</th>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">العميل / المشروع</th>
                    <th class="p-3">الفترة</th>
                    <th class="p-3">عدد النقلات</th>
                    <th class="p-3">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($invoices as $invoice)
                    <tr class="border-t border-slate-200">
                        <td class="p-3"><a href="{{ route('invoices.show', $invoice) }}" class="font-medium text-blue-700 hover:underline">{{ $invoice->id }}</a></td>
                        <td class="whitespace-nowrap p-3">{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                        <td class="p-3">
                            {{ $invoice->customer->name }}
                            <div class="text-slate-500">{{ $invoice->project?->name ?? 'كل المشاريع' }}</div>
                        </td>
                        <td class="whitespace-nowrap p-3">{{ $invoice->period_from->format('Y-m-d') }} ← {{ $invoice->period_to->format('Y-m-d') }}</td>
                        {{-- trips_count جاي من withCount في الكنترولر --}}
                        <td class="p-3">{{ $invoice->trips_count }}</td>
                        <td class="p-3 font-medium">{{ number_format($invoice->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش فواتير لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
