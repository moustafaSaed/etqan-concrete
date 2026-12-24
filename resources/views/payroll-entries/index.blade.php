{{-- قايمة حركات المرتب في شهر --}}
{{-- جاية من: PayrollEntryController::index() --}}
@extends('layouts.app')

@section('title', 'حركات المرتبات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">حركات المرتبات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('payroll-entries.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ حركة جديدة</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('payroll-entries.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="month" class="mb-1 block text-sm font-medium">الشهر</label>
            <input id="month" name="month" type="month" value="{{ $filters['month'] }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="employee_id" class="mb-1 block text-sm font-medium">الموظف</label>
            <select id="employee_id" name="employee_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الموظفين</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected(($filters['employee_id'] ?? null) == $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="type" class="mb-1 block text-sm font-medium">النوع</label>
            <select id="type" name="type" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الأنواع</option>
                @foreach (\App\Enums\PayrollEntryType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'month'])
    </form>

    @if ($monthClosed)
        <p class="mb-4 rounded bg-blue-50 p-3 text-blue-800">شهر {{ $filters['month'] }} اتعمله مسير واتقفل: حركاته متتعدّلش.</p>
    @endif

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">الموظف</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3">العدد</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">البيان</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($entries as $entry)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $entry->entry_date->format('Y-m-d') }}</td>
                        <td class="p-3"><a href="{{ route('employees.show', $entry->employee) }}" class="text-blue-700 hover:underline">{{ $entry->employee->name }}</a></td>
                        <td class="p-3">{{ $entry->type->label() }}{{ $entry->cashAccount ? " (من {$entry->cashAccount->name})" : '' }}</td>
                        <td class="p-3">{{ $entry->quantity !== null ? ($entry->quantity + 0).' '.$entry->type->quantityUnit() : '—' }}</td>
                        <td @class(['p-3 font-medium', 'text-green-700' => $entry->type->addsToNet(), 'text-red-700' => ! $entry->type->addsToNet()])>
                            {{ $entry->type->addsToNet() ? '+' : '−' }} {{ number_format($entry->amount, 2) }}
                        </td>
                        <td class="p-3">{{ $entry->description }}</td>
                        @can('edit-data')
                            <td class="p-3">
                                @unless ($entry->isLocked())
                                    <a href="{{ route('payroll-entries.edit', $entry) }}" class="text-blue-700 hover:underline">تعديل</a>
                                @endunless
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">مفيش حركات في الشهر ده.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
