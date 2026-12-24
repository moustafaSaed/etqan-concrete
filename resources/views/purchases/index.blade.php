{{-- قايمة المشتريات بفلتر وإجمالي --}}
{{-- جاية من: PurchaseController::index() --}}
@extends('layouts.app')

@section('title', 'المشتريات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">المشتريات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('purchases.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ شرا جديد</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('purchases.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="supplier_id" class="mb-1 block text-sm font-medium">المورد</label>
            <select id="supplier_id" name="supplier_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الموردين</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(($filters['supplier_id'] ?? null) == $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="material_id" class="mb-1 block text-sm font-medium">الخامة</label>
            <select id="material_id" name="material_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل الخامات</option>
                @foreach ($materials as $material)
                    <option value="{{ $material->id }}" @selected(($filters['material_id'] ?? null) == $material->id)>{{ $material->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'to'])
    </form>

    <p class="mb-4 text-lg font-bold">
        الإجمالي: {{ number_format($total, 2) }} ج
        {{-- الكمية بتظهر بس لو الفلتر على خامة واحدة --}}
        @if ($quantity !== null)
            — الكمية: {{ $quantity + 0 }}
        @endif
    </p>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">المورد</th>
                    <th class="p-3">الخامة</th>
                    <th class="p-3">الكمية</th>
                    <th class="p-3">سعر الوحدة</th>
                    <th class="p-3">الإجمالي</th>
                    <th class="p-3">رقم الفاتورة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($purchases as $purchase)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $purchase->purchase_date->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $purchase->supplier->name }}</td>
                        <td class="p-3">{{ $purchase->material->name }}</td>
                        {{-- + 0 بيشيل الأصفار الزيادة: "12.500" تبان 12.5 --}}
                        <td class="p-3">{{ $purchase->quantity + 0 }} {{ $purchase->material->unit->label() }}</td>
                        <td class="p-3">{{ number_format($purchase->unit_price, 2) }}</td>
                        <td class="p-3 font-medium">{{ number_format($purchase->total, 2) }}</td>
                        <td class="p-3">{{ $purchase->reference ?: '—' }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('purchases.edit', $purchase) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-slate-500">مفيش مشتريات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $purchases->links() }}</div>
@endsection
