{{-- قايمة الخزن والحسابات --}}
{{-- جاية من: CashAccountController::index() --}}
@extends('layouts.app')

@section('title', 'الخزن')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الخزن والحسابات</h1>
        <div class="flex flex-wrap gap-2">
            {{-- روابط شاشات حركات الخزنة --}}
            <a href="{{ route('cash-transactions.index') }}" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">الوارد والمنصرف</a>
            <a href="{{ route('cash-transfers.index') }}" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">التحويلات</a>
            {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
            @can('edit-data')
                <a href="{{ route('cash-accounts.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ خزنة جديدة</a>
            @endcan
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الاسم</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3">الرصيد الافتتاحي</th>
                    <th class="p-3">الرصيد دلوقتي</th>
                    <th class="p-3">الحالة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                @foreach ($accounts as $account)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium"><a href="{{ route('cash-accounts.show', $account) }}" class="text-blue-700 hover:underline">{{ $account->name }}</a></td>
                        <td class="p-3">{{ $account->type->label() }}</td>
                        <td class="p-3">{{ number_format($account->opening_balance, 2) }}</td>
                        {{-- الرصيد السالب بالأحمر عشان تاخد بالك (غالبًا فيه حركة وارد متسجّلتش) --}}
                        @php($balance = $balances[$account->id])
                        <td @class(['p-3 font-bold', 'text-red-700' => \Brick\Math\BigDecimal::of($balance)->isNegative()]) dir="ltr">{{ number_format($balance, 2) }}</td>
                        <td class="p-3">
                            @if ($account->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغالة</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوفة</span>
                            @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('cash-accounts.edit', $account) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
