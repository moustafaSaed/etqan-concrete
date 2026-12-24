{{-- قايمة دفعات الموردين بفلتر وإجمالي --}}
{{-- جاية من: SupplierPaymentController::index() --}}
@extends('layouts.app')

@section('title', 'دفعات الموردين')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">دفعات الموردين</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('supplier-payments.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ دفعة جديدة</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('supplier-payments.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="supplier_id" class="mb-1 block text-sm font-medium">المورد</label>
            <select id="supplier_id" name="supplier_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الموردين</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(($filters['supplier_id'] ?? null) == $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'to'])
    </form>

    <p class="mb-4 text-lg font-bold">الإجمالي: {{ number_format($total, 2) }} ج</p>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">المورد</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">الطريقة</th>
                    <th class="p-3">من خزنة</th>
                    <th class="p-3">ملاحظات</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($payments as $payment)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $payment->payment_date->format('Y-m-d') }}</td>
                        <td class="p-3"><a href="{{ route('suppliers.show', $payment->supplier) }}" class="text-blue-700 hover:underline">{{ $payment->supplier->name }}</a></td>
                        <td class="p-3 font-medium">{{ number_format($payment->amount, 2) }}</td>
                        <td class="p-3">{{ $payment->method->label() }}{{ $payment->reference ? " ({$payment->reference})" : '' }}</td>
                        <td class="p-3">{{ $payment->cashAccount->name }}</td>
                        <td class="p-3 text-slate-600">{{ Str::limit($payment->notes, 60) }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('supplier-payments.edit', $payment) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">مفيش دفعات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
