{{-- فورم تسجيل أو تعديل دفعة لمورد --}}
{{-- جاية من: SupplierPaymentController::create()، SupplierPaymentController::edit() ← الفورم بيتبعت لـ: SupplierPaymentController::store()، SupplierPaymentController::update() --}}
@extends('layouts.app')

@section('title', $payment->exists ? 'تعديل دفعة مورد' : 'دفعة مورد جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $payment->exists ? 'تعديل دفعة مورد' : 'دفعة مورد جديدة' }}</h1>

    @if ($suppliers->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">لازم تضيف مورد الأول. <a href="{{ route('suppliers.create') }}" class="font-medium underline">إضافة مورد</a></p>
    @else
        <form method="POST"
              action="{{ $payment->exists ? route('supplier-payments.update', $payment) : route('supplier-payments.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($payment->exists) @method('PUT') @endif

            <div>
                <label for="supplier_id" class="mb-1 block text-sm font-medium">المورد</label>
                <select id="supplier_id" name="supplier_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">اختار المورد</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id', $payment->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'supplier_id'])
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="payment_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    <input id="payment_date" name="payment_date" type="date" required
                           value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'payment_date'])
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium">المبلغ (جنيه)</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" required
                           value="{{ old('amount', $payment->amount) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'amount'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="method" class="mb-1 block text-sm font-medium">طريقة الدفع</label>
                    <select id="method" name="method" required class="w-full rounded border border-slate-300 px-3 py-2">
                        @foreach (\App\Enums\PaymentMethod::cases() as $method)
                            <option value="{{ $method->value }}" @selected(old('method', $payment->method?->value) === $method->value)>{{ $method->label() }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'method'])
                </div>
                <div>
                    <label for="cash_account_id" class="mb-1 block text-sm font-medium">اتدفعت من</label>
                    <select id="cash_account_id" name="cash_account_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('cash_account_id', $payment->cash_account_id) == $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'cash_account_id'])
                </div>
            </div>

            <div>
                <label for="reference" class="mb-1 block text-sm font-medium">رقم الشيك أو التحويل <span class="text-slate-400">(اختياري)</span></label>
                <input id="reference" name="reference" type="text" value="{{ old('reference', $payment->reference) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'reference'])
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $payment->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('supplier-payments.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
