{{-- فورم إضافة أو تعديل عربية --}}
{{-- جاية من: TruckController::create()، TruckController::edit() ← الفورم بيتبعت لـ: TruckController::store()، TruckController::update() --}}
@extends('layouts.app')

@section('title', $truck->exists ? 'تعديل عربية' : 'عربية جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $truck->exists ? 'تعديل عربية '.$truck->label() : 'عربية جديدة' }}</h1>

    <form method="POST"
          action="{{ $truck->exists ? route('trucks.update', $truck) : route('trucks.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($truck->exists) @method('PUT') @endif

        <div>
            <label for="plate_number" class="mb-1 block text-sm font-medium">رقم اللوحة</label>
            <input id="plate_number" name="plate_number" type="text" value="{{ old('plate_number', $truck->plate_number) }}" required
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'plate_number'])
        </div>

        <div>
            <label for="code" class="mb-1 block text-sm font-medium">الكود أو الاسم <span class="text-slate-400">(اختياري)</span></label>
            <input id="code" name="code" type="text" value="{{ old('code', $truck->code) }}" placeholder="مثلًا خلاط 3"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'code'])
        </div>

        <div>
            <label for="capacity_m3" class="mb-1 block text-sm font-medium">السعة (م³) <span class="text-slate-400">(اختياري)</span></label>
            <input id="capacity_m3" name="capacity_m3" type="number" step="0.01" min="0.5" value="{{ old('capacity_m3', $truck->capacity_m3) }}" placeholder="مثلًا 9"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'capacity_m3'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $truck->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $truck->is_active)>
            شغالة (تظهر في النقلات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('trucks.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
