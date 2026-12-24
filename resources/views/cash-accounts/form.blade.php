{{-- فورم إضافة أو تعديل خزنة --}}
{{-- جاية من: CashAccountController::create()، CashAccountController::edit() ← الفورم بيتبعت لـ: CashAccountController::store()، CashAccountController::update() --}}
@extends('layouts.app')

@section('title', $account->exists ? 'تعديل خزنة' : 'خزنة جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $account->exists ? 'تعديل '.$account->name : 'خزنة جديدة' }}</h1>

    <form method="POST"
          action="{{ $account->exists ? route('cash-accounts.update', $account) : route('cash-accounts.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($account->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
            <input id="name" name="name" type="text" value="{{ old('name', $account->name) }}" required
                   placeholder="مثلًا الخزنة الرئيسية، أو البنك الأهلي"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="type" class="mb-1 block text-sm font-medium">النوع</label>
                <select id="type" name="type" required class="w-full rounded border border-slate-300 px-3 py-2">
                    @foreach (\App\Enums\CashAccountType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $account->type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'type'])
            </div>
            <div>
                <label for="opening_balance" class="mb-1 block text-sm font-medium">الرصيد الافتتاحي (جنيه)</label>
                <input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" required
                       value="{{ old('opening_balance', $account->opening_balance ?? '0') }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'opening_balance'])
            </div>
        </div>
        {{-- توضيح مهم: الرصيد الافتتاحي مش الرصيد الحالي --}}
        <p class="text-sm text-slate-500">الرصيد الافتتاحي = الفلوس اللي كانت في الخزنة يوم ما بدأت تسجّل على البرنامج. بعد كده الرصيد بيتحسب لوحده من الحركات.</p>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $account->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $account->is_active)>
            شغالة (تظهر في الفورمات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('cash-accounts.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
