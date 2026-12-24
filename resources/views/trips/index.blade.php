{{-- قايمة النقلات، الأحدث فوق --}}
{{-- جاية من: TripController::index() --}}
@extends('layouts.app')

@section('title', 'النقلات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">النقلات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('trips.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ نقلة جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">رقم الأمر</th>
                    <th class="p-3">العميل / المشروع</th>
                    <th class="p-3">الخلطة</th>
                    <th class="p-3">الكمية م³</th>
                    <th class="p-3">سعر المتر</th>
                    <th class="p-3">الإجمالي</th>
                    <th class="p-3">المضخة</th>
                    <th class="p-3">العربية / السواق</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($trips as $trip)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $trip->trip_date->format('Y-m-d') }}</td>
                        <td class="p-3 font-medium">{{ $trip->order_number }}</td>
                        <td class="p-3">
                            <a href="{{ route('customers.show', $trip->project->customer) }}" class="text-blue-700 hover:underline">{{ $trip->project->customer->name }}</a>
                            <div class="text-slate-500">{{ $trip->project->name }}</div>
                        </td>
                        <td class="p-3">{{ $trip->mixType->name }}</td>
                        <td class="p-3">{{ $trip->quantity }}</td>
                        <td class="p-3">
                            {{ number_format($trip->unit_price, 2) }}
                            {{-- علامة واضحة لو السعر اتكتب بالإيد --}}
                            @if ($trip->price_is_manual)
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">يدوي</span>
                            @endif
                        </td>
                        <td class="p-3 font-medium">{{ number_format($trip->total, 2) }}</td>
                        {{-- المضخة: سعرها لو موجودة، وشَرطة لو مفيش --}}
                        <td class="p-3">{{ $trip->has_pump ? number_format($trip->pump_price, 2) : '—' }}</td>
                        <td class="p-3">
                            {{ $trip->truck->label() }}
                            <div class="text-slate-500">{{ $trip->driver->name }}</div>
                        </td>
                        @can('edit-data')
                            <td class="p-3">
                                {{-- النقلة اللي اتفوترت متتعدّلش، فبنوري رقم فاتورتها بدل زرار التعديل --}}
                                @if ($trip->invoice_id)
                                    <a href="{{ route('invoices.show', $trip->invoice_id) }}" class="text-slate-500 hover:underline">فاتورة {{ $trip->invoice_id }}</a>
                                @else
                                    <a href="{{ route('trips.edit', $trip) }}" class="text-blue-700 hover:underline">تعديل</a>
                                @endif
                            </td>
                        @endcan
                    </tr>
                    {{-- الملاحظات في سطر صغير تحت النقلة لو موجودة --}}
                    @if ($trip->notes)
                        <tr><td colspan="10" class="px-3 pb-3 text-xs text-slate-500">ملاحظات: {{ $trip->notes }}</td></tr>
                    @endif
                @empty
                    <tr><td colspan="10" class="p-6 text-center text-slate-500">مفيش نقلات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $trips->links() }}</div>
@endsection
