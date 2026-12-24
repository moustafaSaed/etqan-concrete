{{-- (السيرفر المركزي) أرقام محطة واحدة: من الملخص اللي المحطة بعتته + آخر النقلات --}}
{{-- جاية من: CentralController::show() --}}
@extends('layouts.app')

@section('title', $plant->name)

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $plant->name }}</h1>
        <a href="{{ route('central.index') }}" class="text-sm text-blue-700 hover:underline">كل المحطات</a>
    </div>

    {{-- تحذير لو الأرقام قديمة: المالك لازم يعرف إن دي مش أرقام اللحظة --}}
    @if ($plant->isStale())
        <p class="mb-4 rounded bg-amber-50 p-3 text-amber-800">
            آخر مزامنة: {{ $plant->last_synced_at?->format('Y-m-d H:i') ?? 'لسه محصلتش' }}. الأرقام ممكن تكون قديمة (النت عند المحطة مقطوع، أو البرنامج مقفول).
        </p>
    @else
        <p class="mb-4 text-sm text-slate-500">آخر مزامنة: {{ $plant->last_synced_at->format('Y-m-d H:i') }} ({{ $plant->last_synced_at->diffForHumans() }})</p>
    @endif

    @if ($summary === [])
        <p class="rounded-lg bg-white p-6 text-center text-slate-500 shadow">المحطة دي لسه مبعتتش أرقام.</p>
    @else

        {{-- العناوين بتاريخ الملخص نفسه: لو آخر مزامنة كانت امبارح، "النهارده" بتاعتها = امبارح --}}
        @foreach ([
            ($plant->summaryIsToday() ? 'النهارده' : 'يوم '.$plant->summaryDate().' (آخر يوم وصلت أرقامه)') => $summary['today'],
            ($plant->summaryIsThisMonth() ? 'الشهر ده' : 'شهر '.substr((string) $summary['month']['from'], 0, 7)).' (من '.$summary['month']['from'].' لحد '.$plant->summaryDate().')' => $summary['month'],
        ] as $title => $period)
            <h2 class="mb-2 mt-6 text-lg font-bold">{{ $title }}</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-sm text-slate-500">النقلات</p>
                    <p class="mt-1 text-2xl font-bold">{{ $period['trips'] }} <span class="text-base font-normal">({{ number_format($period['quantity'], 2) }} م³)</span></p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-sm text-slate-500">المبيعات (خرسانة + مضخات)</p>
                    <p class="mt-1 text-2xl font-bold">{{ number_format($period['sales'], 2) }} ج</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-sm text-slate-500">التحصيل</p>
                    <p class="mt-1 text-2xl font-bold text-green-700">{{ number_format($period['payments'], 2) }} ج</p>
                </div>
                @isset($period['expenses'])
                    <div class="rounded-lg bg-white p-4 shadow">
                        <p class="text-sm text-slate-500">المصروفات</p>
                        <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($period['expenses'], 2) }} ج</p>
                    </div>
                @endisset
            </div>
        @endforeach

        <h2 class="mb-2 mt-6 text-lg font-bold">الأرصدة</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-white p-4 shadow">
                <p class="text-sm text-slate-500">مديونيات العملاء ({{ $summary['customers']['debtors'] }} عميل)</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($summary['customers']['debt'], 2) }} ج</p>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <p class="text-sm text-slate-500">علينا للموردين</p>
                <p class="mt-1 text-2xl font-bold">{{ number_format($summary['suppliers_debt'], 2) }} ج</p>
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <p class="text-sm text-slate-500">الفلوس في الخزن</p>
                <p @class(['mt-1 text-2xl font-bold', 'text-red-700' => str_starts_with($summary['cash']['total'], '-')])><span dir="ltr">{{ number_format($summary['cash']['total'], 2) }}</span> ج</p>
                @foreach ($summary['cash']['accounts'] as $account)
                    <div class="mt-1 flex justify-between text-sm">
                        <span>{{ $account['name'] }}</span>
                        <span dir="ltr">{{ number_format($account['balance'], 2) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded-lg bg-white p-4 shadow">
                <h2 class="mb-2 font-bold">أكبر المديونيات</h2>
                @forelse ($summary['customers']['top_debtors'] as $debtor)
                    <div class="flex justify-between border-t border-slate-100 py-1.5 first:border-t-0">
                        <span>{{ $debtor['name'] }}</span>
                        <span class="font-medium">{{ number_format($debtor['balance'], 2) }} ج</span>
                    </div>
                @empty
                    <p class="text-slate-500">مفيش مديونيات.</p>
                @endforelse
            </div>
            <div class="rounded-lg bg-white p-4 shadow">
                <h2 class="mb-2 font-bold">خامات وصلت لحد الطلب</h2>
                @forelse ($summary['low_stock'] as $material)
                    <div class="flex justify-between border-t border-slate-100 py-1.5 first:border-t-0">
                        <span>{{ $material['name'] }}</span>
                        <span @class(['font-medium', 'text-red-700' => str_starts_with($material['stock'], '-')])><span dir="ltr">{{ $material['stock'] }}</span> {{ $material['unit'] }}</span>
                    </div>
                @empty
                    <p class="text-slate-500">كل الخامات تمام.</p>
                @endforelse
            </div>
        </div>
    @endif

    <h2 class="mb-2 mt-6 text-lg font-bold">آخر النقلات</h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">رقم الأوردر</th>
                    <th class="p-3">العميل</th>
                    <th class="p-3">المشروع</th>
                    <th class="p-3">الخلطة</th>
                    <th class="p-3">م³</th>
                    <th class="p-3">الإجمالي</th>
                    <th class="p-3">المضخة</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trips as $trip)
                    <tr class="border-t border-slate-200">
                        <td class="p-3">{{ $trip['date'] }}</td>
                        <td class="p-3">{{ $trip['order_number'] }}</td>
                        <td class="p-3">{{ $trip['customer'] }}</td>
                        <td class="p-3">{{ $trip['project'] }}</td>
                        <td class="p-3">{{ $trip['mix'] }}</td>
                        <td class="p-3">{{ number_format($trip['quantity'], 2) }}</td>
                        <td class="p-3">{{ number_format($trip['total'], 2) }}</td>
                        <td class="p-3">{{ $trip['pump_price'] !== null ? number_format($trip['pump_price'], 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-slate-500">لسه مفيش نقلات وصلت.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
