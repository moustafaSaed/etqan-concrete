{{-- قايمة تموين السولار بفلتر وإجمالي --}}
{{-- جاية من: FuelFillController::index() --}}
@extends('layouts.app')

@section('title', 'السولار')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">تموين السولار</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('fuel-fills.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ تموين جديد</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('fuel-fills.index') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div>
            <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label for="truck_id" class="mb-1 block text-sm font-medium">العربية</label>
            <select id="truck_id" name="truck_id" class="rounded border border-slate-300 px-3 py-2">
                <option value="">كل العربيات</option>
                @foreach ($trucks as $truck)
                    <option value="{{ $truck->id }}" @selected(($filters['truck_id'] ?? null) == $truck->id)>{{ $truck->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
        @include('partials.field-error', ['field' => 'to'])
    </form>

    <p class="mb-4 text-lg font-bold">الإجمالي: {{ number_format($totalLiters, 2) }} لتر — {{ number_format($totalCost, 2) }} ج</p>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">العربية</th>
                    <th class="p-3">اللترات</th>
                    <th class="p-3">سعر اللتر</th>
                    <th class="p-3">الإجمالي</th>
                    <th class="p-3">العداد</th>
                    <th class="p-3">اتدفع</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($fills as $fill)
                    <tr class="border-t border-slate-200">
                        <td class="whitespace-nowrap p-3">{{ $fill->fill_date->format('Y-m-d') }}</td>
                        <td class="p-3">{{ $fill->truck->label() }}</td>
                        <td class="p-3">{{ number_format($fill->liters, 2) }}</td>
                        <td class="p-3">{{ number_format($fill->price_per_liter, 2) }}</td>
                        <td class="p-3 font-medium">{{ number_format($fill->total, 2) }}</td>
                        <td class="p-3">{{ $fill->odometer ?? '—' }}</td>
                        <td class="p-3">{{ $fill->paidByLabel() }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('fuel-fills.edit', $fill) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-slate-500">مفيش تموين.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $fills->links() }}</div>
@endsection
