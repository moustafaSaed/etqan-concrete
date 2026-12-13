<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

// عمليات حسابية صغيرة على الفلوس والكميات، من غير float
// (نفس فكرة TripPricing::total بس عامة، بنستخدمها في الشرا والجاز والمرتبات)
class Money
{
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
}
