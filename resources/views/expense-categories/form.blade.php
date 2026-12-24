{{-- فورم إضافة أو تعديل بند مصروفات --}}
{{-- جاية من: ExpenseCategoryController::create()، ExpenseCategoryController::edit() ← الفورم بيتبعت لـ: ExpenseCategoryController::store()، ExpenseCategoryController::update() --}}
@extends('layouts.app')

@section('title', $category->exists ? 'تعديل بند' : 'بند جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $category->exists ? 'تعديل بند '.$category->name : 'بند مصروفات جديد' }}</h1>

    <form method="POST"
          action="{{ $category->exists ? route('expense-categories.update', $category) : route('expense-categories.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($category->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">اسم البند</label>
            <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required
                   placeholder="مثلًا كهربا، صيانة، بوفيه"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $category->is_active)>
            شغال (يظهر في فورم المصروف الجديد)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('expense-categories.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
