{{-- فورم إضافة أو تعديل عميل --}}
{{-- جاية من: CustomerController::create()، CustomerController::edit() ← الفورم بيتبعت لـ: CustomerController::store()، CustomerController::update() --}}
@extends('layouts.app')

@section('title', $customer->exists ? 'تعديل عميل' : 'عميل جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $customer->exists ? 'تعديل '.$customer->name : 'عميل جديد' }}</h1>

    <form method="POST"
          action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($customer->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
            <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">التليفون <span class="text-slate-400">(اختياري)</span></label>
            {{-- type="tel" بيفتح لوحة الأرقام على الموبايل --}}
            <input id="phone" name="phone" type="tel" dir="ltr" value="{{ old('phone', $customer->phone) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2 text-right">
            @include('partials.field-error', ['field' => 'phone'])
        </div>

        <div>
            <label for="address" class="mb-1 block text-sm font-medium">العنوان <span class="text-slate-400">(اختياري)</span></label>
            <input id="address" name="address" type="text" value="{{ old('address', $customer->address) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'address'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="3" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $customer->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            {{-- الرجوع: لصفحة العميل لو بنعدّل، ولقايمة العملاء لو بنضيف --}}
            <a href="{{ $customer->exists ? route('customers.show', $customer) : route('customers.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
