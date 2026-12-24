{{-- قايمة التعديلات على حسابات العملاء --}}
{{-- جاية من: AccountAdjustmentController::index() --}}
@extends('layouts.app')

@section('title', 'التعديلات على الحساب')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">التعديلات على الحساب</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('adjustments.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ تعديل جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">العميل / المشروع</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3">أثره على المديونية</th>
                    <th class="p-3">السبب</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($adjustments as $adjustment)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $adjustment->adjustment_date->format('Y-m-d') }}</td>
                        <td class="p-3">
                            <a href="{{ route('customers.show', $adjustment->customer) }}" class="text-blue-700 hover:underline">{{ $adjustment->customer->name }}</a>
                            <div class="text-slate-500">{{ $adjustment->project?->name ?? 'حساب العميل كله' }}</div>
                        </td>
                        <td class="p-3">{{ $adjustment->type->label() }}</td>
                        {{-- + بالأحمر = زوّد المديونية، − بالأخضر = قلّلها --}}
                        <td dir="ltr" @class(['p-3 text-right font-medium', 'text-red-700' => $adjustment->increasesDebt(), 'text-green-700' => ! $adjustment->increasesDebt()])>
                            {{ $adjustment->increasesDebt() ? '+' : '−' }}{{ number_format(ltrim($adjustment->amount, '-'), 2) }}
                        </td>
                        <td class="p-3">{{ $adjustment->reason }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('adjustments.edit', $adjustment) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">مفيش تعديلات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $adjustments->links() }}</div>
@endsection
