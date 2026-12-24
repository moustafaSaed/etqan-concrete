{{-- قايمة المصروفات بفلتر وإجمالي --}}
{{-- جاية من: ExpenseController::index() --}}
@extends('layouts.app')

@section('title', 'المصروفات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">المصروفات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('expenses.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ مصروف جديد</a>
        @endcan
    </div>

    {{-- الفلتر: فورم GET عشان الاختيارات تتحط في الرابط --}}
    <form method="GET" action="{{ route('expenses.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="expense_category_id" class="mb-1 block text-sm font-medium">البند</label>
            <select id="expense_category_id" name="expense_category_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل البنود</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['expense_category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="cash_account_id" class="mb-1 block text-sm font-medium">الخزنة</label>
            <select id="cash_account_id" name="cash_account_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الخزن</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(($filters['cash_account_id'] ?? null) == $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'to'])
    </form>

    <p class="mb-2 text-lg font-bold">الإجمالي: {{ number_format($total, 2) }} ج</p>

    {{-- إجمالي كل بند في الفترة دي، عشان تعرف الفلوس بتروح فين أكتر --}}
    @if (count($byCategory) > 1)
        @php($categoryNames = $categories->pluck('name', 'id'))
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($byCategory as $categoryId => $amount)
                <span class="rounded bg-white px-3 py-1 text-sm shadow">{{ $categoryNames[$categoryId] }}: <strong>{{ number_format($amount, 2) }}</strong></span>
            @endforeach
        </div>
    @endif

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">البند</th>
                    <th class="p-3">البيان</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">من خزنة</th>
                    <th class="p-3">ملاحظات</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($expenses as $expense)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $expense->expense_date->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $expense->category->name }}</td>
                        <td class="p-3">
                            {{ $expense->description }}
                            @if ($expense->paid_to) <div class="text-slate-500">لـ {{ $expense->paid_to }}</div> @endif
                            @if ($expense->truck) <div class="text-slate-500">🚚 {{ $expense->truck->label() }}</div> @endif
                        </td>
                        <td class="p-3 font-medium">{{ number_format($expense->amount, 2) }}</td>
                        <td class="p-3">{{ $expense->cashAccount->name }}</td>
                        <td class="p-3 text-slate-600">{{ Str::limit($expense->notes, 60) }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('expenses.edit', $expense) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-500">مفيش مصروفات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection
