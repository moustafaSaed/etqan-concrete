{{-- فورم إضافة أو تعديل مشروع --}}
{{-- جاية من: ProjectController::create()، ProjectController::edit() ← الفورم بيتبعت لـ: ProjectController::store()، ProjectController::update() --}}
@extends('layouts.app')

@section('title', $project->exists ? 'تعديل مشروع' : 'مشروع جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $project->exists ? 'تعديل مشروع '.$project->name : 'مشروع جديد' }}</h1>

    {{-- لازم يكون فيه عميل الأول قبل ما نضيف مشروع --}}
    @if ($customers->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">
            لازم تضيف عميل الأول. <a href="{{ route('customers.create') }}" class="font-medium underline">إضافة عميل</a>
        </p>
    @else
        <form method="POST"
              action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($project->exists) @method('PUT') @endif

            <div>
                <label for="customer_id" class="mb-1 block text-sm font-medium">العميل</label>
                <select id="customer_id" name="customer_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">اختار العميل</option>
                    @foreach ($customers as $customer)
                        {{-- @selected بيختار العميل ده لو رقمه هو رقم عميل المشروع --}}
                        <option value="{{ $customer->id }}" @selected(old('customer_id', $project->customer_id) == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'customer_id'])
            </div>

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">اسم المشروع</label>
                <input id="name" name="name" type="text" value="{{ old('name', $project->name) }}" required
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'name'])
            </div>

            <div>
                <label for="location" class="mb-1 block text-sm font-medium">الموقع <span class="text-slate-400">(اختياري)</span></label>
                <input id="location" name="location" type="text" value="{{ old('location', $project->location) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'location'])
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="3" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $project->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ $project->customer_id ? route('customers.show', $project->customer_id) : route('projects.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>
    @endif
@endsection
