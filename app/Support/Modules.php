<?php

namespace App\Support;

// بيقرا قايمة الموديولات من config/modules.php ويجاوب على أسئلة الباقي:
// - routes/web.php و middleware (EnsureModule): الموديول ده مفتوح؟ وروابطه فين؟
// - القايمة الجانبية (partials/sidebar): أعرض أنهي روابط؟
// - CashLedger و SupplierStatement: أنهي جداول بتأثر على الخزنة والموردين؟
// - المزامنة: أبعت أنهي جداول؟
class Modules
{
    // كل الموديولات: ['sales' => [...], 'cash' => [...], ...]
    public static function all(): array
    {
        return config('modules.list');
    }

    // الموديول مفتوح؟ في الـ Blade بتتكتب: @module('payroll') ... @endmodule
    public static function enabled(string $key): bool
    {
        $module = self::all()[$key] ?? null;
        // مش موجود في القايمة = اتشال من الكود خالص، فبنعتبره مقفول والشاشات اللي بتسأل عليه تخبّي جزئه
        if ($module === null) {
            return false;
        }

        // الأساسي (core) مينفعش يتقفل، لأن الباقي مبني عليه
        return $module['core'] || ! in_array($key, config('modules.disabled'), true);
    }

    // القايمة الجانبية: [اسم المجموعة => [اسم الـ route => الكلام]] من الموديولات المفتوحة بس
    // أكتر من موديول ممكن يحطوا روابط في نفس المجموعة (زي "التقارير")
    public static function menu(): array
    {
        // بنبدأ بالترتيب المكتوب في config، وأي مجموعة جديدة مش مكتوبة هناك بتيجي في الآخر
        $menu = array_fill_keys(config('modules.menu_order'), []);
        foreach (self::all() as $key => $module) {
            if (self::enabled($key)) {
                foreach ($module['menu'] as $group => $links) {
                    $menu[$group] = ($menu[$group] ?? []) + $links;
                }
            }
        }

        return array_filter($menu); // المجموعة الفاضية متظهرش
    }

    // المصادر اللي بتأثر على حساب: 'cash_sources' للخزنة، 'supplier_sources' للموردين
    // ⚠️ بناخدها من كل الموديولات حتى المقفولة: لو المرتبات اتقفلت، الفلوس اللي خرجت زمان لسه خارجة من الخزنة
    public static function sources(string $type): array
    {
        return array_map(fn (string $class) => new $class, self::collect($type));
    }

    // كل الجداول اللي بتتبعت للسيرفر المركزي (برضه من كل الموديولات، عشان البيانات القديمة متتمسحش من هناك)
    public static function syncTables(): array
    {
        return self::collect('sync_tables');
    }

    // بيجمّع قايمة معيّنة من كل الموديولات في قايمة واحدة
    private static function collect(string $field): array
    {
        return array_merge(...array_values(array_column(self::all(), $field)));
    }
}
