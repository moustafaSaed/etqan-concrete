<?php

// إعدادات إتقان الخاصة بينا (المزامنة ووضع التشغيل)
// القيم بتيجي من ملف .env، وده بيخلّي نفس الكود يشتغل على جهاز المحطة وعلى السيرفر من غير تعديل
return [

    // plant = جهاز المحطة (الافتراضي)، central = السيرفر المركزي اللي عليه لوحة المالك
    'mode' => env('ETQAN_MODE', 'plant'),

    // ===== إعدادات جهاز المحطة =====

    // عنوان السيرفر المركزي. لو فاضي يبقى المزامنة مقفولة (المحطة شغالة لوحدها عادي)
    'sync_url' => env('ETQAN_SYNC_URL'),

    // مفتاح المحطة اللي طلع من أمر etqan:plant-create على السيرفر
    'sync_token' => env('ETQAN_SYNC_TOKEN'),

    // كام سطر نبعتهم في الطلب الواحد. رقم صغير = طلبات أكتر بس كل طلب أخف لو النت ضعيف
    'sync_batch' => (int) env('ETQAN_SYNC_BATCH', 200),

    // أقصى وقت نستنى فيه رد السيرفر (بالثواني) قبل ما نعتبر النت مقطوع
    'sync_timeout' => (int) env('ETQAN_SYNC_TIMEOUT', 30),

    // ===== الجداول اللي بتتبعت للسيرفر =====
    // جداول الشغل بس. المستخدمين (فيهم كلمات السر) والـ sessions والكاش مش بيتبعتوا
    // ⚠️ أي جدول جديد عايزينه يوصل للوحة المالك لازم يتضاف هنا
    'sync_tables' => [
        // المبيعات
        'mix_types', 'customers', 'projects', 'price_lists', 'trucks', 'drivers',
        'trips', 'invoices', 'payments', 'account_adjustments',
        // الخزنة والمصروفات
        'cash_accounts', 'expense_categories', 'expenses', 'cash_transactions', 'cash_transfers',
        // الخامات والموردين
        'materials', 'suppliers', 'purchases', 'supplier_payments', 'mix_materials',
        'material_consumptions', 'stock_adjustments',
        // الأسطول
        'fuel_fills',
        // المرتبات
        'employees', 'payroll_entries', 'payroll_runs', 'payroll_lines',
    ],
];
