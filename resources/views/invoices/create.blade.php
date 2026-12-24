{{-- عمل فاتورة على خطوتين: 1) اختار العميل والفترة  2) راجع النقلات واحفظ --}}
{{-- جاية من: InvoiceController::create() ← الفورم بيتبعت لـ: InvoiceController::store() --}}
@extends('layouts.app')

@section('title', 'فاتورة جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">فاتورة جديدة</h1>

    {{-- الخطوة 1: فورم GET، يعني الاختيارات بتتحط في الرابط والصفحة بتفتح تاني بالنقلات --}}
    <form method="GET" action="{{ route('invoices.create') }}" class="mb-6 grid gap-4 rounded-lg bg-white p-6 shadow sm:grid-cols-2">
        <div class="space-y-4 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-4 sm:space-y-0">
            @include('partials.customer-project-fields', ['customerId' => $filters['customer_id'] ?? null, 'projectId' => $filters['project_id'] ?? null])
        </div>
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" required value="{{ $filters['from'] ?? '' }}" class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'from'])
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" required value="{{ $filters['to'] ?? '' }}" class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'to'])
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض النقلات اللي لسه متفوترتش</button>
        </div>
    </form>

    {{-- الخطوة 2: بتظهر بس بعد ما تختار العميل والفترة --}}
    @if ($trips !== null)
        @if ($trips->isEmpty())
            <p class="rounded bg-yellow-50 p-4 text-yellow-800">مفيش نقلات متفوترتش للعميل ده في الفترة دي.</p>
        @else
            <form method="POST" action="{{ route('invoices.store') }}" class="space-y-4 rounded-lg bg-white p-6 shadow">
                @csrf
                {{-- hidden = خانات مخفية بتبعت اختيارات الخطوة 1 مع الحفظ --}}
                <input type="hidden" name="customer_id" value="{{ $filters['customer_id'] }}">
                <input type="hidden" name="project_id" value="{{ $filters['project_id'] ?? '' }}">
                <input type="hidden" name="period_from" value="{{ $filters['from'] }}">
                <input type="hidden" name="period_to" value="{{ $filters['to'] }}">

                @include('partials.field-error', ['field' => 'trip_ids'])

                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="p-2"></th>
                                <th class="p-2">التاريخ</th>
                                <th class="p-2">رقم الأمر</th>
                                <th class="p-2">المشروع</th>
                                <th class="p-2">الخلطة</th>
                                <th class="p-2">الكمية</th>
                                <th class="p-2">الخرسانة</th>
                                <th class="p-2">المضخة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trips as $trip)
                                <tr class="border-t border-slate-200">
                                    {{-- trip_ids[] = الأقواس معناها إن المتصفح هيبعت كل النقلات المتعلّم عليها كقايمة --}}
                                    <td class="p-2"><input type="checkbox" name="trip_ids[]" value="{{ $trip->id }}" checked></td>
                                    <td class="whitespace-nowrap p-2">{{ $trip->trip_date->format('Y-m-d') }}</td>
                                    <td class="p-2">{{ $trip->order_number }}</td>
                                    <td class="p-2">{{ $trip->project->name }}</td>
                                    <td class="p-2">{{ $trip->mixType->name }}</td>
                                    <td class="p-2">{{ $trip->quantity }}</td>
                                    <td class="p-2">{{ number_format($trip->total, 2) }}</td>
                                    <td class="p-2">{{ $trip->has_pump ? number_format($trip->pump_price, 2) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-slate-500">شيل العلامة من أي نقلة مش عايزها في الفاتورة دي. الإجمالي بيتحسب وقت الحفظ.</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="invoice_date" class="mb-1 block text-sm font-medium">تاريخ الفاتورة</label>
                        <input id="invoice_date" name="invoice_date" type="date" required value="{{ old('invoice_date', today()->format('Y-m-d')) }}"
                               class="w-full rounded border border-slate-300 px-3 py-2">
                        @include('partials.field-error', ['field' => 'invoice_date'])
                    </div>
                    <div>
                        <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                        <input id="notes" name="notes" type="text" value="{{ old('notes') }}" class="w-full rounded border border-slate-300 px-3 py-2">
                        @include('partials.field-error', ['field' => 'notes'])
                    </div>
                </div>

                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">اعمل الفاتورة</button>
            </form>
        @endif
    @endif
@endsection
