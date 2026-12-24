{{-- فورم تسجيل أو تعديل تعديل على حساب عميل --}}
{{-- جاية من: AccountAdjustmentController::create()، AccountAdjustmentController::edit() ← الفورم بيتبعت لـ: AccountAdjustmentController::store()، AccountAdjustmentController::update() --}}
@extends('layouts.app')

@section('title', $adjustment->exists ? 'تعديل حركة على الحساب' : 'تعديل جديد على الحساب')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $adjustment->exists ? 'تعديل حركة على الحساب' : 'تعديل جديد على الحساب' }}</h1>

    @if ($customers->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم تضيف عميل الأول. <a href="{{ route('customers.create') }}" class="font-medium underline">إضافة عميل</a></p>
    @else
        <form method="POST"
              action="{{ $adjustment->exists ? route('adjustments.update', $adjustment) : route('adjustments.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($adjustment->exists) @method('PUT') @endif

            @include('partials.customer-project-fields', ['customerId' => $adjustment->customer_id, 'projectId' => $adjustment->project_id])

            <div>
                <span class="mb-1 block text-sm font-medium">النوع</span>
                {{-- radio بدل قايمة، عشان التلات أنواع وشرحهم يبانوا قدامك مرة واحدة --}}
                @foreach (\App\Enums\AdjustmentType::cases() as $type)
                    <label class="mb-1 flex items-start gap-2">
                        <input type="radio" name="type" value="{{ $type->value }}" class="mt-1" required
                               @checked(old('type', $adjustment->type?->value) === $type->value)>
                        <span>
                            {{ $type->label() }}
                            <span class="block text-xs text-slate-500">
                                @switch($type)
                                    @case(\App\Enums\AdjustmentType::CustomerDiscount) بيقلّل مديونية العميل. اكتب المبلغ موجب. @break
                                    @case(\App\Enums\AdjustmentType::Charge) بيزوّد مديونية العميل (غرامة، فرق سعر). اكتب المبلغ موجب. @break
                                    @case(\App\Enums\AdjustmentType::Settlement) موجب يزوّد المديونية، وسالب (بعلامة -) يقلّلها. @break
                                @endswitch
                            </span>
                        </span>
                    </label>
                @endforeach
                @include('partials.field-error', ['field' => 'type'])
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="adjustment_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="adjustment_date" name="adjustment_date" type="date" required
                           value="{{ old('adjustment_date', $adjustment->adjustment_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'adjustment_date'])
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                    <input id="amount" name="amount" type="number" step="0.01" required
                           value="{{ old('amount', $adjustment->amount) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'amount'])
                </div>
            </div>

            <div>
                <label for="reason" class="mb-1 block text-sm font-medium">السبب</label>
                <input id="reason" name="reason" type="text" required value="{{ old('reason', $adjustment->reason) }}"
                       placeholder="مثلًا: خصم على كمية كبيرة"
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
                <a href="{{ route('adjustments.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
