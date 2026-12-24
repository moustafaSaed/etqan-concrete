{{-- فورم إضافة أو تعديل سواق --}}
{{-- جاية من: DriverController::create()، DriverController::edit() ← الفورم بيتبعت لـ: DriverController::store()، DriverController::update() --}}
@extends('layouts.app')

@section('title', $driver->exists ? 'تعديل سواق' : 'سواق جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $driver->exists ? 'تعديل السواق '.$driver->name : 'سواق جديد' }}</h1>

    <form method="POST"
          action="{{ $driver->exists ? route('drivers.update', $driver) : route('drivers.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($driver->exists) @method('PUT') @endif

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
            <input id="name" name="name" type="text" value="{{ old('name', $driver->name) }}" required
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'name'])
        </div>

        <div>
            <label for="phone" class="mb-1 block text-sm font-medium">التليفون <span class="text-slate-400">(اختياري)</span></label>
            <input id="phone" name="phone" type="tel" dir="ltr" value="{{ old('phone', $driver->phone) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2 text-right">
            @include('partials.field-error', ['field' => 'phone'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $driver->is_active)>
            شغال (يظهر في النقلات الجديدة)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('drivers.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
