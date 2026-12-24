{{-- فورم تسجيل أو تعديل شرا خامة من مورد --}}
{{-- جاية من: PurchaseController::create()، PurchaseController::edit() ← الفورم بيتبعت لـ: PurchaseController::store()، PurchaseController::update() --}}
@extends('layouts.app')

@section('title', $purchase->exists ? 'تعديل شرا' : 'شرا جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $purchase->exists ? 'تعديل شرا' : 'شرا جديد' }}</h1>

    {{-- من غير موردين وخامات مينفعش نسجّل شرا --}}
    @if ($suppliers->isEmpty() || $materials->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">
            لازم يبقى فيه مورد وخامة الأول.
            <a href="{{ route('suppliers.create') }}" class="font-medium underline">إضافة مورد</a> —
            <a href="{{ route('materials.create') }}" class="font-medium underline">إضافة خامة</a>
        </p>
    @else
        <form method="POST"
              action="{{ $purchase->exists ? route('purchases.update', $purchase) : route('purchases.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($purchase->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="purchase_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="purchase_date" name="purchase_date" type="date" required
                           value="{{ old('purchase_date', $purchase->purchase_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'purchase_date'])
                </div>
                <div>
                    <label for="reference" class="mb-1 block text-sm font-medium">رقم فاتورة المورد <span class="text-slate-400">(اختياري)</span></label>
                    <input id="reference" name="reference" type="text" value="{{ old('reference', $purchase->reference) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'reference'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="supplier_id" class="mb-1 block text-sm font-medium">المورد</label>
                    <select id="supplier_id" name="supplier_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار المورد</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id', $purchase->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'supplier_id'])
                </div>
                <div>
                    <label for="material_id" class="mb-1 block text-sm font-medium">الخامة</label>
                    <select id="material_id" name="material_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار الخامة</option>
                        @foreach ($materials as $material)
                            {{-- الوحدة جنب الاسم عشان تكتب الكمية بالوحدة الصح --}}
                            <option value="{{ $material->id }}" @selected(old('material_id', $purchase->material_id) == $material->id)>{{ $material->name }} ({{ $material->unit->label() }})</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'material_id'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="mb-1 block text-sm font-medium">الكمية</label>
                    <input id="quantity" name="quantity" type="number" step="0.001" min="0.001" required
                           value="{{ old('quantity', $purchase->quantity) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'quantity'])
                </div>
                <div>
                    <label for="unit_price" class="mb-1 block text-sm font-medium">سعر الوحدة (جنيه)</label>
                    <input id="unit_price" name="unit_price" type="number" step="0.01" min="0" required
                           value="{{ old('unit_price', $purchase->unit_price) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'unit_price'])
                </div>
            </div>

            <p class="text-sm text-slate-500">الإجمالي (الكمية × السعر) بيتحسب لوحده وقت الحفظ. والشرا بيتسجّل آجل على المورد، ولما تدفع سجّل دفعة مورد.</p>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $purchase->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('purchases.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
