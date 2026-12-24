<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Builder;

// عمليات حسابية صغيرة على الفلوس والكميات، من غير float
// (نفس فكرة TripPricing::total بس عامة، بنستخدمها في الشرا والجاز والمرتبات)
class Money
{
    // بيكتب أي مبلغ برقمين بعد العلامة دايمًا: صفر بيبقى "0.00" مش "0"
    public static function format(BigDecimal $amount): string
    {
        return (string) $amount->toScale(2);
    }

    // ضرب رقمين وتقريب النتيجة لعدد أرقام معيّن بعد العلامة (افتراضي قرشين)
    // مثال: 2.5 طن × 1234.55 = 3086.375 ← 3086.38
    public static function multiply(string $a, string $b, int $scale = 2): string
    {
        return (string) BigDecimal::of($a)->multipliedBy($b)->toScale($scale, RoundingMode::HalfUp);
    }

    // جمع قايمة أرقام: Money::sum(['1.10', '2.20']) = "3.30"
    public static function sum(iterable $amounts, int $scale = 2): string
    {
        $total = BigDecimal::zero();
        foreach ($amounts as $amount) {
            $total = $total->plus($amount ?? '0');
        }

        return (string) $total->toScale($scale, RoundingMode::HalfUp);
    }

    // قسمة رقمين وتقريب النتيجة. لو المقسوم عليه صفر بترجّع null (مفيش نتيجة)
    // مثال: Money::divide('100', '3') = "33.33"
    public static function divide(string $a, string $b, int $scale = 2): ?string
    {
        if (BigDecimal::of($b)->isZero()) {
            return null;
        }

        return (string) BigDecimal::of($a)->dividedBy($b, $scale, RoundingMode::HalfUp);
    }

    // true لو الرقم أقل من صفر. بنستخدمه في الشاشات عشان نلوّن بالأحمر
    public static function isNegative(string $amount): bool
    {
        return BigDecimal::of($amount)->isNegative();
    }

    // مجموع عمود من قاعدة البيانات، متقسّم حسب عمود تاني: [رقم الخامة => المجموع]
    // ليه مش SUM عادي؟ SQLite بيخزّن 1.10 ككسر تقريبي، وجمع آلاف الكسور بيغلط في القروش
    // فبنحوّل كل رقم لعدد صحيح الأول (1.10 جنيه ← 110 قرش)، نجمع الصحيح، وفي الآخر نرجّع العلامة العشرية
    // ليه مش بنجمع في PHP زي باقي الحتت؟ عشان الجداول الكبيرة (استهلاك كل نقلة) كانت بتاخد ثواني
    // ⚠️ $groupBy و $column أسماء أعمدة بنكتبها إحنا في الكود، متبعتش هنا كلام جاي من المستخدم
    public static function sumGrouped(Builder $query, string $groupBy, string $column, int $scale = 2): array
    {
        $factor = 10 ** $scale; // رقمين ← 100، تلاتة ← 1000

        return $query->toBase()
            ->selectRaw("{$groupBy} as group_key, SUM(CAST(ROUND({$column} * {$factor}) AS SIGNED INTEGER)) as total")
            ->groupByRaw($groupBy)
            ->pluck('total', 'group_key')
            ->map(fn ($total) => (string) BigDecimal::ofUnscaledValue((int) $total, $scale))
            ->all();
    }
}
