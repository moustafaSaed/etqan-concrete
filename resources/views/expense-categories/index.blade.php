{{-- قايمة بنود المصروفات --}}
{{-- جاية من: ExpenseCategoryController::index() --}}
@extends('layouts.app')

@section('title', 'بنود المصروفات')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">بنود المصروفات</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('expense-categories.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ بند جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">البند</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($categories as $category)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">{{ $category->name }}</td>
                        <td class="p-3">
                            @if ($category->is_active)
                                <span class="rounded bg-green-100 px-2 py-0.5 text-sm text-green-800">شغال</span>
                            @else
                                <span class="rounded bg-slate-200 px-2 py-0.5 text-sm text-slate-600">موقوف</span>
                            @endif
                        </td>
                        <td class="p-3">
                            {{-- رابط سريع لمصروفات البند ده بس --}}
                            <a href="{{ route('expenses.index', ['expense_category_id' => $category->id]) }}" class="text-blue-700 hover:underline">مصروفاته</a>
                            @can('edit-data')
                                <a href="{{ route('expense-categories.edit', $category) }}" class="ms-3 text-blue-700 hover:underline">تعديل</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-6 text-center text-slate-500">مفيش بنود لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
