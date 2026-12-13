{{-- فلتر فترة (من تاريخ / لحد تاريخ). بنستخدمه كده:
     @include('partials.period-filter', ['action' => route('reports.fleet'), 'filters' => $filters]) --}}
<form method="GET" action="{{ $action }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow print:hidden">
    <div>
        <label for="from" class="mb-1 block text-sm font-medium">من تاريخ</label>
        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
    </div>
    <div>
        <label for="to" class="mb-1 block text-sm font-medium">لحد تاريخ</label>
        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="rounded border border-slate-300 px-3 py-2">
    </div>
    <button type="submit" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">اعرض</button>
    @include('partials.field-error', ['field' => 'to'])
</form>
