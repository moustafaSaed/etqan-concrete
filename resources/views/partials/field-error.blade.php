{{-- رسالة الغلط تحت أي خانة. بنستخدمه كده: @include('partials.field-error', ['field' => 'name']) --}}
@error($field)
    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
@enderror
