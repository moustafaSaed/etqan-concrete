{{-- قايمة الأسعار الخاصة لكل العملاء والمشاريع --}}
{{-- جاية من: PriceListController::index() --}}
@extends('layouts.app')

@section('title', 'الأسعار الخاصة')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">الأسعار الخاصة</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('price-lists.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ سعر خاص جديد</a>
        @endcan
    </div>

    {{-- تذكير بترتيب الأسعار، عشان اللي بيدخل البيانات يبقى فاهم أنهي سعر هيتاخد --}}
    <p class="mb-4 rounded bg-blue-50 p-3 text-sm text-blue-900">
        النقلة بتاخد سعر المشروع لو موجود، ولو مش موجود سعر العميل، ولو مش موجود السعر العام للخلطة.
        وتغيير أي سعر هنا مش بيغيّر النقلات اللي اتسجّلت قبل كده.
    </p>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">العميل</th>
                    <th class="p-3">المشروع</th>
                    <th class="p-3">الخلطة</th>
                    <th class="p-3">سعر المتر</th>
                    @can('edit-data') <th class="p-3"></th> @endcan
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($priceLists as $priceList)
                    <tr class="border-t border-slate-200">
                        <td class="p-3"><a href="{{ route('customers.show', $priceList->customer) }}" class="text-blue-700 hover:underline">{{ $priceList->customer->name }}</a></td>
                        {{-- لو مفيش مشروع، السعر ده لكل مشاريع العميل --}}
                        <td class="p-3">{{ $priceList->project?->name ?? 'كل المشاريع' }}</td>
                        <td class="p-3">{{ $priceList->mixType->name }}</td>
                        <td class="p-3 font-medium">{{ number_format($priceList->price, 2) }} ج</td>
                        @can('edit-data')
                            <td class="p-3"><a href="{{ route('price-lists.edit', $priceList) }}" class="text-blue-700 hover:underline">تعديل</a></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">مفيش أسعار خاصة. كل النقلات بتاخد السعر العام للخلطة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $priceLists->links() }}</div>
@endsection
