<?php

namespace App\Support;

use App\Enums\MovementKind;
use App\Models\AccountAdjustment;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Trip;
use Brick\Math\BigDecimal;

// حسابات المديونية وكشف الحساب، كلها في مكان واحد
//
// القاعدة:
// المديونية = النقلات + المضخات + التعديلات الموجبة − المدفوعات − التعديلات السالبة
//
// كل حركة ليها "أثر" (effect) بالإشارة:
// موجب = بيزوّد اللي على العميل، سالب = بيقلّله
// والمديونية ببساطة = مجموع آثار كل الحركات
class AccountStatement
{
    // كشف حساب عميل (أو مشروع واحد من مشاريعه) في فترة
    // $from و $to اختياريين بالشكل "2026-12-31"
    //
    // بيرجّع:
    // - opening: الرصيد قبل أول الفترة (اللي فات)
    // - entries: الحركات اللي جوه الفترة بالترتيب، ومع كل حركة الرصيد بعدها
    // - total_debit / total_credit: مجموع اللي زوّد واللي قلّل جوه الفترة
    // - closing: الرصيد في آخر الفترة
    public static function for(Customer $customer, ?Project $project = null, ?string $from = null, ?string $to = null): array
    {
        $opening = BigDecimal::zero();
        $totalDebit = BigDecimal::zero();
        $totalCredit = BigDecimal::zero();
        $entries = [];

        foreach (self::movements($customer, $project) as $movement) {
            $date = $movement['date']->format('Y-m-d'); // نقارن التواريخ كنص "2026-12-31"
            $effect = BigDecimal::of($movement['effect']);

            // حركة قبل الفترة: بتدخل في الرصيد اللي فات بس، ومتظهرش في الكشف
            if ($from !== null && $date < $from) {
                $opening = $opening->plus($effect);

                continue;
            }

            // حركة بعد الفترة: متدخلش خالص
            if ($to !== null && $date > $to) {
                continue;
            }

            $entries[] = $movement + [
                // مدين (عليه) لو الأثر موجب، دائن (له) لو سالب
                'debit' => $effect->isPositive() ? self::money($effect) : null,
                'credit' => $effect->isNegative() ? self::money($effect->negated()) : null,
            ];

            if ($effect->isPositive()) {
                $totalDebit = $totalDebit->plus($effect);
            } else {
                $totalCredit = $totalCredit->plus($effect->negated());
            }
        }

        // الرصيد بعد كل حركة = الرصيد اللي قبلها + أثرها، وبنبدأ من الرصيد اللي فات
        $balance = $opening;
        foreach ($entries as $i => $entry) {
            $balance = $balance->plus($entry['effect']);
            $entries[$i]['balance'] = self::money($balance);
        }

        return [
            'opening' => self::money($opening),
            'entries' => $entries,
            'total_debit' => self::money($totalDebit),
            'total_credit' => self::money($totalCredit),
            'closing' => self::money($balance),
        ];
    }

    // مديونية عميل (أو مشروع) دلوقتي = رصيد آخر الكشف من غير فترة
    public static function balance(Customer $customer, ?Project $project = null): string
    {
        return self::for($customer, $project)['closing'];
    }

    // مديونية كل العملاء مرة واحدة: [رقم العميل => المديونية]
    // بنستخدمها في تقرير المديونيات واللوحة، بدل ما نعمل كشف لكل عميل لوحده
    // الجمع بيتعمل في PHP بـ BigDecimal مش بـ SUM في قاعدة البيانات،
    // لأن SQLite بيجمع الأرقام العشرية كـ float وممكن يغلط في القروش
    public static function allBalances(): array
    {
        $balances = [];
        // دالة صغيرة بتضيف أثر حركة لرصيد عميل
        $add = function (int $customerId, string $effect) use (&$balances) {
            $balances[$customerId] = ($balances[$customerId] ?? BigDecimal::zero())->plus($effect);
        };

        // النقلات: العميل جاي من المشروع، فبنعمل join مع جدول المشاريع
        // cursor = بيقرا صف صف بدل ما يحمّل كل النقلات في الذاكرة مرة واحدة
        $trips = Trip::query()
            ->join('projects', 'projects.id', '=', 'trips.project_id')
            ->select('trips.total', 'trips.pump_price', 'projects.customer_id')
            ->cursor();
        foreach ($trips as $trip) {
            $add($trip->customer_id, $trip->amountDue());
        }

        foreach (Payment::select('customer_id', 'amount')->cursor() as $payment) {
            $add($payment->customer_id, (string) BigDecimal::of($payment->amount)->negated());
        }

        foreach (AccountAdjustment::select('customer_id', 'type', 'amount')->cursor() as $adjustment) {
            $add($adjustment->customer_id, $adjustment->debtEffect());
        }

        // نحوّل كل رصيد لنص "1234.50"
        return array_map(fn (BigDecimal $balance) => self::money($balance), $balances);
    }

    // بيكتب أي مبلغ برقمين بعد العلامة دايمًا: صفر بيبقى "0.00" مش "0"
    public static function money(BigDecimal $amount): string
    {
        return (string) $amount->toScale(2);
    }

    // كل حركات العميل (أو المشروع) مترتبة بالتاريخ
    // كل حركة: date, kind, model (النقلة/الدفعة/التعديل نفسه), description, effect
    private static function movements(Customer $customer, ?Project $project): array
    {
        $movements = [];

        // 1) النقلات: بتزوّد المديونية بالخرسانة + المضخة
        $trips = Trip::query()
            ->with(['mixType', 'project'])
            ->whereHas('project', fn ($q) => $q->where('customer_id', $customer->id))
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->get();
        foreach ($trips as $trip) {
            $movements[] = [
                'date' => $trip->trip_date,
                'kind' => MovementKind::Trip,
                'model' => $trip,
                'description' => "أمر {$trip->order_number}: {$trip->quantity} م³ خلطة {$trip->mixType->name}"
                    .($trip->has_pump ? ' + مضخة' : '')
                    .($project ? '' : " ({$trip->project->name})"),
                'effect' => $trip->amountDue(),
            ];
        }

        // 2) المدفوعات: بتقلّل المديونية
        // في كشف المشروع: بناخد المدفوعات المتسجّلة على المشروع ده بس
        // (الدفعة اللي على حساب العميل كله بتظهر في كشف العميل بس)
        $payments = Payment::query()
            ->where('customer_id', $customer->id)
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->get();
        foreach ($payments as $payment) {
            $movements[] = [
                'date' => $payment->payment_date,
                'kind' => MovementKind::Payment,
                'model' => $payment,
                'description' => $payment->method->label().($payment->reference ? " ({$payment->reference})" : ''),
                'effect' => (string) BigDecimal::of($payment->amount)->negated(),
            ];
        }

        // 3) التعديلات: أثرها حسب نوعها (debtEffect)
        $adjustments = AccountAdjustment::query()
            ->where('customer_id', $customer->id)
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->get();
        foreach ($adjustments as $adjustment) {
            $movements[] = [
                'date' => $adjustment->adjustment_date,
                'kind' => MovementKind::Adjustment,
                'model' => $adjustment,
                'description' => "{$adjustment->type->label()}: {$adjustment->reason}",
                'effect' => $adjustment->debtEffect(),
            ];
        }

        // الترتيب: بالتاريخ، ولو نفس اليوم بنوع الحركة، ولو نفس النوع بالأقدم تسجيلًا
        // <=> بيقارن قيمتين ويرجّع -1 أو 0 أو 1، و usort بيرتّب على أساسه
        usort($movements, fn ($a, $b) => [$a['date']->format('Y-m-d'), $a['kind']->sortOrder(), $a['model']->id]
            <=> [$b['date']->format('Y-m-d'), $b['kind']->sortOrder(), $b['model']->id]);

        return $movements;
    }
}
