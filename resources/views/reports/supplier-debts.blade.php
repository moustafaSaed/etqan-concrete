{{-- تقرير مديونيات الموردين: اللي علينا لكل مورد، الأكبر فوق --}}
{{-- جاية من: MaterialReportController::supplierDebts() --}}
@extends('layouts.app')

@section('title', 'مديونيات الموردين')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">مديونيات الموردين</h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي اللي علينا للموردين</p>
            <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($totalOwed, 2) }} ج</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي اللي لينا (دفعنا زيادة)</p>
            <p class="mt-1 text-2xl font-bold text-green-700">{{ number_format($totalAdvance, 2) }} ج</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المورد</th>
                    <th class="p-3">التليفون</th>
                    <th class="p-3">الرصيد</th>
                    <th class="p-3 print:hidden"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($balances as $supplierId => $balance)
                    @php($supplier = $suppliers[$supplierId])
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $supplier->name }}</td>
                        <td class="p-3" dir="ltr">{{ $supplier->phone ?: '—' }}</td>
                        <td dir="ltr" @class(['p-3 text-right font-medium', 'text-red-700' => ! str_starts_with($balance, '-'), 'text-green-700' => str_starts_with($balance, '-')])>
                            {{ number_format($balance, 2) }}
                        </td>
                        <td class="p-3 print:hidden"><a href="{{ route('suppliers.show', $supplier) }}" class="text-blue-700 hover:underline">كشف الحساب</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">كل حسابات الموردين متصفّية.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
