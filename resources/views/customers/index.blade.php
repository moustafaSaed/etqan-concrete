{{-- قايمة العملاء مع البحث --}}
{{-- جاية من: CustomerController::index() --}}
@extends('layouts.app')

@section('title', 'العملاء')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold">العملاء</h1>
        {{-- زرار الإضافة لمدخل البيانات بس، والمالك مش بيشوفه --}}
        @can('edit-data')
            <a href="{{ route('customers.create') }}" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">+ عميل جديد</a>
        @endcan
    </div>

    {{-- فورم البحث بـ GET، فالكلمة بتظهر في الرابط (?q=...) --}}
    <form method="GET" class="mb-4 flex gap-2">
        <input name="q" value="{{ $search }}" placeholder="دوّر بالاسم أو التليفون"
               class="w-full max-w-sm rounded border border-slate-300 bg-white px-3 py-2">
        <button class="rounded bg-slate-200 px-4 py-2 hover:bg-slate-300">بحث</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow">
        <table class="w-full text-right">
            <thead class="bg-slate-50 text-sm text-slate-500">
                <tr>
                    <th class="p-3">الاسم</th>
                    <th class="p-3">التليفون</th>
                    <th class="p-3">العنوان</th>
                    <th class="p-3">عدد المشاريع</th>
                </tr>
            </thead>
            <tbody>
                {{-- سطر لكل صف، ولو القايمة فاضية بيظهر الكلام اللي تحت @empty --}}
                @forelse ($customers as $customer)
                    <tr class="border-t border-slate-200">
                        <td class="p-3"><a href="{{ route('customers.show', $customer) }}" class="font-medium text-blue-700 hover:underline">{{ $customer->name }}</a></td>
                        {{-- dir="ltr" عشان رقم التليفون يتكتب صح وسط الكلام العربي --}}
                        <td class="p-3" dir="ltr">{{ $customer->phone }}</td>
                        <td class="p-3">{{ $customer->address }}</td>
                        {{-- projects_count جاي من withCount في الكنترولر --}}
                        <td class="p-3">{{ $customer->projects_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">مفيش عملاء{{ $search !== '' ? ' بالاسم ده' : ' لسه' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- أزرار الصفحات (السابق / التالي) لو العملاء أكتر من 25 --}}
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
