{{-- فورم إضافة أو تعديل موظف --}}
{{-- جاية من: EmployeeController::create()، EmployeeController::edit() ← الفورم بيتبعت لـ: EmployeeController::store()، EmployeeController::update() --}}
@extends('layouts.app')

@section('title', $employee->exists ? 'تعديل موظف' : 'موظف جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $employee->exists ? 'تعديل '.$employee->name : 'موظف جديد' }}</h1>

    <form method="POST"
          action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}"
          class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
        {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
        @csrf
        {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
        @if ($employee->exists) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="mb-1 block text-sm font-medium">الاسم</label>
                <input id="name" name="name" type="text" required value="{{ old('name', $employee->name) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'name'])
            </div>
            <div>
                <label for="job_title" class="mb-1 block text-sm font-medium">الوظيفة <span class="text-slate-400">(اختياري)</span></label>
                <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $employee->job_title) }}" placeholder="سواق، عامل خلاطة، محاسب..."
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'job_title'])
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium">التليفون <span class="text-slate-400">(اختياري)</span></label>
                <input id="phone" name="phone" type="text" dir="ltr" value="{{ old('phone', $employee->phone) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2 text-right">
                @include('partials.field-error', ['field' => 'phone'])
            </div>
            <div>
                <label for="hire_date" class="mb-1 block text-sm font-medium">تاريخ التعيين <span class="text-slate-400">(اختياري)</span></label>
                <input id="hire_date" name="hire_date" type="date" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'hire_date'])
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="monthly_salary" class="mb-1 block text-sm font-medium">المرتب الشهري (جنيه)</label>
                <input id="monthly_salary" name="monthly_salary" type="number" step="0.01" min="0" required
                       value="{{ old('monthly_salary', $employee->monthly_salary) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">يوم الغياب = المرتب ÷ 30</p>
                @include('partials.field-error', ['field' => 'monthly_salary'])
            </div>
            <div>
                <label for="overtime_hour_rate" class="mb-1 block text-sm font-medium">سعر ساعة الإضافي (جنيه)</label>
                <input id="overtime_hour_rate" name="overtime_hour_rate" type="number" step="0.01" min="0" required
                       value="{{ old('overtime_hour_rate', $employee->overtime_hour_rate) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'overtime_hour_rate'])
            </div>
        </div>

        <div>
            <label for="driver_id" class="mb-1 block text-sm font-medium">سواق في النقلات؟ <span class="text-slate-400">(اختياري)</span></label>
            <select id="driver_id" name="driver_id" class="w-full rounded border border-slate-300 px-3 py-2">
                <option value="">— مش سواق —</option>
                @foreach ($drivers as $driver)
                    <option value="{{ $driver->id }}" @selected(old('driver_id', $employee->driver_id) == $driver->id)>{{ $driver->name }}</option>
                @endforeach
            </select>
            @include('partials.field-error', ['field' => 'driver_id'])
        </div>

        <div>
            <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $employee->notes) }}</textarea>
            @include('partials.field-error', ['field' => 'notes'])
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $employee->is_active)>
            شغال (بيدخل في المسير)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
            <a href="{{ route('employees.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
        </div>
    </form>
@endsection
