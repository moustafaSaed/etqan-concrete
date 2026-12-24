{{-- قايمة أنواع الخلطات --}}
{{-- جاية من: MixTypeController::index() --}}
@extends('layouts.app')

@section('title', 'الخلطات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">أنواع الخلطات</h1>
        {{-- زرار الإضافة بيظهر لمدخل البيانات بس --}}
        @can('edit-data')
            <a href="{{ route('mix-types.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ خلطة جديدة</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الخلطة</th>
                    <th class="p-3">السعر العام للمتر</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                {{-- @forelse زي foreach، بس فيها @empty لو القايمة فاضية --}}
                @forelse ($mixTypes as $mixType)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $mixType->name }}</td>
                        {{-- number_format بيكتب الرقم بفواصل الآلاف: 1,250.00 --}}
                        <td class="p-3">{{ number_format($mixType->default_price, 2) }} ج</td>
                        <td class="p-3">
                            @if ($mixType->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">نشطة</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوفة</span>
                            @endif
                        </td>
                        <td class="flex gap-3 p-3">
                            {{-- الوصفة: كام من كل خامة في المتر. المالك بيشوفها بس --}}
                            @module('materials')
                                <a href="{{ route('mix-types.recipe.edit', $mixType) }}" class="text-blue-700 hover:underline">الوصفة</a>
                            @endmodule
                            @can('edit-data')
                                <a href="{{ route('mix-types.edit', $mixType) }}" class="text-blue-700 hover:underline">تعديل</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش خلطات لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
