{{-- فورم حركة مرتب: إضافي (ساعات)، غياب (أيام)، حافز، خصم، سلفة (مبلغ) --}}
{{-- جاية من: PayrollEntryController::create()، PayrollEntryController::edit() ← الفورم بيتبعت لـ: PayrollEntryController::store()، PayrollEntryController::update() --}}
@extends('layouts.app')

@section('title', $entry->exists ? 'تعديل حركة مرتب' : 'حركة مرتب جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $entry->exists ? 'تعديل حركة مرتب' : 'حركة مرتب جديدة' }}</h1>

    @if ($employees->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم تضيف موظف الأول. <a href="{{ route('employees.create') }}" class="font-medium underline">إضافة موظف</a></p>
    @else
        <form method="POST"
              action="{{ $entry->exists ? route('payroll-entries.update', $entry) : route('payroll-entries.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($entry->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="employee_id" class="mb-1 block text-sm font-medium">الموظف</label>
                    <select id="employee_id" name="employee_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار الموظف</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id', $entry->employee_id) == $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'employee_id'])
                </div>
                <div>
                    <label for="entry_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="entry_date" name="entry_date" type="date" required
                           value="{{ old('entry_date', $entry->entry_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'entry_date'])
                </div>
            </div>

            <div>
                <label for="type" class="mb-1 block text-sm font-medium">نوع الحركة</label>
                <select id="type" name="type" required class="w-full rounded border border-slate-300 px-3 py-2">
                    @foreach (\App\Enums\PayrollEntryType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $entry->type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'type'])
            </div>

            {{-- للإضافي والغياب: العدد بس، والبرنامج بيحسب المبلغ --}}
            <div id="quantity-field">
                <label for="quantity" class="mb-1 block text-sm font-medium">العدد (<span id="quantity-unit">ساعات</span>)</label>
                <input id="quantity" name="quantity" type="number" step="0.01" min="0.01"
                       value="{{ old('quantity', $entry->quantity) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">الإضافي = الساعات × سعر ساعة الموظف. الغياب = الأيام × (المرتب ÷ 30). المبلغ بيتحسب لوحده.</p>
                @include('partials.field-error', ['field' => 'quantity'])
            </div>

            {{-- للحافز والخصم والسلفة: المبلغ --}}
            <div id="amount-field">
                <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0.01"
                       value="{{ old('amount', $entry->type?->usesQuantity() ? '' : $entry->amount) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'amount'])
            </div>

            {{-- للسلفة بس: الفلوس خرجت من أنهي خزنة --}}
            <div id="cash-field">
                <label for="cash_account_id" class="mb-1 block text-sm font-medium">السلفة خرجت من</label>
                <select id="cash_account_id" name="cash_account_id" class="w-full rounded border border-slate-300 px-3 py-2">
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected(old('cash_account_id', $entry->cash_account_id) == $account->id)>{{ $account->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">السلفة بتخرج من الخزنة النهارده، وبتتخصم من مرتب الشهر في المسير.</p>
                @include('partials.field-error', ['field' => 'cash_account_id'])
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium">البيان <span class="text-slate-400">(اختياري)</span></label>
                <input id="description" name="description" type="text" value="{{ old('description', $entry->description) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'description'])
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $entry->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('payroll-entries.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>

        {{-- JavaScript صغير: بيظهر الخانات اللي تخص النوع المختار بس --}}
        <script>
            const typeSelect = document.getElementById('type');
            function showFieldsForType() {
                const type = typeSelect.value;
                const usesQuantity = type === 'overtime' || type === 'absence';
                document.getElementById('quantity-field').hidden = ! usesQuantity;
                document.getElementById('amount-field').hidden = usesQuantity;
                document.getElementById('cash-field').hidden = type !== 'advance';
                document.getElementById('quantity-unit').textContent = type === 'absence' ? 'أيام' : 'ساعات';
            }
            typeSelect.addEventListener('change', showFieldsForType);
            showFieldsForType(); // مرة أول ما الصفحة تفتح
        </script>
    @endif
@endsection
