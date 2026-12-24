{{-- فورم إضافة أو تعديل سعر خاص --}}
{{-- جاية من: PriceListController::create()، PriceListController::edit() ← الفورم بيتبعت لـ: PriceListController::store()، PriceListController::destroy()، PriceListController::update() --}}
@extends('layouts.app')

@section('title', $priceList->exists ? 'تعديل سعر خاص' : 'سعر خاص جديد')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $priceList->exists ? 'تعديل سعر خاص' : 'سعر خاص جديد' }}</h1>

    @if ($customers->isEmpty() || $mixTypes->isEmpty())
        <p class="rounded bg-yellow-50 p-4 text-yellow-800">
            لازم يكون فيه عميل واحد وخلطة واحدة على الأقل قبل ما تضيف سعر خاص.
        </p>
    @else
        <form method="POST"
              action="{{ $priceList->exists ? route('price-lists.update', $priceList) : route('price-lists.store') }}"
              class="max-w-lg space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($priceList->exists) @method('PUT') @endif

            <div>
                <label for="customer_id" class="mb-1 block text-sm font-medium">العميل</label>
                <select id="customer_id" name="customer_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">اختار العميل</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id', $priceList->customer_id) == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'customer_id'])
            </div>

            <div>
                <label for="project_id" class="mb-1 block text-sm font-medium">المشروع <span class="text-slate-400">(اختياري)</span></label>
                <select id="project_id" name="project_id" class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">كل مشاريع العميل</option>
                    {{-- optgroup = عنوان رمادي فوق مشاريع كل عميل، عشان نعرف المشروع تبع مين --}}
                    @foreach ($customers as $customer)
                        @if ($customer->projects->isNotEmpty())
                            <optgroup label="{{ $customer->name }}">
                                @foreach ($customer->projects as $project)
                                    <option value="{{ $project->id }}" @selected(old('project_id', $priceList->project_id) == $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">سيبه "كل مشاريع العميل" لو السعر ده للعميل في أي مشروع. لو اخترت مشروع، لازم يكون تبع نفس العميل.</p>
                @include('partials.field-error', ['field' => 'project_id'])
            </div>

            <div>
                <label for="mix_type_id" class="mb-1 block text-sm font-medium">الخلطة</label>
                <select id="mix_type_id" name="mix_type_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">اختار الخلطة</option>
                    @foreach ($mixTypes as $mixType)
                        <option value="{{ $mixType->id }}" @selected(old('mix_type_id', $priceList->mix_type_id) == $mixType->id)>
                            {{ $mixType->name }} (السعر العام {{ number_format($mixType->default_price, 2) }})
                        </option>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'mix_type_id'])
            </div>

            <div>
                <label for="price" class="mb-1 block text-sm font-medium">سعر المتر (جنيه)</label>
                <input id="price" name="price" type="number" step="0.01" min="0" required
                       value="{{ old('price', $priceList->price) }}"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                @include('partials.field-error', ['field' => 'price'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('price-lists.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>

        {{-- زرار المسح في فورم لوحده (لازم يكون DELETE)، وبيظهر في التعديل بس --}}
        @if ($priceList->exists)
            <form method="POST" action="{{ route('price-lists.destroy', $priceList) }}" class="mt-4 max-w-lg"
                  onsubmit="return confirm('متأكد إنك عايز تمسح السعر ده؟ النقلات القديمة مش هتتأثر.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded px-4 py-2 text-red-700 hover:bg-red-50">مسح السعر الخاص ده</button>
            </form>
        @endif
    @endif
@endsection
