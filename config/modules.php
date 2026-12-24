<?php

use App\Support\Ledger\Cash;
use App\Support\Ledger\Supplier;

// قايمة موديولات البرنامج. كل موديول مكتوب هنا كله في حتة واحدة: اسمه، وروابطه، وجداوله، وبيأثر على إيه
//
// - تقفل موديول: اكتب اسمه في ETQAN_MODULES_OFF في .env (مثال: ETQAN_MODULES_OFF=payroll,fleet)
//   شاشاته بتختفي، وبياناته وأرقام الخزنة بتفضل زي ما هي
// - تضيف أو تشيل موديول من الكود: الخطوات في docs/architecture.md
//
// اللي بيقرا الملف ده: App\Support\Modules
return [

    // الموديولات المقفولة على الجهاز ده: "payroll,fleet" ← ['payroll', 'fleet']
    'disabled' => array_filter(array_map('trim', explode(',', (string) env('ETQAN_MODULES_OFF', '')))),

    // ترتيب المجموعات في القايمة الجانبية
    'menu_order' => ['المبيعات', 'الخزنة', 'الخامات', 'الأسطول', 'المرتبات', 'التقارير', 'النظام'],

    // معنى الخانات في كل موديول:
    // - name: اسمه بالعربي
    // - core: true = أساسي ومينفعش يتقفل، لأن الباقي مبني عليه
    // - menu: روابطه في القايمة الجانبية [المجموعة => [اسم الـ route => الكلام]]
    // - cash_sources: الجداول اللي بتدخّل أو تخرّج فلوس من الخزنة (كلاسات في app/Support/Ledger/Cash)
    // - supplier_sources: الجداول اللي بتأثر على حساب المورد (كلاسات في app/Support/Ledger/Supplier)
    // - sync_tables: جداوله اللي بتتبعت للسيرفر المركزي
    // وروابطه (الـ routes) في routes/modules/{المفتاح}.php
    'list' => [

        'sales' => [
            'name' => 'المبيعات',
            'core' => true,
            'menu' => [
                'المبيعات' => [
                    'trips.index' => 'النقلات',
                    'invoices.index' => 'الفواتير',
                    'payments.index' => 'المدفوعات',
                    'adjustments.index' => 'التعديلات',
                    'customers.index' => 'العملاء',
                    'projects.index' => 'المشاريع',
                    'price-lists.index' => 'الأسعار الخاصة',
                    'mix-types.index' => 'الخلطات',
                ],
                // العربيات والسواقين هنا مش في الأسطول، لأن كل نقلة لازم ليها عربية وسواق حتى لو الأسطول مقفول
                'الأسطول' => ['trucks.index' => 'العربيات', 'drivers.index' => 'السواقين'],
                'التقارير' => ['reports.debts' => 'مديونيات العملاء'],
            ],
            'cash_sources' => [Cash\CustomerPaymentSource::class],
            'supplier_sources' => [],
            'sync_tables' => [
                'mix_types', 'customers', 'projects', 'price_lists', 'trucks', 'drivers',
                'trips', 'invoices', 'payments', 'account_adjustments',
            ],
        ],

        'cash' => [
            'name' => 'الخزنة والمصروفات',
            'core' => true,
            'menu' => [
                'الخزنة' => [
                    'reports.cash-daily' => 'الخزنة اليومي',
                    'cash-accounts.index' => 'الخزن',
                    'cash-transactions.index' => 'وارد ومنصرف',
                    'cash-transfers.index' => 'التحويلات',
                    'expenses.index' => 'المصروفات',
                    'expense-categories.index' => 'بنود المصروفات',
                ],
            ],
            'cash_sources' => [
                Cash\ExpenseSource::class,
                Cash\ManualTransactionSource::class,
                Cash\TransferInSource::class,
                Cash\TransferOutSource::class,
            ],
            'supplier_sources' => [],
            'sync_tables' => ['cash_accounts', 'expense_categories', 'expenses', 'cash_transactions', 'cash_transfers'],
        ],

        'materials' => [
            'name' => 'الخامات والموردين',
            'core' => false,
            'menu' => [
                'الخامات' => [
                    'purchases.index' => 'المشتريات',
                    'supplier-payments.index' => 'دفعات الموردين',
                    'suppliers.index' => 'الموردين',
                    'materials.index' => 'الخامات',
                    'stock-adjustments.index' => 'تسويات الجرد',
                ],
                'التقارير' => ['reports.supplier-debts' => 'مديونيات الموردين', 'reports.stock' => 'المخزن'],
            ],
            'cash_sources' => [Cash\SupplierPaymentSource::class],
            'supplier_sources' => [Supplier\PurchaseSource::class, Supplier\PaymentSource::class],
            'sync_tables' => [
                'materials', 'suppliers', 'purchases', 'supplier_payments',
                'mix_materials', 'material_consumptions', 'stock_adjustments',
            ],
        ],

        'fleet' => [
            'name' => 'الأسطول والسولار',
            'core' => false,
            'menu' => [
                'الأسطول' => ['fuel-fills.index' => 'السولار'],
                'التقارير' => ['reports.fleet' => 'الأسطول'],
            ],
            'cash_sources' => [Cash\FuelSource::class],
            'supplier_sources' => [Supplier\FuelSource::class],
            'sync_tables' => ['fuel_fills'],
        ],

        'payroll' => [
            'name' => 'المرتبات',
            'core' => false,
            'menu' => [
                'المرتبات' => [
                    'payroll-runs.index' => 'مسيرات المرتبات',
                    'payroll-entries.index' => 'حركات المرتبات',
                    'employees.index' => 'الموظفين',
                ],
            ],
            'cash_sources' => [Cash\EmployeeAdvanceSource::class, Cash\PayrollRunSource::class],
            'supplier_sources' => [],
            'sync_tables' => ['employees', 'payroll_entries', 'payroll_runs', 'payroll_lines'],
        ],

        'sync' => [
            'name' => 'المزامنة مع السيرفر',
            'core' => false,
            'menu' => ['النظام' => ['sync.index' => 'المزامنة']],
            'cash_sources' => [],
            'supplier_sources' => [],
            'sync_tables' => [],
        ],
    ],
];
