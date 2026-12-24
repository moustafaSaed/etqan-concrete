{{-- قايمة الموظفين مع بحث --}}
{{-- جاية من: EmployeeController::index() --}}
@extends('layouts.app')

@section('title', 'الموظفين')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الموظفين</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('employees.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ موظف جديد</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('employees.index') }}" class="mb-4 flex gap-2">
        <input name="q" type="search" value="{{ $search }}" placeholder="دوّر بالاسم أو الوظيفة"
               class="w-full max-w-sm rounded border border-slate-300 px-3 py-2">
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">بحث</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الاسم</th>
                    <th class="p-3">الوظيفة</th>
                    <th class="p-3">المرتب</th>
                    <th class="p-3">ساعة الإضافي</th>
                    <th class="p-3">الحالة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($employees as $employee)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium"><a href="{{ route('employees.show', $employee) }}" class="text-blue-700 hover:underline">{{ $employee->name }}</a></td>
                        <td class="p-3">{{ $employee->job_title ?: '—' }}</td>
                        <td class="p-3">{{ number_format($employee->monthly_salary, 2) }}</td>
                        <td class="p-3">{{ number_format($employee->overtime_hour_rate, 2) }}</td>
                        <td class="p-3">
                            @if ($employee->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغال</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوف</span>
                            @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('employees.edit', $employee) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش موظفين.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $employees->links() }}</div>
@endsection
