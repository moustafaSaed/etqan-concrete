{{-- فورم إضافة أو تعديل خامة --}}
{{-- جاية من: MaterialController::create()، MaterialController::edit() ← الفورم بيتبعت لـ: MaterialController::store()، MaterialController::update() --}}
@extends('layouts.app')

@section('title', $material->exists ? 'تعديل خامة' : 'خامة جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $material->exists ? 'تعديل '.$material->name : 'خامة جديدة' }}</h1>

    <form method="POST"
          action="{{ $material->exists ? route('materials.update', $material) : route('materials.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($material->exists) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
                <input id="name" name="name" type="text" required value="{{ old('name', $material->name) }}" placeholder="مثلًا أسمنت"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'name'])
            </div>
            <div>
                <label for="unit" class="mb-1 block text-sm font-medium">الوحدة</label>
                <select id="unit" name="unit" required class="w-full rounded border border-slate-300 px-3 py-2">
                    @foreach (\App\Enums\MaterialUnit::cases() as $unit)
                        <option value="{{ $unit->value }}" @selected(old('unit', $material->unit?->value) === $unit->value)>{{ $unit->label() }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'unit'])
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="opening_stock" class="mb-1 block text-sm font-medium">رصيد أول المدة</label>
                <input id="opening_stock" name="opening_stock" type="number" step="0.001" min="0" required
                       value="{{ old('opening_stock', $material->opening_stock) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">اللي كان في المخزن يوم ما بدأت تستخدم البرنامج</p>
                @include('partials.field-error', ['field' => 'opening_stock'])
            </div>
            <div>
                <label for="reorder_level" class="mb-1 block text-sm font-medium">حد الطلب <span class="text-slate-400">(اختياري)</span></label>
                <input id="reorder_level" name="reorder_level" type="number" step="0.001" min="0"
                       value="{{ old('reorder_level', $material->reorder_level) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">لو الرصيد نزل عنه هيبان بالأحمر عشان تطلب</p>
                @include('partials.field-error', ['field' => 'reorder_level'])
            </div>
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $material->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $material->is_active)>
            شغالة (تظهر في الفورمات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('materials.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
