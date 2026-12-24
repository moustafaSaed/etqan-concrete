{{-- قايمة المدفوعات، الأحدث فوق --}}
{{-- جاية من: PaymentController::index() --}}
@extends('layouts.app')

@section('title', 'المدفوعات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">المدفوعات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('payments.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ دفعة جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">العميل / المشروع</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">الطريقة</th>
                    <th class="p-3">ملاحظات</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($payments as $payment)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $payment->payment_date->format('Y-m-d') }}</td>
                        <td class="p-3">
                            <a href="{{ route('customers.show', $payment->customer) }}" class="text-blue-700 hover:underline">{{ $payment->customer->name }}</a>
                            <div class="text-slate-500">{{ $payment->project?->name ?? 'حساب العميل كله' }}</div>
                        </td>
                        <td class="p-3 font-medium">{{ number_format($payment->amount, 2) }}</td>
                        <td class="p-3">
                            {{ $payment->method->label() }}
                            @if ($payment->reference) <div class="text-slate-500">{{ $payment->reference }}</div> @endif
                            {{-- الخزنة اللي الدفعة دخلتها، أو تنبيه لو لسه مدخلتش --}}
                            <div class="text-xs {{ $payment->cashAccount ? 'text-slate-500' : 'text-amber-700' }}">{{ $payment->cashAccount?->name ?? 'مدخلتش خزنة' }}</div>
                        </td>
                        <td class="p-3 text-slate-600">{{ Str::limit($payment->notes, 60) }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('payments.edit', $payment) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش مدفوعات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
