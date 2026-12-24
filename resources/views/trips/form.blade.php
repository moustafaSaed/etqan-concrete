{{-- فورم تسجيل أو تعديل نقلة --}}
{{-- جاية من: TripController::create()، TripController::edit() ← الفورم بيتبعت لـ: TripController::store()، TripController::update()
     وإنت بتختار المشروع والخلطة، الـ JavaScript اللي تحت بيسأل TripController::pricing() عن السعر --}}
@extends('layouts.app')

@section('title', $trip->exists ? 'تعديل نقلة' : 'نقلة جديدة')

@section('content')
    <h1 class="mb-4 text-2xl font-bold">{{ $trip->exists ? 'تعديل النقلة رقم '.$trip->order_number : 'نقلة جديدة' }}</h1>

    {{-- مينفعش نسجّل نقلة من غير مشروع وخلطة وعربية وسواق --}}
    @if ($customers->isEmpty() || $mixTypes->isEmpty() || $trucks->isEmpty() || $drivers->isEmpty())
        <div class="rounded bg-yellow-50 p-4 text-yellow-800">
            <p class="mb-2">قبل ما تسجّل نقلة لازم يكون فيه على الأقل:</p>
            <ul class="list-inside list-disc">
                @if ($customers->isEmpty()) <li><a href="{{ route('projects.create') }}" class="underline">مشروع</a></li> @endif
                @if ($mixTypes->isEmpty()) <li><a href="{{ route('mix-types.create') }}" class="underline">خلطة نشطة</a></li> @endif
                @if ($trucks->isEmpty()) <li><a href="{{ route('trucks.create') }}" class="underline">عربية شغالة</a></li> @endif
                @if ($drivers->isEmpty()) <li><a href="{{ route('drivers.create') }}" class="underline">سواق شغال</a></li> @endif
            </ul>
        </div>
    @else
        <form method="POST" id="trip-form"
              action="{{ $trip->exists ? route('trips.update', $trip) : route('trips.store') }}"
              data-pricing-url="{{ route('trips.pricing') }}"
              class="max-w-2xl space-y-4 rounded-lg bg-white p-6 shadow">
            {{-- csrf = رمز حماية بيأكد إن الفورم جاي من البرنامج نفسه --}}
            @csrf
            {{-- PUT = ده تعديل مش إضافة (المتصفح بيبعت GET و POST بس، فبنقولها لـ Laravel كده) --}}
            @if ($trip->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="order_number" class="mb-1 block text-sm font-medium">رقم الأمر</label>
                    <input id="order_number" name="order_number" type="text" value="{{ old('order_number', $trip->order_number) }}" required
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'order_number'])
                </div>

                <div>
                    <label for="trip_date" class="mb-1 block text-sm font-medium">التاريخ</label>
                    {{-- type="date" بيطلب التاريخ بالشكل 2026-12-13، فبنحوّله بـ format --}}
                    <input id="trip_date" name="trip_date" type="date" value="{{ old('trip_date', $trip->trip_date?->format('Y-m-d')) }}" required
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'trip_date'])
                </div>
            </div>

            <div>
                <label for="project_id" class="mb-1 block text-sm font-medium">المشروع</label>
                <select id="project_id" name="project_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">اختار المشروع</option>
                    {{-- المشاريع متقسّمة تحت اسم كل عميل --}}
                    @foreach ($customers as $customer)
                        <optgroup label="{{ $customer->name }}">
                            @foreach ($customer->projects as $project)
                                <option value="{{ $project->id }}" @selected(old('project_id', $trip->project_id) == $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @include('partials.field-error', ['field' => 'project_id'])
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="mix_type_id" class="mb-1 block text-sm font-medium">الخلطة</label>
                    <select id="mix_type_id" name="mix_type_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار الخلطة</option>
                        @foreach ($mixTypes as $mixType)
                            <option value="{{ $mixType->id }}" @selected(old('mix_type_id', $trip->mix_type_id) == $mixType->id)>{{ $mixType->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'mix_type_id'])
                </div>

                <div>
                    <label for="quantity" class="mb-1 block text-sm font-medium">الكمية (متر مكعب)</label>
                    <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" required
                           value="{{ old('quantity', $trip->quantity) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    @include('partials.field-error', ['field' => 'quantity'])
                </div>
            </div>

            {{-- مربع السعر: الـ JavaScript اللي تحت بيملاه لما تختار المشروع والخلطة --}}
            <div id="price-box" class="rounded bg-slate-50 p-3 text-sm">
                @if ($trip->exists)
                    سعر المتر المحفوظ في النقلة: <strong>{{ number_format($trip->unit_price, 2) }} ج</strong>@if ($trip->price_is_manual) (يدوي)@endif
                    (الإجمالي {{ number_format($trip->total, 2) }} ج)
                @endif
                <p id="price-preview" class="text-slate-600">
                    @unless ($trip->exists) اختار المشروع والخلطة عشان يظهر سعر المتر. @endunless
                </p>
            </div>

            {{-- في التعديل بس: لو اتضاف سعر خاص متأخر وعايز النقلة تاخده --}}
            @if ($trip->exists && ! $trip->price_is_manual)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="reprice" value="1" @checked(old('reprice'))>
                    احسب سعر المتر من جديد بالأسعار الحالية (سيبها فاضية عشان النقلة تفضل على سعرها القديم)
                </label>
            @endif

            {{-- السعر اليدوي: للحالات الاستثنائية بس، زي اتفاق خاص على نقلة واحدة --}}
            <div class="rounded border border-amber-200 bg-amber-50 p-3">
                <label class="flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" id="price_is_manual" name="price_is_manual" value="1"
                           @checked($errors->any() ? old('price_is_manual') : $trip->price_is_manual)>
                    سعر يدوي للنقلة دي (بدل السعر المحسوب من قايمة الأسعار)
                </label>
                <div id="manual-price-fields" class="mt-3">
                    <label for="unit_price" class="mb-1 block text-sm font-medium">سعر المتر اليدوي (جنيه)</label>
                    <input id="unit_price" name="unit_price" type="number" step="0.01" min="0"
                           value="{{ old('unit_price', $trip->price_is_manual ? $trip->unit_price : '') }}"
                           class="w-full rounded border border-slate-300 bg-white px-3 py-2">
                    <p class="mt-1 text-xs text-amber-800">النقلة هتتعلّم في القايمة إن سعرها يدوي.</p>
                    @include('partials.field-error', ['field' => 'unit_price'])
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="truck_id" class="mb-1 block text-sm font-medium">العربية</label>
                    <select id="truck_id" name="truck_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار العربية</option>
                        @foreach ($trucks as $truck)
                            <option value="{{ $truck->id }}" @selected(old('truck_id', $trip->truck_id) == $truck->id)>{{ $truck->label() }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'truck_id'])
                </div>

                <div>
                    <label for="driver_id" class="mb-1 block text-sm font-medium">السواق</label>
                    <select id="driver_id" name="driver_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                        <option value="">اختار السواق</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}" @selected(old('driver_id', $trip->driver_id) == $driver->id)>{{ $driver->name }}</option>
                        @endforeach
                    </select>
                    @include('partials.field-error', ['field' => 'driver_id'])
                </div>
            </div>

            <div>
                <label for="operating_hours" class="mb-1 block text-sm font-medium">ساعات التشغيل <span class="text-slate-400">(اختياري)</span></label>
                <input id="operating_hours" name="operating_hours" type="number" step="0.01" min="0" max="24"
                       value="{{ old('operating_hours', $trip->operating_hours) }}" placeholder="مثلًا 2.5"
                       class="w-full rounded border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">من خروج العربية لحد ما رجعت. بيستخدم في حساب استهلاك السولار في الساعة.</p>
                @include('partials.field-error', ['field' => 'operating_hours'])
            </div>

            <div class="rounded border border-slate-200 p-3">
                <label class="flex items-center gap-2 font-medium">
                    <input type="checkbox" id="has_pump" name="has_pump" value="1" @checked($errors->any() ? old('has_pump') : $trip->has_pump)>
                    فيه مضخة؟
                </label>

                {{-- خانة سعر المضخة بتظهر بس لما تعلّم على "فيه مضخة" --}}
                <div id="pump-fields" class="mt-3">
                    <label for="pump_price" class="mb-1 block text-sm font-medium">سعر المضخة (جنيه)</label>
                    <input id="pump_price" name="pump_price" type="number" step="0.01" min="0"
                           value="{{ old('pump_price', $trip->pump_price) }}"
                           class="w-full rounded border border-slate-300 px-3 py-2">
                    <p id="pump-hint" class="mt-1 text-xs text-slate-500"></p>
                    @include('partials.field-error', ['field' => 'pump_price'])
                </div>
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">ملاحظات <span class="text-slate-400">(اختياري)</span></label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded border border-slate-300 px-3 py-2">{{ old('notes', $trip->notes) }}</textarea>
                @include('partials.field-error', ['field' => 'notes'])
            </div>

            <div class="flex gap-2">
                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">حفظ</button>
                <a href="{{ route('trips.index') }}" class="rounded px-4 py-2 text-slate-600 hover:bg-slate-100">رجوع</a>
            </div>
        </form>

        {{-- JavaScript صغير للفورم ده بس. بيشتغل من غير نت، لأنه بيكلّم البرنامج نفسه مش سيرفر برّه --}}
        <script>
            const form = document.getElementById('trip-form');
            const project = document.getElementById('project_id');
            const mixType = document.getElementById('mix_type_id');
            const quantity = document.getElementById('quantity');
            const hasPump = document.getElementById('has_pump');
            const pumpFields = document.getElementById('pump-fields');
            const pumpPrice = document.getElementById('pump_price');
            const pumpHint = document.getElementById('pump-hint');
            const preview = document.getElementById('price-preview');
            const manualPrice = document.getElementById('price_is_manual');
            const manualFields = document.getElementById('manual-price-fields');
            const unitPrice = document.getElementById('unit_price');

            // آخر رد جالنا من البرنامج (السعر واقتراح المضخة)
            let pricing = {};

            // بيسأل البرنامج: لو اخترت المشروع والخلطة دول، سعر المتر هيبقى كام؟
            async function loadPricing() {
                const params = new URLSearchParams({ project_id: project.value, mix_type_id: mixType.value });
                const response = await fetch(form.dataset.pricingUrl + '?' + params, { headers: { Accept: 'application/json' } });
                pricing = await response.json();
                showPreview();
                suggestPump();
            }

            // بيعرض سعر المتر ومصدره، والإجمالي التقريبي
            function showPreview() {
                if (!pricing.price) {
                    return;
                }
                // الإجمالي هنا للعرض بس. الإجمالي الحقيقي البرنامج بيحسبه بدقة وقت الحفظ
                const total = (parseFloat(quantity.value) || 0) * parseFloat(pricing.price);
                preview.textContent = 'سعر المتر بالأسعار الحالية: ' + pricing.price + ' ج (' + pricing.source + ')'
                    + (quantity.value ? ' — الإجمالي حوالي ' + total.toFixed(2) + ' ج' : '');
            }

            // لو فيه مضخة وخانة السعر فاضية، بنحط آخر سعر مضخة لنفس المشروع، وإنت تعدّله براحتك
            function suggestPump() {
                pumpHint.textContent = pricing.suggested_pump_price
                    ? 'آخر سعر مضخة للمشروع ده: ' + pricing.suggested_pump_price + ' ج'
                    : '';
                if (hasPump.checked && !pumpPrice.value && pricing.suggested_pump_price) {
                    pumpPrice.value = pricing.suggested_pump_price;
                }
            }

            // بيخبّي أو يظهر خانة سعر المضخة على حسب الـ checkbox
            function togglePump() {
                pumpFields.hidden = !hasPump.checked;
                pumpPrice.required = hasPump.checked;
                suggestPump();
            }

            // بيخبّي أو يظهر خانة السعر اليدوي على حسب الـ checkbox
            function toggleManualPrice() {
                manualFields.hidden = !manualPrice.checked;
                unitPrice.required = manualPrice.checked;
            }

            project.addEventListener('change', loadPricing);
            mixType.addEventListener('change', loadPricing);
            quantity.addEventListener('input', showPreview);
            hasPump.addEventListener('change', togglePump);
            manualPrice.addEventListener('change', toggleManualPrice);

            // أول ما الصفحة تفتح: نظبط خانة المضخة، ونجيب السعر لو المشروع متختار جاهز
            togglePump();
            toggleManualPrice();
            if (project.value) {
                loadPricing();
            }
        </script>
    @endif
@endsection
