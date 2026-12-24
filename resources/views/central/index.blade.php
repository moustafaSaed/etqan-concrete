{{-- (السيرفر المركزي) لوحة المالك: المحطات بتاعتك --}}
{{-- جاية من: CentralController::index() --}}
@extends('layouts.app')

@section('title', 'المحطات')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">المحطات</h1>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المحطة</th>
                    <th class="p-3">آخر مزامنة</th>
                    <th class="p-3">مبيعات النهارده</th>
                    <th class="p-3">مبيعات الشهر</th>
                    <th class="p-3">مديونيات العملاء</th>
                    <th class="p-3">الخزنة</th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($plants as $plant)
                    {{-- ?? 0 = لو المحطة لسه مبعتتش ملخص --}}
                    @php($s = $plant->summaryData())
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">
                            <a href="{{ route('central.plants.show', $plant) }}" class="text-blue-700 hover:underline">{{ $plant->name }}</a>
                            @unless ($plant->is_active)
                                <span class="text-xs text-slate-500">(موقوفة)</span>
                            @endunless
                        </td>
                        <td @class(['p-3 text-sm', 'text-red-700' => $plant->isStale()])>
                            {{ $plant->last_synced_at?->diffForHumans() ?? 'لسه محصلتش' }}
                        </td>
                        {{-- لو آخر ملخص مش من النهارده (أو الشهر ده) بنعرض — بدل ما نعرض أرقام يوم قديم على إنها النهارده --}}
                        <td class="p-3">{{ $plant->summaryIsToday() ? number_format($s['today']['sales'], 2) : '—' }}</td>
                        <td class="p-3">{{ $plant->summaryIsThisMonth() ? number_format($s['month']['sales'], 2) : '—' }}</td>
                        <td class="p-3">{{ number_format($s['customers']['debt'] ?? 0, 2) }}</td>
                        <td @class(['p-3', 'text-red-700' => str_starts_with($s['cash']['total'] ?? '', '-')])><span dir="ltr">{{ number_format($s['cash']['total'] ?? 0, 2) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش محطات متربوطة بحسابك لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-sm text-slate-500">الأرقام دي محسوبة على جهاز كل محطة وقت آخر مزامنة. المزامنة الأحمر = عدّى عليها أكتر من يوم. — = المحطة مبعتتش أرقام النهارده (أو الشهر ده) لسه.</p>
@endsection
