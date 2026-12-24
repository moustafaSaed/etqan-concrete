{{-- قايمة العربيات --}}
{{-- جاية من: TruckController::index() --}}
@extends('layouts.app')

@section('title', 'العربيات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">العربيات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('trucks.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ عربية جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الكود</th>
                    <th class="p-3">رقم اللوحة</th>
                    <th class="p-3">السعة</th>
                    <th class="p-3">الحالة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($trucks as $truck)
                    <tr class="border-t border-slate-200">
                        {{-- صفحة أرقام العربية تبع موديول الأسطول، فلو مقفول بنعرض الاسم من غير رابط --}}
                        @module('fleet')
                            <td class="p-3 font-medium"><a href="{{ route('trucks.show', $truck) }}" class="text-blue-700 hover:underline">{{ $truck->code ?: '—' }}</a></td>
                            <td class="p-3"><a href="{{ route('trucks.show', $truck) }}" class="hover:underline">{{ $truck->plate_number }}</a></td>
                        @else
                            <td class="p-3 font-medium">{{ $truck->code ?: '—' }}</td>
                            <td class="p-3">{{ $truck->plate_number }}</td>
                        @endmodule
                        <td class="p-3">{{ $truck->capacity_m3 !== null ? ($truck->capacity_m3 + 0).' م³' : '—' }}</td>
                        <td class="p-3">
                            @if ($truck->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغالة</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوفة</span>
                            @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('trucks.edit', $truck) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">مفيش عربيات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
