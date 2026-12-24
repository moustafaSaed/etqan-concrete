{{-- فورم تسجيل أو تعديل مصروف --}}
{{-- جاية من: ExpenseController::create()، ExpenseController::edit() ← الفورم بيتبعت لـ: ExpenseController::store()، ExpenseController::update() --}}
@extends('layouts.app')

@section('title', $expense->exists ? 'تعديل مصروف' : 'مصروف جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $expense->exists ? 'تعديل مصروف' : 'مصروف جديد' }}</h1>

    {{-- من غير بنود مينفعش نسجّل مصروف --}}
    @if ($categories->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم تضيف بند مصروفات الأول. <a href="{{ route('expense-categories.create') }}" class="font-medium underline">إضافة بند</a></p>
    @else
        <form method="POST"
              action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($expense->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="expense_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="expense_date" name="expense_date" type="date" required
                           value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'expense_date'])
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" required
                           value="{{ old('amount', $expense->amount) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'amount'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="expense_category_id" class="mb-1 block text-sm font-medium">البند</label>
                    <select id="expense_category_id" name="expense_category_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار البند</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'expense_category_id'])
                </div>
                <div>
                    <label for="cash_account_id" class="mb-1 block text-sm font-medium">اتدفع من</label>
                    <select id="cash_account_id" name="cash_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('cash_account_id', $expense->cash_account_id) == $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'cash_account_id'])
                </div>
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium">البيان</label>
                <input id="description" name="description" type="text" required value="{{ old('description', $expense->description) }}"
                       placeholder="مثلًا فاتورة كهربا شهر 12"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'description'])
            </div>

            <div>
                <label for="truck_id" class="mb-1 block text-sm font-medium">على عربية <span class="text-slate-400">(اختياري: للصيانة وقطع الغيار)</span></label>
                <select id="truck_id" name="truck_id" class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">— مش على عربية —</option>
                    @foreach ($trucks as $truck)
                        <option value="{{ $truck->id }}" @selected(old('truck_id', $expense->truck_id) == $truck->id)>{{ $truck->label() }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'truck_id'])
            </div>

            <div>
                <label for="paid_to" class="mb-1 block text-sm font-medium">اتدفع لمين <span class="text-slate-400">(اختياري)</span></label>
                <input id="paid_to" name="paid_to" type="text" value="{{ old('paid_to', $expense->paid_to) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'paid_to'])
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $expense->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('expenses.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
