{{-- فورم تموين سولار: اللترات والسعر، واتدفع كاش من خزنة ولا آجل على مورد --}}
{{-- جاية من: FuelFillController::create()، FuelFillController::edit() ← الفورم بيتبعت لـ: FuelFillController::store()، FuelFillController::update() --}}
@extends('layouts.app')

@section('title', $fill->exists ? 'تعديل تموين سولار' : 'تموين سولار جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $fill->exists ? 'تعديل تموين سولار' : 'تموين سولار جديد' }}</h1>

    @if ($trucks->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم تضيف عربية الأول. <a href="{{ route('trucks.create') }}" class="font-medium underline">إضافة عربية</a></p>
    @else
        {{-- طريقة الدفع الحالية: لو التموين عليه مورد يبقى آجل، غير كده كاش --}}
        @php($paidBy = old('paid_by', $fill->supplier_id ? \App\Enums\FuelPaymentMethod::Credit->value : \App\Enums\FuelPaymentMethod::Cash->value))

        <form method="POST"
              action="{{ $fill->exists ? route('fuel-fills.update', $fill) : route('fuel-fills.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($fill->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="fill_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="fill_date" name="fill_date" type="date" required
                           value="{{ old('fill_date', $fill->fill_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'fill_date'])
                </div>
                <div>
                    <label for="truck_id" class="mb-1 block text-sm font-medium">العربية</label>
                    <select id="truck_id" name="truck_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار العربية</option>
                        @foreach ($trucks as $truck)
                            <option value="{{ $truck->id }}" @selected(old('truck_id', $fill->truck_id) == $truck->id)>{{ $truck->label() }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'truck_id'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="liters" class="mb-1 block text-sm font-medium">اللترات</label>
                    <input id="liters" name="liters" type="number" step="0.01" min="0.01" required
                           value="{{ old('liters', $fill->liters) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'liters'])
                </div>
                <div>
                    <label for="price_per_liter" class="mb-1 block text-sm font-medium">سعر اللتر</label>
                    <input id="price_per_liter" name="price_per_liter" type="number" step="0.01" min="0.01" required
                           value="{{ old('price_per_liter', $fill->price_per_liter) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'price_per_liter'])
                </div>
                <div>
                    <label for="odometer" class="mb-1 block text-sm font-medium">العداد <span class="text-slate-400">(اختياري)</span></label>
                    <input id="odometer" name="odometer" type="number" step="1" min="0"
                           value="{{ old('odometer', $fill->odometer) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'odometer'])
                </div>
            </div>
            <p class="text-sm text-slate-500">الإجمالي (اللترات × السعر) بيتحسب لوحده وقت الحفظ.</p>

            <fieldset class="rounded border border-slate-200 p-3">
                <legend class="px-1 text-sm font-medium">اتدفع إزاي؟</legend>
                <div class="space-y-3">
                    <div>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="paid_by" value="{{ \App\Enums\FuelPaymentMethod::Cash->value }}" @checked($paidBy === \App\Enums\FuelPaymentMethod::Cash->value)>
                            {{ \App\Enums\FuelPaymentMethod::Cash->label() }}
                        </label>
                        <select name="cash_account_id" aria-label="الخزنة" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
                            <option value="">اختار الخزنة</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected(old('cash_account_id', $fill->cash_account_id) == $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @include('partials.field-error', ['field' => 'cash_account_id'])
                    </div>
                    {{-- الآجل بيظهر بس لو موديول الموردين مفتوح --}}
                    @if ($creditAllowed)
                        <div>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="paid_by" value="{{ \App\Enums\FuelPaymentMethod::Credit->value }}" @checked($paidBy === \App\Enums\FuelPaymentMethod::Credit->value)>
                                {{ \App\Enums\FuelPaymentMethod::Credit->label() }}
                            </label>
                            <select name="supplier_id" aria-label="المورد" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">
                                <option value="">اختار المورد</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', $fill->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            @include('partials.field-error', ['field' => 'supplier_id'])
                        </div>
                    @endif
                </div>
                @include('partials.field-error', ['field' => 'paid_by'])
            </fieldset>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $fill->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('fuel-fills.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
