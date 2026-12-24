{{-- فورم تحويل فلوس من خزنة لخزنة --}}
{{-- جاية من: CashTransferController::create()، CashTransferController::edit() ← الفورم بيتبعت لـ: CashTransferController::store()، CashTransferController::update() --}}
@extends('layouts.app')

@section('title', $transfer->exists ? 'تعديل تحويل' : 'تحويل جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $transfer->exists ? 'تعديل تحويل' : 'تحويل بين الخزن' }}</h1>

    {{-- التحويل محتاج خزنتين على الأقل --}}
    @if ($accounts->count() < 2)
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم يبقى عندك خزنتين على الأقل. <a href="{{ route('cash-accounts.create') }}" class="font-medium underline">إضافة خزنة أو حساب بنك</a></p>
    @else
        <form method="POST"
              action="{{ $transfer->exists ? route('cash-transfers.update', $transfer) : route('cash-transfers.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($transfer->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="from_account_id" class="mb-1 block text-sm font-medium">من</label>
                    <select id="from_account_id" name="from_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('from_account_id', $transfer->from_account_id) == $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'from_account_id'])
                </div>
                <div>
                    <label for="to_account_id" class="mb-1 block text-sm font-medium">إلى</label>
                    <select id="to_account_id" name="to_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('to_account_id', $transfer->to_account_id) == $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'to_account_id'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="transfer_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="transfer_date" name="transfer_date" type="date" required
                           value="{{ old('transfer_date', $transfer->transfer_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'transfer_date'])
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" required
                           value="{{ old('amount', $transfer->amount) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'amount'])
                </div>
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $transfer->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('cash-transfers.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
