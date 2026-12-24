{{-- تعديل الفاتورة: التاريخ والملاحظات بس، أو إلغاؤها --}}
{{-- جاية من: InvoiceController::edit() ← الفورم بيتبعت لـ: InvoiceController::destroy()، InvoiceController::update() --}}
@extends('layouts.app')

@section('title', 'تعديل فاتورة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">تعديل فاتورة رقم {{ $invoice->id }}</h1>

    <form method="POST" action="{{ route('invoices.update', $invoice) }}" class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        @csrf
        @method('PUT')

        <div>
            <label for="invoice_date" class="mb-1 block text-sm font-medium">تاريخ الفاتورة</label>
            <input id="invoice_date" name="invoice_date" type="date" required value="{{ old('invoice_date', $invoice->invoice_date->format('Y-m-d')) }}"
                   class="w-full rounded border border-slate-300 px-3 py-2">
            @include('partials.field-error', ['field' => 'invoice_date'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="3" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $invoice->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <p class="text-xs text-slate-500">النقلات اللي في الفاتورة متتغيّرش من هنا. لو فيها غلط، الغي الفاتورة واعمل واحدة جديدة.</p>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('invoices.show', $invoice) }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>

    <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" class="mt-4 max-w-lg"
          onsubmit="return confirm('متأكد إنك عايز تلغي الفاتورة دي؟ النقلات هترجع متفوترتش، والمديونية مش هتتغيّر.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded px-4 py-2 text-red-700 hover:bg-red-50">إلغاء الفاتورة</button>
    </form>
@endsection
