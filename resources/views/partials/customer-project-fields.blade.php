{{-- خانتين متكررين في أكتر من فورم: العميل، والمشروع (اختياري، لازم يكون تبع نفس العميل)
     بنستخدمه كده: @include('partials.customer-project-fields', ['customers' => ..., 'customerId' => ..., 'projectId' => ...]) --}}
<div>
    <label for="customer_id" class="mb-1 block text-sm font-medium">العميل</label>
    <select id="customer_id" name="customer_id" required class="w-full rounded border border-slate-300 px-3 py-2">
        <option value="">اختار العميل</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected(old('customer_id', $customerId) == $customer->id)>{{ $customer->name }}</option>
        @endforeach
    </select>
    @include('partials.field-error', ['field' => 'customer_id'])
</div>

<div>
    <label for="project_id" class="mb-1 block text-sm font-medium">المشروع <span class="text-slate-400">(اختياري)</span></label>
    <select id="project_id" name="project_id" class="w-full rounded border border-slate-300 px-3 py-2">
        <option value="">على حساب العميل كله</option>
        {{-- المشاريع متقسّمة تحت اسم كل عميل --}}
        @foreach ($customers as $customer)
            @if ($customer->projects->isNotEmpty())
                <optgroup label="{{ $customer->name }}">
                    @foreach ($customer->projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id', $projectId) == $project->id)>{{ $project->name }}</option>
                    @endforeach
                </optgroup>
            @endif
        @endforeach
    </select>
    @include('partials.field-error', ['field' => 'project_id'])
</div>
