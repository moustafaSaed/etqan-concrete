{{-- صفحة العربية: أرقامها في فترة، ونقلاتها وسولارها وصيانتها --}}
{{-- جاية من: FleetReportController::truck() --}}
@extends('layouts.app')

@section('title', 'العربية '.$truck->label())

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold">العربية {{ $truck->label() }}</h1>
            <p class="text-slate-500">
                السعة: {{ $truck->capacity_m3 !== null ? ($truck->capacity_m3 + 0).' م³' : 'مش متسجّلة' }}
                @unless ($truck->is_active) — <span class="text-red-700">موقوفة</span> @endunless
            </p>
            @if ($truck->notes) <p class="text-sm text-slate-500">{{ $truck->notes }}</p> @endif
        </div>
        <div class="flex gap-2 print:hidden">
            @can('edit-data')
                {{-- العربية الموقوفة مينفعش يتسجّل لها تموين جديد --}}
                @if ($truck->is_active)
                    <a href="{{ route('fuel-fills.create', ['truck_id' => $truck->id]) }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ تموين سولار</a>
                @endif
                <a href="{{ route('trucks.edit', $truck) }}" class="rounded px-4 py-2 text-blue-700 hover:bg-slate-100">تعديل البيانات</a>
            @endcan
            <button type="button" onclick="window.print()" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">طباعة</button>
        </div>
    </div>

    @include('partials.period-filter', ['action' => route('trucks.show', $truck), 'filters' => $filters])

    @php($s = $report['summary'])
    @php($show = fn ($value) => $value === null ? '—' : number_format($value, 2))

    {{-- كروت الأرقام --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">نقلات / أمتار</p>
            <p class="mt-1 text-xl font-bold">{{ $s['trips'] }} / {{ number_format($s['quantity'], 2) }} م³</p>
            <p class="text-xs text-slate-500">متوسط النقلة {{ $show($s['avg_per_trip']) }} م³ @if ($s['capacity_use'] !== null) ({{ $s['capacity_use'] }}% من السعة) @endif</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">سولار</p>
            <p class="mt-1 text-xl font-bold">{{ number_format($s['liters'], 2) }} لتر</p>
            <p class="text-xs text-slate-500">{{ $show($s['liters_per_m3']) }} لتر/م³ — {{ $show($s['liters_per_hour']) }} لتر/ساعة ({{ number_format($s['hours'], 2) }} ساعة)</p>
            @if ($s['trips_without_hours'] > 0)
                <p class="text-xs text-amber-700">{{ $s['trips_without_hours'] }} نقلة من غير ساعات تشغيل، فلتر/ساعة مش محسوب</p>
            @endif
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">تكلفة التشغيل (سولار + صيانة)</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($s['operating_cost'], 2) }} ج</p>
            <p class="text-xs text-slate-500">سولار {{ number_format($s['fuel_cost'], 2) }} + صيانة {{ number_format($s['maintenance'], 2) }}</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">تكلفة المتر / إيراد الخرسانة</p>
            <p class="mt-1 text-xl font-bold">{{ $show($s['cost_per_m3']) }} ج/م³</p>
            <p class="text-xs text-slate-500">إيراد الخرسانة {{ number_format($s['revenue'], 2) }} ج (من غير المضخة)</p>
        </div>
    </div>

    <h2 class="mb-2 text-lg font-bold">النقلات</h2>
    <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th class="p-2">التاريخ</th><th class="p-2">رقم الأمر</th><th class="p-2">العميل / المشروع</th><th class="p-2">الخلطة</th><th class="p-2">م³</th><th class="p-2">ساعات</th><th class="p-2">السواق</th></tr>
            </thead>
            <tbody>
                @forelse ($report['trips'] as $trip)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $trip->trip_date->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $trip->order_number }}</td>
                        <td class="p-2">{{ $trip->project->customer->name }} / {{ $trip->project->name }}</td>
                        <td class="p-2">{{ $trip->mixType->name }}</td>
                        <td class="p-2">{{ $trip->quantity + 0 }}</td>
                        <td class="p-2">{{ $trip->operating_hours !== null ? $trip->operating_hours + 0 : '—' }}</td>
                        <td class="p-2">{{ $trip->driver->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-4 text-center text-slate-500">مفيش نقلات في الفترة دي.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-2 text-lg font-bold">السولار</h2>
    <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th class="p-2">التاريخ</th><th class="p-2">لترات</th><th class="p-2">سعر اللتر</th><th class="p-2">الإجمالي</th><th class="p-2">العداد</th><th class="p-2">اتدفع</th></tr>
            </thead>
            <tbody>
                @forelse ($report['fills'] as $fill)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $fill->fill_date->format('Y-m-d') }}</td>
                        <td class="p-2">{{ number_format($fill->liters, 2) }}</td>
                        <td class="p-2">{{ number_format($fill->price_per_liter, 2) }}</td>
                        <td class="p-2">{{ number_format($fill->total, 2) }}</td>
                        <td class="p-2">{{ $fill->odometer ?? '—' }}</td>
                        <td class="p-2">{{ $fill->paidByLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-4 text-center text-slate-500">مفيش تموين في الفترة دي.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-2 text-lg font-bold">الصيانة والمصروفات</h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th class="p-2">التاريخ</th><th class="p-2">البند</th><th class="p-2">البيان</th><th class="p-2">المبلغ</th></tr>
            </thead>
            <tbody>
                @forelse ($report['expenses'] as $expense)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $expense->expense_date->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $expense->category->name }}</td>
                        <td class="p-2">{{ $expense->description }}</td>
                        <td class="p-2">{{ number_format($expense->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-4 text-center text-slate-500">مفيش مصروفات على العربية دي في الفترة دي.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
