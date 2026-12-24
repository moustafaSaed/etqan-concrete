{{-- تقرير المديونيات: كل العملاء اللي رصيدهم مش صفر، الأكبر فوق --}}
{{-- جاية من: ReportController::debts() --}}
@extends('layouts.app')

@section('title', 'المديونيات')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">المديونيات</h1>
        <button type="button" onclick="window.print()" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 print:hidden">طباعة</button>
    </div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي اللي لينا عند العملاء</p>
            <p class="mt-1 text-2xl font-bold text-red-700">{{ number_format($totalOwed, 2) }} ج</p>
        </div>
        <div class="rounded-lg bg-white p-4 shadow">
            <p class="text-sm text-slate-500">إجمالي اللي علينا (عملاء دافعين زيادة)</p>
            <p class="mt-1 text-2xl font-bold text-green-700">{{ number_format($totalCredit, 2) }} ج</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">العميل</th>
                    <th class="p-3">التليفون</th>
                    <th class="p-3">الرصيد</th>
                    <th class="p-3 print:hidden"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($balances as $customerId => $balance)
                    @php($customer = $customers[$customerId])
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $customer->name }}</td>
                        <td class="p-3" dir="ltr">{{ $customer->phone ?: '—' }}</td>
                        {{-- موجب = عليه (أحمر)، سالب = ليه رصيد عندنا (أخضر) --}}
                        <td dir="ltr" @class(['p-3 text-right font-medium', 'text-red-700' => ! str_starts_with($balance, '-'), 'text-green-700' => str_starts_with($balance, '-')])>
                            {{ number_format($balance, 2) }}
                        </td>
                        <td class="p-3 print:hidden"><a href="{{ route('customers.statement', $customer) }}" class="text-blue-700 hover:underline">كشف الحساب</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">كل الحسابات متصفّية.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
