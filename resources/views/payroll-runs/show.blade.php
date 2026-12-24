{{-- مسير شهر = قسايم المرتبات. كل قسيمة في كارت لوحدها، والطباعة بتحط كل قسيمة في صفحة --}}
{{-- جاية من: PayrollRunController::show() ← الفورم بيتبعت لـ: PayrollRunController::destroy() --}}
@extends('layouts.app')

@section('title', 'مسير شهر '.$run->month)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
        <div>
            <h1 class="text-2xl font-bold">مسير شهر {{ $run->month }}</h1>
            <p class="text-slate-500">
                اتصرف يوم {{ $run->pay_date->format('Y-m-d') }} من {{ $run->cashAccount->name }}
                — الإجمالي {{ number_format($run->total_net, 2) }} ج
            </p>
            @if ($run->notes) <p class="text-sm text-slate-500">{{ $run->notes }}</p> @endif
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">طباعة القسايم</button>
            @can('edit-data')
                {{-- confirm = رسالة تأكيد قبل الإلغاء، عشان محدش يدوس بالغلط --}}
                <form method="POST" action="{{ route('payroll-runs.destroy', $run) }}" onsubmit="return confirm('متأكد إنك عايز تلغي مسير شهر {{ $run->month }}؟ الحركات هترجع مفتوحة والفلوس هترجع للخزنة.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded px-4 py-2 text-red-700 hover:bg-red-50">إلغاء المسير</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 print:block">
        @foreach ($run->lines->sortBy('employee.name') as $line)
            {{-- break-inside-avoid + print:break-after-page = كل قسيمة في صفحة لوحدها في الطباعة --}}
            <div class="break-inside-avoid rounded-lg bg-white p-4 shadow print:mb-0 print:break-after-page print:shadow-none">
                <div class="mb-2 flex justify-between border-b border-slate-200 pb-2">
                    <div>
                        <p class="font-bold">{{ $line->employee->name }}</p>
                        <p class="text-sm text-slate-500">{{ $line->employee->job_title }}</p>
                    </div>
                    <div class="text-left text-sm text-slate-500">
                        <p>{{ config('app.name') }}</p>
                        <p>قسيمة مرتب شهر {{ $run->month }}</p>
                    </div>
                </div>
                <table class="w-full text-sm">
                    <tr><td class="py-1">المرتب الأساسي</td><td class="py-1 text-left">{{ number_format($line->base_salary, 2) }}</td></tr>
                    <tr class="text-green-700"><td class="py-1">+ إضافي</td><td class="py-1 text-left">{{ number_format($line->overtime, 2) }}</td></tr>
                    <tr class="text-green-700"><td class="py-1">+ حوافز</td><td class="py-1 text-left">{{ number_format($line->bonuses, 2) }}</td></tr>
                    <tr class="text-red-700"><td class="py-1">− غياب</td><td class="py-1 text-left">{{ number_format($line->absence, 2) }}</td></tr>
                    <tr class="text-red-700"><td class="py-1">− خصومات</td><td class="py-1 text-left">{{ number_format($line->deductions, 2) }}</td></tr>
                    <tr class="text-red-700"><td class="py-1">− سلف</td><td class="py-1 text-left">{{ number_format($line->advances, 2) }}</td></tr>
                    <tr class="border-t-2 border-slate-400 text-base font-bold"><td class="py-2">الصافي</td><td class="py-2 text-left">{{ number_format($line->net, 2) }} ج</td></tr>
                </table>
                <p class="mt-6 text-sm text-slate-500">توقيع المستلم: ..............................</p>
            </div>
        @endforeach
    </div>
@endsection
