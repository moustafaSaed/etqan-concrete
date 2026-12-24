{{-- قايمة الوارد والمنصرف اليدوي، الأحدث فوق --}}
{{-- جاية من: CashTransactionController::index() --}}
@extends('layouts.app')

@section('title', 'الوارد والمنصرف')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الوارد والمنصرف اليدوي</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <div class="flex gap-2">
                <a href="{{ route('cash-transactions.create', ['direction' => 'in']) }}" class="rounded bg-green-700 px-4 py-2 text-white hover:bg-green-600">+ وارد</a>
                <a href="{{ route('cash-transactions.create', ['direction' => 'out']) }}" class="rounded bg-red-700 px-4 py-2 text-white hover:bg-red-600">+ منصرف</a>
            </div>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3">الخزنة</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">البيان</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($transactions as $transaction)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $transaction->transaction_date->format('Y-m-d') }}</td>
                        <td class="p-3">
                            {{-- لون أخضر للوارد وأحمر للمنصرف --}}
                            <span @class([
                                'rounded px-2 py-0.5 text-xs',
                                'bg-green-100 text-green-800' => $transaction->direction === \App\Enums\CashDirection::In,
                                'bg-red-100 text-red-800' => $transaction->direction === \App\Enums\CashDirection::Out,
                            ])>{{ $transaction->direction->label() }}</span>
                        </td>
                        <td class="p-3"><a href="{{ route('cash-accounts.show', $transaction->cashAccount) }}" class="text-blue-700 hover:underline">{{ $transaction->cashAccount->name }}</a></td>
                        <td class="p-3 font-medium">{{ number_format($transaction->amount, 2) }}</td>
                        <td class="p-3">
                            {{ $transaction->description }}
                            @if ($transaction->notes) <div class="text-slate-500">{{ Str::limit($transaction->notes, 60) }}</div> @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('cash-transactions.edit', $transaction) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش حركات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection
