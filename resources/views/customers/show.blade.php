{{-- صفحة العميل: بياناته ومشاريعه --}}
{{-- جاية من: CustomerController::show() --}}
@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">{{ $customer->name }}</h1>
        <div class="flex gap-2">
            {{-- كشف الحساب للكل (المالك كمان) --}}
            <a href="{{ route('customers.statement', $customer) }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">كشف الحساب</a>
            @can('edit-data')
                <a href="{{ route('customers.edit', $customer) }}" class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">تعديل البيانات</a>
            @endcan
        </div>
    </div>

    <dl class="mb-6 grid gap-4 rounded-lg bg-white p-6 shadow sm:grid-cols-3">
        <div>
            <dt class="text-sm text-slate-500">التليفون</dt>
            {{-- ?: '—' = لو الخانة فاضية نكتب شَرطة بدل ما تبان فاضية --}}
            <dd dir="ltr" class="text-right">{{ $customer->phone ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500">العنوان</dt>
            <dd>{{ $customer->address ?: '—' }}</dd>
        </div>
        <div class="sm:col-span-3">
            <dt class="text-sm text-slate-500">ملاحظات</dt>
            {{-- whitespace-pre-line بيحافظ على السطور الجديدة اللي اتكتبت في الملاحظات --}}
            <dd class="whitespace-pre-line">{{ $customer->notes ?: '—' }}</dd>
        </div>
    </dl>

    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-xl font-bold">المشاريع</h2>
        @can('edit-data')
            {{-- بنبعت رقم العميل في الرابط عشان يتختار جاهز في فورم المشروع --}}
            <a href="{{ route('projects.create', ['customer_id' => $customer->id]) }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ مشروع جديد</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المشروع</th>
                    <th class="p-3">الموقع</th>
                    <th class="p-3">ملاحظات</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr class="border-t border-slate-200">
                        <td class="p-3 font-medium">
                            {{ $project->name }}
                            <a href="{{ route('customers.statement', ['customer' => $customer, 'project_id' => $project->id]) }}" class="mr-2 text-sm text-blue-700 hover:underline">كشف المشروع</a>
                        </td>
                        <td class="p-3">{{ $project->location }}</td>
                        {{-- Str::limit بيقص الملاحظة الطويلة عشان الجدول ميبقاش عريض --}}
                        <td class="p-3 text-sm text-slate-600">{{ Str::limit($project->notes, 60) }}</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('projects.edit', $project) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">العميل ده مالوش مشاريع لسه.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mb-2 mt-8 flex items-center justify-between">
        <h2 class="text-xl font-bold">الأسعار الخاصة</h2>
        @can('edit-data')
            <a href="{{ route('price-lists.create', ['customer_id' => $customer->id]) }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ سعر خاص</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">المشروع</th>
                    <th class="p-3">الخلطة</th>
                    <th class="p-3">سعر المتر</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($priceLists as $priceList)
                    <tr class="border-t border-slate-200">
                        <td class="p-3">{{ $priceList->project?->name ?? 'كل المشاريع' }}</td>
                        <td class="p-3">{{ $priceList->mixType->name }}</td>
                        <td class="p-3 font-medium">{{ number_format($priceList->price, 2) }} ج</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('price-lists.edit', $priceList) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش أسعار خاصة. نقلاته بتاخد السعر العام للخلطة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

@endsection
