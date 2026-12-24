{{-- وصفة الخلطة: كام من كل خامة في المتر المكعب --}}
{{-- جاية من: MixRecipeController::edit() ← الفورم بيتبعت لـ: MixRecipeController::update() --}}
@extends('layouts.app')

@section('title', 'وصفة خلطة '.$mixType->name)

@section('content')
    <h1 class="mb-2 text-2xl font-bold">وصفة خلطة {{ $mixType->name }}</h1>
    <p class="mb-4 text-slate-600">
        اكتب كمية كل خامة في <strong>المتر المكعب الواحد</strong> من الخرسانة. سيب الخانة فاضية لو الخامة مش داخلة في الخلطة.
        <br>البرنامج بيحسب استهلاك كل نقلة جديدة من الوصفة دي. النقلات اللي اتسجّلت قبل كده مش بتتغيّر.
    </p>

    @if ($materials->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">مفيش خامات لسه. <a href="{{ route('materials.create') }}" class="font-medium underline">إضافة خامة</a></p>
    @else
        <form method="POST" action="{{ route('mix-types.recipe.update', $mixType) }}" class="max-w-lg space-y-3 rounded-lg bg-white p-6 shadow">
            @csrf
            @method('PUT')

            @foreach ($materials as $material)
                <div class="flex items-center gap-3">
                    <label for="qty-{{ $material->id }}" class="w-32 font-medium">{{ $material->name }}</label>
                    {{-- quantities[رقم الخامة]: كده الكنترولر بياخدهم كلهم مرة واحدة كـ array
                         المالك بيشوف الأرقام بس (disabled) --}}
                    <input id="qty-{{ $material->id }}" name="quantities[{{ $material->id }}]" type="number" step="0.001" min="0"
                           value="{{ old('quantities.'.$material->id, $quantities[$material->id] ?? '') }}"
                           @cannot('edit-data') disabled @endcannot
                           class="w-32 rounded border border-slate-300 px-3 py-2">
                    <span class="text-slate-500">{{ $material->unit->label() }} لكل م³</span>
                </div>
                @include('partials.field-error', ['field' => 'quantities.'.$material->id])
            @endforeach

            <div class="flex gap-2 pt-2">
                @can('edit-data')
                    <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ الوصفة</button>
                @endcan
                <a href="{{ route('mix-types.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
