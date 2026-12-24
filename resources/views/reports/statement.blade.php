{{-- كشف حساب عميل أو مشروع: كل الحركات بالترتيب ومعاها الرصيد بعد كل حركة --}}
{{-- جاية من: ReportController::statement() --}}
@extends('layouts.app')

@section('title', 'كشف حساب '.$customer->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">
            كشف حساب {{ $customer->name }}
            @if ($project) <span class="text-slate-500">— مشروع {{ $project->name }}</span> @endif
        </h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    {{-- الفلتر: المشروع والفترة. فورم GET عشان الاختيارات تتحط في الرابط --}}
    <form method="GET" action="{{ route('customers.statement', $customer) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
        <div>
            <label for="project_id" class="mb-1 block text-sm font-medium">المشروع</label>
            <select id="project_id" name="project_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل المشاريع (حساب العميل كله)</option>
                @foreach ($projects as $option)
                    <option value="{{ $option->id }}" @selected(($filters['project_id'] ?? null) == $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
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

    @if ($project)
        <p class="mb-4 rounded bg-blue-50 p-3 text-sm text-blue-900 print:hidden">
            كشف المشروع فيه الحركات المتسجّلة على المشروع ده بس. الدفعات والتعديلات اللي على حساب العميل كله بتظهر في كشف العميل.
        </p>
    @endif

    <div class="overflow-x-auto rounded-lg bg-white shadow print:shadow-none">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-2">التاريخ</th>
                    <th class="p-2">الحركة</th>
                    <th class="p-2">البيان</th>
                    <th class="p-2">عليه (مدين)</th>
                    <th class="p-2">له (دائن)</th>
                    <th class="p-2">الرصيد</th>
                </tr>
            </thead>
            <tbody>
                {{-- الرصيد اللي فات: بيظهر بس لو اخترت "من تاريخ" --}}
                @if (! empty($filters['from']))
                    <tr class="border-t border-slate-200 bg-slate-50">
                        <td class="p-2" colspan="5">رصيد قبل {{ $filters['from'] }}</td>
                        <td class="p-2 font-medium" dir="ltr">{{ number_format($statement['opening'], 2) }}</td>
                    </tr>
                @endif

                @forelse ($statement['entries'] as $entry)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $entry['date']->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $entry['kind']->label() }}</td>
                        <td class="p-2">
                            {{ $entry['description'] }}
                            {{-- علامة السعر اليدوي في النقلة --}}
                            @if ($entry['kind'] === \App\Enums\MovementKind::Trip && $entry['model']->price_is_manual)
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">سعر يدوي</span>
                            @endif
                        </td>
                        <td class="p-2">{{ $entry['debit'] ? number_format($entry['debit'], 2) : '' }}</td>
                        <td class="p-2 text-green-700">{{ $entry['credit'] ? number_format($entry['credit'], 2) : '' }}</td>
                        {{-- dir="ltr" عشان علامة السالب تبان في مكانها الصح --}}
                        <td class="p-2 font-medium" dir="ltr">{{ number_format($entry['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش حركات في الفترة دي.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-400 font-bold">
                    <td class="p-2" colspan="3">الإجمالي</td>
                    <td class="p-2">{{ number_format($statement['total_debit'], 2) }}</td>
                    <td class="p-2 text-green-700">{{ number_format($statement['total_credit'], 2) }}</td>
                    <td class="p-2" dir="ltr">{{ number_format($statement['closing'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- الخلاصة بالكلام عشان تبقى واضحة: موجب = عليه، سالب = له --}}
    <p class="mt-4 text-lg font-bold">
        @if (\Brick\Math\BigDecimal::of($statement['closing'])->isPositive())
            الرصيد: على العميل {{ number_format($statement['closing'], 2) }} ج
        @elseif (\Brick\Math\BigDecimal::of($statement['closing'])->isNegative())
            الرصيد: للعميل عندنا {{ number_format(ltrim($statement['closing'], '-'), 2) }} ج
        @else
            الحساب متصفّي (الرصيد صفر)
        @endif
    </p>
@endsection
