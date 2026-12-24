{{-- فورم تسجيل أو تعديل وارد/منصرف يدوي --}}
{{-- جاية من: CashTransactionController::create()، CashTransactionController::edit() ← الفورم بيتبعت لـ: CashTransactionController::store()، CashTransactionController::update() --}}
@extends('layouts.app')

@section('title', $transaction->exists ? 'تعديل حركة خزنة' : 'وارد أو منصرف جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $transaction->exists ? 'تعديل حركة خزنة' : 'وارد أو منصرف جديد' }}</h1>

    <p class="mb-4 max-w-lg rounded bg-blue-50 p-3 text-sm text-blue-900">
        الشاشة دي للفلوس اللي مش دفعة عميل ومش مصروف: صاحب المحطة حط فلوس في الخزنة أو سحب منها، أو تصحيح بعد الجرد.
        دفعات العملاء بتتسجّل من شاشة المدفوعات، والمصروفات من شاشة المصروفات.
    </p>

    <form method="POST"
          action="{{ $transaction->exists ? route('cash-transactions.update', $transaction) : route('cash-transactions.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($transaction->exists) @method('PUT') @endif

        {{-- وارد ولا منصرف: زرارين اختيار كبار عشان محدش يغلط --}}
        <fieldset>
            <legend class="mb-1 text-sm font-medium">نوع الحركة</legend>
            <div class="flex gap-4">
                @foreach (\App\Enums\CashDirection::cases() as $direction)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="direction" value="{{ $direction->value }}" required
                               @checked(old('direction', $transaction->direction?->value) === $direction->value)>
                        {{ $direction->label() }}
                    </label>
                @endforeach
            </div>
            @include('partials.field-error', ['field' => 'direction'])
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="transaction_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                <input id="transaction_date" name="transaction_date" type="date" required
                       value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d')) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'transaction_date'])
            </div>
            <div>
                <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01" required
                       value="{{ old('amount', $transaction->amount) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'amount'])
            </div>
        </div>

        <div>
            <label for="cash_account_id" class="mb-1 block text-sm font-medium">الخزنة</label>
            <select id="cash_account_id" name="cash_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected(old('cash_account_id', $transaction->cash_account_id) == $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
            @include('partials.field-error', ['field' => 'cash_account_id'])
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium">البيان</label>
            <input id="description" name="description" type="text" required value="{{ old('description', $transaction->description) }}"
                   placeholder="مثلًا إيداع من صاحب المحطة"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'description'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $transaction->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('cash-transactions.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
