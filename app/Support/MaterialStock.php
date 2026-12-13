<?php

namespace App\Support;

use App\Enums\StockMovementKind;
use App\Models\Material;
use App\Models\MaterialConsumption;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\Trip;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;

// حسابات المخزن كلها في مكان واحد
//
// القاعدة:
// رصيد الخامة = رصيد أول المدة + المشتريات − استهلاك النقلات ± تسويات الجرد
//
// زي الخزنة بالظبط: الرصيد مش متخزّن، بيتحسب كل مرة من الحركات
// الكميات بـ 3 أرقام بعد العلامة (الطن محتاج دقة الكيلو)
class MaterialStock
{
    // بيسجّل استهلاك الخامات لنقلة = كمية النقلة × وصفة الخلطة
    // بنمسح الاستهلاك القديم للنقلة ونحسبه من جديد من الوصفة الحالية
    // ⚠️ الكنترولر بيناديها بس لما النقلة جديدة أو الكمية/الخلطة اتغيّرت،
    //    عشان تغيير الوصفة بعدين ميأثرش على النقلات القديمة (snapshot)
    public static function recordConsumption(Trip $trip): void
    {
        $trip->consumptions()->delete();

        foreach ($trip->mixType->recipe as $line) {
            $trip->consumptions()->create([
                'material_id' => $line->material_id,
                'quantity' => Money::multiply($trip->quantity, $line->quantity_per_m3, 3),
            ]);
        }
    }

    // لما كمية النقلة بس هي اللي اتعدّلت (نفس الخلطة): بنكبّر أو نصغّر الاستهلاك المحفوظ بنفس النسبة
    // بدل ما نرجع للوصفة الحالية، عشان لو الوصفة اتغيّرت من ساعتها النقلة تفضل على وصفتها القديمة
    // مثال: نقلة 10 م³ استهلكت 3.000 طن، الكمية بقت 10.5 ← 3.000 × 10.5 ÷ 10 = 3.150 طن
    public static function rescaleConsumption(Trip $trip, string $oldQuantity): void
    {
        $old = BigDecimal::of($oldQuantity);
        if ($old->isZero()) {
            return; // مينفعش نقسم على صفر (والكمية أصلًا مبتبقاش صفر)
        }

        foreach ($trip->consumptions as $consumption) {
            // بنقسم الأول بدقة عالية (10 أرقام) وبعدين نقرّب النتيجة النهائية لـ 3 أرقام
            $perM3 = BigDecimal::of($consumption->quantity)->dividedBy($old, 10, RoundingMode::HalfUp);
            $consumption->update(['quantity' => Money::multiply($trip->quantity, (string) $perM3, 3)]);
        }
    }

    // كارت خامة في فترة. $from و $to اختياريين بالشكل "2026-12-31"
    //
    // بيرجّع:
    // - opening: الرصيد أول الفترة
    // - entries: الحركات جوه الفترة (in أو out، والرصيد بعدها)
    // - total_in / total_out: إجمالي الوارد والمنصرف جوه الفترة
    // - purchased / consumed / adjusted: نفس الأرقام متقسّمة حسب النوع (للتقرير)
    // - closing: الرصيد آخر الفترة
    public static function for(Material $material, ?string $from = null, ?string $to = null): array
    {
        $opening = BigDecimal::of($material->opening_stock ?? '0');
        $totalIn = BigDecimal::zero();
        $totalOut = BigDecimal::zero();
        $byKind = [];
        foreach (StockMovementKind::cases() as $kind) {
            $byKind[$kind->value] = BigDecimal::zero();
        }
        $entries = [];

        foreach (self::movements($material) as $movement) {
            $date = $movement['date']->format('Y-m-d');
            $effect = BigDecimal::of($movement['effect']);

            if ($from !== null && $date < $from) {
                $opening = $opening->plus($effect);

                continue;
            }
            if ($to !== null && $date > $to) {
                continue;
            }

            $entries[] = $movement + [
                'in' => $effect->isPositive() ? self::qty($effect) : null,
                'out' => $effect->isNegative() ? self::qty($effect->negated()) : null,
            ];

            if ($effect->isNegative()) {
                $totalOut = $totalOut->plus($effect->negated());
            } else {
                $totalIn = $totalIn->plus($effect);
            }
            // ونجمع كمان حسب نوع الحركة (شرا / تسوية / استهلاك)
            $byKind[$movement['kind']->value] = $byKind[$movement['kind']->value]->plus($effect);
        }

        $balance = $opening;
        foreach ($entries as $i => $entry) {
            $balance = $balance->plus($entry['effect']);
            $entries[$i]['balance'] = self::qty($balance);
        }

        return [
            'opening' => self::qty($opening),
            'entries' => $entries,
            'total_in' => self::qty($totalIn),
            'total_out' => self::qty($totalOut),
            'purchased' => self::qty($byKind[StockMovementKind::Purchase->value]),
            // الاستهلاك أثره سالب، فبنعرضه موجب في التقرير
            'consumed' => self::qty($byKind[StockMovementKind::Consumption->value]->negated()),
            'adjusted' => self::qty($byKind[StockMovementKind::Adjustment->value]),
            'closing' => self::qty($balance),
        ];
    }

    // رصيد كل الخامات دلوقتي: [رقم الخامة => الرصيد]
    // بنقرا كل جدول مرة واحدة بس
    public static function allStock(): array
    {
        $stock = [];
        foreach (Material::select('id', 'opening_stock')->get() as $material) {
            $stock[$material->id] = BigDecimal::of($material->opening_stock);
        }

        foreach (Purchase::select('material_id', 'quantity')->cursor() as $row) {
            $stock[$row->material_id] = $stock[$row->material_id]->plus($row->quantity);
        }
        foreach (MaterialConsumption::select('material_id', 'quantity')->cursor() as $row) {
            $stock[$row->material_id] = $stock[$row->material_id]->minus($row->quantity);
        }
        foreach (StockAdjustment::select('material_id', 'quantity')->cursor() as $row) {
            $stock[$row->material_id] = $stock[$row->material_id]->plus($row->quantity);
        }

        return array_map(fn (BigDecimal $qty) => self::qty($qty), $stock);
    }

    // الخامات الشغالة اللي رصيدها وصل لحد الطلب أو نزل تحته (أو تحت الصفر)
    // بترجّع [['material' => ..., 'stock' => ...], ...]
    public static function lowStock(): array
    {
        $stock = self::allStock();
        $low = [];
        foreach (Material::active()->orderBy('name')->get() as $material) {
            $current = BigDecimal::of($stock[$material->id]);
            // وصل لحد الطلب أو نزل تحته، أو بالسالب (حتى لو مفيش حد طلب)
            $reachedLimit = $material->reorder_level !== null && $current->isLessThanOrEqualTo($material->reorder_level);
            if ($reachedLimit || $current->isNegative()) {
                $low[] = ['material' => $material, 'stock' => $stock[$material->id]];
            }
        }

        return $low;
    }

    // كمية بـ 3 أرقام بعد العلامة دايمًا: "12.500"
    public static function qty(BigDecimal $quantity): string
    {
        return (string) $quantity->toScale(3, RoundingMode::HalfUp);
    }

    // كل حركات خامة واحدة مترتبة بالتاريخ
    private static function movements(Material $material): array
    {
        $movements = [];

        // 1) المشتريات: وارد
        foreach (Purchase::with('supplier')->where('material_id', $material->id)->get() as $purchase) {
            $movements[] = [
                'date' => $purchase->purchase_date,
                'kind' => StockMovementKind::Purchase,
                'model' => $purchase,
                'description' => $purchase->supplier->name.($purchase->reference ? " (فاتورة {$purchase->reference})" : ''),
                'effect' => (string) BigDecimal::of($purchase->quantity),
            ];
        }

        // 2) التسويات: + أو −
        foreach (StockAdjustment::where('material_id', $material->id)->get() as $adjustment) {
            $movements[] = [
                'date' => $adjustment->adjustment_date,
                'kind' => StockMovementKind::Adjustment,
                'model' => $adjustment,
                'description' => $adjustment->reason,
                'effect' => (string) BigDecimal::of($adjustment->quantity),
            ];
        }

        // 3) الاستهلاك: سطر واحد لكل يوم (مجموع نقلات اليوم) بدل سطر لكل نقلة، عشان الكارت ميطولش
        $byDay = [];
        $rows = MaterialConsumption::query()
            ->join('trips', 'trips.id', '=', 'material_consumptions.trip_id')
            ->where('material_consumptions.material_id', $material->id)
            ->select('material_consumptions.quantity', 'trips.trip_date')
            ->cursor();
        foreach ($rows as $row) {
            $day = substr($row->trip_date, 0, 10); // "2026-12-31 00:00:00" ← "2026-12-31"
            $byDay[$day]['qty'] = ($byDay[$day]['qty'] ?? BigDecimal::zero())->plus($row->quantity);
            $byDay[$day]['count'] = ($byDay[$day]['count'] ?? 0) + 1;
        }
        foreach ($byDay as $day => $info) {
            $movements[] = [
                'date' => Carbon::parse($day),
                'kind' => StockMovementKind::Consumption,
                'model' => null, // مالهاش صف واحد نعدّله: دي مجموع نقلات اليوم
                'description' => "{$info['count']} نقلة",
                'effect' => (string) $info['qty']->negated(),
            ];
        }

        // الترتيب: بالتاريخ، وفي نفس اليوم بنوع الحركة، وبعدين بالأقدم تسجيلًا
        usort($movements, fn ($a, $b) => [$a['date']->format('Y-m-d'), $a['kind']->sortOrder(), $a['model']?->id ?? 0]
            <=> [$b['date']->format('Y-m-d'), $b['kind']->sortOrder(), $b['model']?->id ?? 0]);

        return $movements;
    }
}
