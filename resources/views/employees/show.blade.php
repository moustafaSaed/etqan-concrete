{{-- صفحة الموظف: بياناته، وحركاته اللي لسه متصرفتش، وقسايم مرتباته اللي فاتت --}}
{{-- جاية من: EmployeeController::show() --}}
@extends('layouts.app')

@section('title', $employee->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold">{{ $employee->name }}</h1>
            <p class="text-slate-500">
                {{ $employee->job_title ?: 'من غير وظيفة متسجّلة' }}
                — المرتب {{ number_format($employee->monthly_salary, 2) }} ج
                — ساعة الإضافي {{ number_format($employee->overtime_hour_rate, 2) }} ج
                @unless ($employee->is_active) — <span class="text-red-700">موقوف</span> @endunless
            </p>
            @if ($employee->phone) <p class="text-slate-500" dir="ltr">{{ $employee->phone }}</p> @endif
        </div>
        @can('edit-data')
            <div class="flex flex-wrap gap-2">
                {{-- زرار لكل نوع حركة، بيفتح الفورم والنوع والموظف متختارين --}}
                @foreach (\App\Enums\PayrollEntryType::cases() as $type)
                    <a href="{{ route('payroll-entries.create', ['employee_id' => $employee->id, 'type' => $type->value]) }}"
                       class="rounded bg-slate-800 px-3 py-2 text-sm text-white hover:bg-slate-700">+ {{ $type->label() }}</a>
                @endforeach
                <a href="{{ route('employees.edit', $employee) }}" class="rounded px-3 py-2 text-sm text-blue-700 hover:bg-slate-100">تعديل البيانات</a>
            </div>
        @endcan
    </div>

    <h2 class="mb-2 text-lg font-bold">حركات لسه متصرفتش</h2>
    <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th class="p-2">التاريخ</th><th class="p-2">النوع</th><th class="p-2">العدد</th><th class="p-2">المبلغ</th><th class="p-2">البيان</th>@can('edit-data')<th class="p-2"></th>@endcan</tr>
            </thead>
            <tbody>
                @forelse ($openEntries as $entry)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-2">{{ $entry->entry_date->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $entry->type->label() }}</td>
                        <td class="p-2">{{ $entry->quantity !== null ? ($entry->quantity + 0).' '.$entry->type->quantityUnit() : '—' }}</td>
                        {{-- اللي بيزوّد الصافي أخضر، واللي بيقلّله أحمر --}}
                        <td @class(['p-2 font-medium', 'text-green-700' => $entry->type->addsToNet(), 'text-red-700' => ! $entry->type->addsToNet()])>
                            {{ $entry->type->addsToNet() ? '+' : '−' }} {{ number_format($entry->amount, 2) }}
                        </td>
                        <td class="p-2">{{ $entry->description }}</td>
                        @can('edit-data')
                            <td class="p-2"><a href="{{ route('payroll-entries.edit', $entry) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-4 text-center text-slate-500">مفيش حركات مفتوحة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mb-2 text-lg font-bold">المرتبات اللي اتصرفت</h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr><th class="p-2">الشهر</th><th class="p-2">الأساسي</th><th class="p-2">إضافي</th><th class="p-2">حوافز</th><th class="p-2">غياب</th><th class="p-2">خصومات</th><th class="p-2">سلف</th><th class="p-2">الصافي</th></tr>
            </thead>
            <tbody>
                @forelse ($lines as $line)
                    <tr class="border-t border-slate-200">
                        <td class="p-2">
                            <a href="{{ route('payroll-runs.show', $line->payrollRun) }}" class="text-blue-700 hover:underline">{{ $line->payrollRun->month }}</a>
                        </td>
                        <td class="p-2">{{ number_format($line->base_salary, 2) }}</td>
                        <td class="p-2">{{ number_format($line->overtime, 2) }}</td>
                        <td class="p-2">{{ number_format($line->bonuses, 2) }}</td>
                        <td class="p-2">{{ number_format($line->absence, 2) }}</td>
                        <td class="p-2">{{ number_format($line->deductions, 2) }}</td>
                        <td class="p-2">{{ number_format($line->advances, 2) }}</td>
                        <td class="p-2 font-bold">{{ number_format($line->net, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-4 text-center text-slate-500">لسه مفيش مرتبات اتصرفت.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
