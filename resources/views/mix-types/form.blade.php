{{-- فورم واحد للإضافة والتعديل. لو الخلطة ليها id يبقى تعديل، لو لأ يبقى إضافة --}}
{{-- جاية من: MixTypeController::create()، MixTypeController::edit() ← الفورم بيتبعت لـ: MixTypeController::store()، MixTypeController::update() --}}
@extends('layouts.app')

@section('title', $mixType->exists ? 'تعديل خلطة' : 'خلطة جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $mixType->exists ? 'تعديل خلطة '.$mixType->name : 'خلطة جديدة' }}</h1>

    <form method="POST"
          action="{{ $mixType->exists ? route('mix-types.update', $mixType) : route('mix-types.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        @csrf
        {{-- الفورم في HTML بيعرف GET و POST بس، فبنقول لـ Laravel إن ده PUT (تعديل) --}}
        @if ($mixType->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">اسم الخلطة</label>
            {{-- old('name', قيمة) = لو الحفظ فشل نرجّع اللي اتكتب، وإلا القيمة الحالية --}}
            <input id="name" name="name" type="text" value="{{ old('name', $mixType->name) }}" required placeholder="مثلًا 300"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <div>
            <label for="default_price" class="mb-1 block text-sm font-medium">السعر العام للمتر (جنيه)</label>
            {{-- step="0.01" بيسمح بالقروش --}}
            <input id="default_price" name="default_price" type="number" step="0.01" min="0" required
                   value="{{ old('default_price', $mixType->default_price) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            <p class="mt-1 text-xs text-slate-500">ده السعر اللي هيتاخد لو العميل أو المشروع مالهمش سعر خاص.</p>
            @include('partials.field-error', ['field' => 'default_price'])
        </div>

        <label class="flex items-center gap-2">
            {{-- @checked بيعلّم على الـ checkbox لو الشرط صح
                 لو الحفظ فشل ($errors->any()) بناخد اللي المستخدم كان اختاره، وإلا القيمة الحالية --}}
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $mixType->is_active)>
            نشطة (تظهر في النقلات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('mix-types.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
