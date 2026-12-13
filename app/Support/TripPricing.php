<?php

namespace App\Support;

use App\Enums\PriceSource;
use App\Models\MixType;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Trip;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

// كل حسابات فلوس النقلة في مكان واحد، عشان نختبرها بسهولة ومتتكررش في كذا حتة
class TripPricing
{
    // سعر المتر لخلطة في مشروع، بالترتيب:
    // 1) سعر خاص بالمشروع  2) سعر خاص بالعميل  3) السعر العام للخلطة
    // بيرجّع السعر (نص زي "1450.00") ومصدره
    public static function unitPrice(Project $project, MixType $mixType): array
    {
        // 1) فيه سعر للمشروع ده بالذات؟
        $projectPrice = PriceList::query()
            ->where('mix_type_id', $mixType->id)
            ->where('project_id', $project->id)
            ->first()?->price; // ?-> = لو مفيش صف، النتيجة null من غير error

        if ($projectPrice !== null) {
            return ['price' => $projectPrice, 'source' => PriceSource::Project];
        }

        // 2) فيه سعر للعميل كله؟ (project_id فاضي)
        $customerPrice = PriceList::query()
            ->where('mix_type_id', $mixType->id)
            ->where('customer_id', $project->customer_id)
            ->whereNull('project_id')
            ->first()?->price;

        if ($customerPrice !== null) {
            return ['price' => $customerPrice, 'source' => PriceSource::Customer];
        }

        // 3) مفيش أسعار خاصة: السعر العام للخلطة
        // (الأسعار كلها بترجع نص زي "1450.00" بسبب decimal:2 اللي في الموديلات)
        return ['price' => $mixType->default_price, 'source' => PriceSource::Default];
    }

    // إجمالي الخرسانة = الكمية × سعر المتر، مقرّب لأقرب قرش
    // بنستخدم BigDecimal (مكتبة brick/math اللي جاية مع Laravel أصلًا) بدل الضرب العادي،
    // لأن الضرب العادي في PHP بيحوّل الأرقام لـ float وممكن يطلّع 0.01 غلط
    // مثال: 2.25 متر × 1.50 = 3.375 بالظبط ← بنقرّبها 3.38 (HALF_UP = النص بيتقرّب لفوق)
    public static function total(string $quantity, string $unitPrice): string
    {
        return (string) BigDecimal::of($quantity)
            ->multipliedBy($unitPrice)
            ->toScale(2, RoundingMode::HalfUp);
    }

    // اقتراح سعر المضخة: آخر سعر مضخة اتسجّل لنفس المشروع (أو null لو مفيش)
    // "آخر" = أحدث تاريخ نقلة، ولو نفس اليوم ناخد آخر واحدة اتسجّلت
    public static function suggestedPumpPrice(Project $project): ?string
    {
        return Trip::query()
            ->where('project_id', $project->id)
            ->where('has_pump', true)
            ->orderByDesc('trip_date')
            ->orderByDesc('id')
            ->first()?->pump_price;
    }
}
