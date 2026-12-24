{{-- قايمة التحويلات بين الخزن، الأحدث فوق --}}
{{-- جاية من: CashTransferController::index() --}}
@extends('layouts.app')

@section('title', 'التحويلات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">التحويلات بين الخزن</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('cash-transfers.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ تحويل جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">من</th>
                    <th class="p-3">إلى</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">ملاحظات</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($transfers as $transfer)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $transfer->transfer_date->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $transfer->fromAccount->name }}</td>
                        <td class="p-3">{{ $transfer->toAccount->name }}</td>
                        <td class="p-3 font-medium">{{ number_format($transfer->amount, 2) }}</td>
                        <td class="p-3 text-slate-600">{{ Str::limit($transfer->notes, 60) }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('cash-transfers.edit', $transfer) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش تحويلات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transfers->links() }}</div>
@endsection
