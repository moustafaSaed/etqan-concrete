{{-- قايمة مسيرات المرتبات --}}
{{-- جاية من: PayrollRunController::index() --}}
@extends('layouts.app')

@section('title', 'مسيرات المرتبات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">مسيرات المرتبات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('payroll-runs.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ مسير شهر</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الشهر</th>
                    <th class="p-3">يوم الصرف</th>
                    <th class="p-3">عدد الموظفين</th>
                    <th class="p-3">إجمالي الصافي</th>
                    <th class="p-3">من خزنة</th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($runs as $run)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium"><a href="{{ route('payroll-runs.show', $run) }}" class="text-blue-700 hover:underline">{{ $run->month }}</a></td>
                        <td class="p-3">{{ $run->pay_date->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $run->lines_count }}</td>
                        <td class="p-3 font-medium">{{ number_format($run->total_net, 2) }}</td>
                        <td class="p-3">{{ $run->cashAccount->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">لسه مفيش مسيرات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
