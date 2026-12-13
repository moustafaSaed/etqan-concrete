<?php

// رسايل الأخطاء بالعربي لما البيانات اللي اتكتبت في فورم تبقى غلط
// :attribute بيتبدّل باسم الخانة (من القايمة اللي تحت)، و :max و :min بالرقم
// حطينا القواعد اللي بنستخدمها بس. لو استخدمنا قاعدة جديدة نضيف رسالتها هنا
return [
    'required' => 'خانة :attribute مطلوبة.',
    'string' => 'خانة :attribute لازم تكون كلام.',
    'numeric' => 'خانة :attribute لازم تكون رقم.',
    'integer' => 'خانة :attribute لازم تكون رقم صحيح.',
    'boolean' => 'خانة :attribute لازم تكون آه أو لأ.',
    'unique' => ':attribute ده موجود قبل كده.',
    'exists' => ':attribute ده مش موجود.',
    'date' => 'خانة :attribute لازم تكون تاريخ صحيح.',
    'required_if' => 'خانة :attribute مطلوبة.',
    // بنستخدمها للفلوس بس (decimal:0,2)، فالرسالة مكتوبة على كده
    'decimal' => 'خانة :attribute متاخدش أكتر من رقمين بعد العلامة (القروش).',
    'max' => [
        'string' => 'خانة :attribute متزيدش عن :max حرف.',
        'numeric' => 'خانة :attribute متزيدش عن :max.',
        'integer' => 'خانة :attribute لازم تكون رقم صحيح.',
    ],
    'min' => [
        'numeric' => 'خانة :attribute متقلّش عن :min.',
        'integer' => 'خانة :attribute لازم تكون رقم صحيح.',
    ],

    // الأسماء العربي للخانات، عشان الرسالة تبقى "خانة الاسم مطلوبة" مش "The name field..."
    'attributes' => [
        'name' => 'الاسم',
        'default_price' => 'السعر العام للمتر',
        'is_active' => 'نشط',
        'phone' => 'التليفون',
        'address' => 'العنوان',
        'notes' => 'الملاحظات',
        'customer_id' => 'العميل',
        'location' => 'الموقع',
        'project_id' => 'المشروع',
        'mix_type_id' => 'الخلطة',
        'price' => 'سعر المتر',
        'plate_number' => 'رقم اللوحة',
        'code' => 'الكود',
        'order_number' => 'رقم الأمر',
        'trip_date' => 'التاريخ',
        'quantity' => 'الكمية',
        'truck_id' => 'العربية',
        'driver_id' => 'السواق',
        'has_pump' => 'فيه مضخة',
        'pump_price' => 'سعر المضخة',
        'unit_price' => 'سعر المتر اليدوي',
        'price_is_manual' => 'سعر يدوي',
    ],
];
