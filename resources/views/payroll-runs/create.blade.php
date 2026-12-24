{{-- معاينة مسير شهر: البرنامج بيحسب صافي كل موظف، وإنت بتراجع وتصرف --}}
{{-- جاية من: PayrollRunController::create() ← الفورم بيتبعت لـ: PayrollRunController::store() --}}
@extends('layouts.app')

@section('title', 'مسير شهر '.$month)

@section('content')
    <h1 class="mb-4 text-2xl font-bold">مسير شهر {{ $month }}</h1>

    {{-- اختيار الشهر: فورم GET بيعيد تحميل المعاينة --}}
    <form method="GET" action="{{ route('payroll-runs.create') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="month-picker" class="mb-1 block text-sm font-medium">الشهر</label>
            <input id="month-picker" name="month" type="month" value="{{ $month }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
    </form>

    @if ($existingRun)
        <p class="rounded bg-blue-50 p-4 text-blue-800">
            الشهر ده اتعمله مسير خلاص. <a href="{{ route('payroll-runs.show', $existingRun) }}" class="font-medium underline">افتح القسايم</a>
        </p>
    @else
        {{-- شهر قديم: المرتب الأساسي محسوب على المرتب الحالي، فلازم يتراجع --}}
        @if ($month < today()->format('Y-m'))
            <p class="mb-4 rounded bg-amber-50 p-3 text-amber-800">⚠️ ده شهر فات: المرتب الأساسي محسوب على مرتب كل موظف دلوقتي. لو حد مرتبه اتغيّر من ساعتها، راجع الأرقام قبل الصرف.</p>
        @endif

        <div class="mb-4 overflow-x-auto rounded-lg bg-white shadow">
            <table class="w-full text-right text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr><th class="p-2">الموظف</th><th class="p-2">الأساسي</th><th class="p-2">إضافي</th><th class="p-2">حوافز</th><th class="p-2">غياب</th><th class="p-2">خصومات</th><th class="p-2">سلف</th><th class="p-2">الصافي</th></tr>
                </thead>
                <tbody>
                    @forelse ($preview['lines'] as $line)
                        <tr class="border-t border-slate-200">
                            <td class="p-2 font-medium"><a href="{{ route('employees.show', $line['employee']) }}" class="text-blue-700 hover:underline">{{ $line['employee']->name }}</a></td>
                            <td class="p-2">{{ number_format($line['base_salary'], 2) }}</td>
                            <td class="p-2 text-green-700">{{ number_format($line['overtime'], 2) }}</td>
                            <td class="p-2 text-green-700">{{ number_format($line['bonuses'], 2) }}</td>
                            <td class="p-2 text-red-700">{{ number_format($line['absence'], 2) }}</td>
                            <td class="p-2 text-red-700">{{ number_format($line['deductions'], 2) }}</td>
                            <td class="p-2 text-red-700">{{ number_format($line['advances'], 2) }}</td>
                            {{-- الصافي السالب بالأحمر: لازم يتظبط قبل الصرف --}}
                            <td dir="ltr" @class(['p-2 text-right font-bold', 'text-red-700' => str_starts_with($line['net'], '-')])>{{ number_format($line['net'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-6 text-center text-slate-500">مفيش موظفين.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-400 font-bold">
                        <td class="p-2" colspan="7">إجمالي الصافي (هيخرج من الخزنة)</td>
                        <td class="p-2">{{ number_format($preview['total_net'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @can('edit-data')
            <form method="POST" action="{{ route('payroll-runs.store') }}" class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                @include('partials.field-error', ['field' => 'month'])

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pay_date" class="mb-1 block text-sm font-medium">يوم الصرف</label>
                        <input id="pay_date" name="pay_date" type="date" required value="{{ old('pay_date', today()->format('Y-m-d')) }}"
                               class="w-full rounded border border-slate-300 px-3 py-2">
                        @include('partials.field-error', ['field' => 'pay_date'])
                    </div>
                    <div>
                        <label for="cash_account_id" class="mb-1 block text-sm font-medium">يتصرف من</label>
                        <select id="cash_account_id" name="cash_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_account_id', $defaultAccountId) == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @include('partials.field-error', ['field' => 'cash_account_id'])
                    </div>
                </div>

                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                    <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes') }}</textarea>
                </div>

                <p class="text-sm text-slate-500">بعد الصرف: إجمالي الصافي بيخرج من الخزنة، وحركات الشهر بتتقفل (متتعدّلش). لو غلطت تقدر تلغي المسير.</p>
                <button type="submit" class="rounded bg-green-700 px-4 py-2 text-white hover:bg-green-600">صرف المسير</button>
            </form>
        @endcan
    @endif
@endsection
