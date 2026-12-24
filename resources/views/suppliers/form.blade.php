{{-- فورم إضافة أو تعديل مورد --}}
{{-- جاية من: SupplierController::create()، SupplierController::edit() ← الفورم بيتبعت لـ: SupplierController::store()، SupplierController::update() --}}
@extends('layouts.app')

@section('title', $supplier->exists ? 'تعديل مورد' : 'مورد جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $supplier->exists ? 'تعديل '.$supplier->name : 'مورد جديد' }}</h1>

    <form method="POST"
          action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($supplier->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
            <input id="name" name="name" type="text" required value="{{ old('name', $supplier->name) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">التليفون <span class="text-slate-400">(اختياري)</span></label>
                <input id="phone" name="phone" type="text" dir="ltr" value="{{ old('phone', $supplier->phone) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2 text-right">
                @include('partials.field-error', ['field' => 'phone'])
            </div>
            <div>
                <label for="opening_balance" class="mb-1 block text-sm font-medium">رصيد أول المدة (علينا)</label>
                <input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" required
                       value="{{ old('opening_balance', $supplier->opening_balance) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">اللي كان علينا للمورد يوم ما بدأت تستخدم البرنامج</p>
                @include('partials.field-error', ['field' => 'opening_balance'])
            </div>
        </div>

        <div>
            <label for="address" class="mb-1 block text-sm font-medium">العنوان <span class="text-slate-400">(اختياري)</span></label>
            <input id="address" name="address" type="text" value="{{ old('address', $supplier->address) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'address'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $supplier->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $supplier->is_active)>
            شغال (يظهر في المشتريات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('suppliers.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
