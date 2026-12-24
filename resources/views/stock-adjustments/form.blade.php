{{-- فورم تسوية جرد: الفرق بين اللي في المخزن فعلًا واللي في البرنامج --}}
{{-- جاية من: StockAdjustmentController::create()، StockAdjustmentController::edit() ← الفورم بيتبعت لـ: StockAdjustmentController::store()، StockAdjustmentController::update() --}}
@extends('layouts.app')

@section('title', $adjustment->exists ? 'تعديل تسوية جرد' : 'تسوية جرد جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $adjustment->exists ? 'تعديل تسوية جرد' : 'تسوية جرد جديدة' }}</h1>

    @if ($materials->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">مفيش خامات لسه. <a href="{{ route('materials.create') }}" class="font-medium underline">إضافة خامة</a></p>
    @else
        <form method="POST"
              action="{{ $adjustment->exists ? route('stock-adjustments.update', $adjustment) : route('stock-adjustments.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($adjustment->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="adjustment_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="adjustment_date" name="adjustment_date" type="date" required
                           value="{{ old('adjustment_date', $adjustment->adjustment_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'adjustment_date'])
                </div>
                <div>
                    <label for="material_id" class="mb-1 block text-sm font-medium">الخامة</label>
                    <select id="material_id" name="material_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار الخامة</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}" @selected(old('material_id', $adjustment->material_id) == $material->id)>{{ $material->name }} ({{ $material->unit->label() }})</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'material_id'])
                </div>
            </div>

            <div>
                <label for="quantity" class="mb-1 block text-sm font-medium">الكمية</label>
                <input id="quantity" name="quantity" type="number" step="0.001" required
                       value="{{ old('quantity', $adjustment->quantity) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">موجب (مثلًا 2) لو لقيت في المخزن أكتر من البرنامج. سالب (مثلًا ‎-1.5) لو لقيت أقل.</p>
                @include('partials.field-error', ['field' => 'quantity'])
            </div>

            <div>
                <label for="reason" class="mb-1 block text-sm font-medium">السبب</label>
                <input id="reason" name="reason" type="text" required value="{{ old('reason', $adjustment->reason) }}" placeholder="مثلًا جرد آخر الشهر، هالك، فرق ميزان"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'reason'])
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $adjustment->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('stock-adjustments.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
