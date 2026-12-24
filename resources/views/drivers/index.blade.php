{{-- قايمة السواقين --}}
{{-- جاية من: DriverController::index() --}}
@extends('layouts.app')

@section('title', 'السواقين')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">السواقين</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('drivers.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ سواق جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الاسم</th>
                    <th class="p-3">التليفون</th>
                    <th class="p-3">الحالة</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($drivers as $driver)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $driver->name }}</td>
                        <td class="p-3" dir="ltr">{{ $driver->phone ?: '—' }}</td>
                        <td class="p-3">
                            @if ($driver->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغال</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوف</span>
                            @endif
                        </td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('drivers.edit', $driver) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش سواقين لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
