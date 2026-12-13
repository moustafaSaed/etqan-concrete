<?php

namespace App\Support;

use App\Enums\CashDirection;
use App\Enums\CashMovementKind;
use App\Enums\PayrollEntryType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CashTransfer;
use App\Models\Expense;
use App\Models\FuelFill;
use App\Models\Payment;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use App\Models\SupplierPayment;
use Brick\Math\BigDecimal;

// حسابات الخزنة كلها في مكان واحد
//
// القاعدة:
// رصيد الخزنة = الرصيد الافتتاحي + دفعات العملاء + الوارد اليدوي + التحويلات الداخلة
//             − المصروفات − دفعات الموردين − السولار الكاش − سلف الموظفين − المرتبات − المنصرف اليدوي − التحويلات الخارجة
//
// زي كشف حساب العميل بالظبط: كل حركة ليها "أثر" (effect) بالإشارة
// موجب = فلوس دخلت الخزنة، سالب = فلوس خرجت
// والرصيد مش متخزّن في أي حتة، بيتحسب كل مرة من الحركات نفسها
class CashLedger
{
    // كشف حساب خزنة في فترة. $from و $to اختياريين بالشكل "2026-12-31"
    //
    // بيرجّع:
    // - opening: الرصيد أول الفترة (الافتتاحي + كل اللي قبل الفترة)
    // - entries: الحركات جوه الفترة بالترتيب، ومع كل حركة in أو out والرصيد بعدها
    // - total_in / total_out: إجمالي الوارد والمنصرف جوه الفترة
    // - closing: الرصيد آخر الفترة
    public static function for(CashAccount $account, ?string $from = null, ?string $to = null): array
    {
        // بنبدأ من الرصيد الافتتاحي اللي اتكتب للخزنة
        $opening = BigDecimal::of($account->opening_balance ?? '0');
        $totalIn = BigDecimal::zero();
        $totalOut = BigDecimal::zero();
        $entries = [];

        foreach (self::movements($account) as $movement) {
            $date = $movement['date']->format('Y-m-d');
            $effect = BigDecimal::of($movement['effect']);

            // قبل الفترة: بتدخل في رصيد أول الفترة بس
            if ($from !== null && $date < $from) {
                $opening = $opening->plus($effect);

                continue;
            }

            // بعد الفترة: متدخلش خالص
            if ($to !== null && $date > $to) {
                continue;
            }

            $entries[] = $movement + [
                'in' => $effect->isPositive() ? AccountStatement::money($effect) : null,
                'out' => $effect->isNegative() ? AccountStatement::money($effect->negated()) : null,
            ];

            if ($effect->isPositive()) {
                $totalIn = $totalIn->plus($effect);
            } else {
                $totalOut = $totalOut->plus($effect->negated());
            }
        }

        // الرصيد بعد كل حركة = اللي قبلها + أثرها
        $balance = $opening;
        foreach ($entries as $i => $entry) {
            $balance = $balance->plus($entry['effect']);
            $entries[$i]['balance'] = AccountStatement::money($balance);
        }

        return [
            'opening' => AccountStatement::money($opening),
            'entries' => $entries,
            'total_in' => AccountStatement::money($totalIn),
            'total_out' => AccountStatement::money($totalOut),
            'closing' => AccountStatement::money($balance),
        ];
    }

    // رصيد خزنة واحدة دلوقتي (أو لحد آخر يوم معيّن)
    public static function balance(CashAccount $account, ?string $upTo = null): string
    {
        return self::for($account, null, $upTo)['closing'];
    }

    // رصيد كل الخزن مرة واحدة: [رقم الخزنة => الرصيد]
    // $upTo اختياري: الرصيد في آخر اليوم ده (من غير اللي بعده)
    // بنقرا كل جدول مرة واحدة بس، بدل ما نعمل كشف لكل خزنة لوحدها
    public static function allBalances(?string $upTo = null): array
    {
        $balances = [];
        foreach (CashAccount::select('id', 'opening_balance')->get() as $account) {
            $balances[$account->id] = BigDecimal::of($account->opening_balance);
        }

        // دالة صغيرة بتضيف أثر حركة لرصيد خزنة
        $add = function (int $accountId, string $effect) use (&$balances) {
            $balances[$accountId] = $balances[$accountId]->plus($effect);
        };

        // when = شرط التاريخ بيتضاف بس لو فيه $upTo
        $payments = Payment::query()->whereNotNull('cash_account_id')
            ->when($upTo, fn ($q) => $q->whereDate('payment_date', '<=', $upTo))
            ->select('cash_account_id', 'amount')->cursor();
        foreach ($payments as $payment) {
            $add($payment->cash_account_id, $payment->amount);
        }

        $expenses = Expense::query()
            ->when($upTo, fn ($q) => $q->whereDate('expense_date', '<=', $upTo))
            ->select('cash_account_id', 'amount')->cursor();
        foreach ($expenses as $expense) {
            $add($expense->cash_account_id, (string) BigDecimal::of($expense->amount)->negated());
        }

        $supplierPayments = SupplierPayment::query()
            ->when($upTo, fn ($q) => $q->whereDate('payment_date', '<=', $upTo))
            ->select('cash_account_id', 'amount')->cursor();
        foreach ($supplierPayments as $payment) {
            $add($payment->cash_account_id, (string) BigDecimal::of($payment->amount)->negated());
        }

        // السولار اللي اتدفع كاش بس (الآجل مالوش دعوة بالخزنة)
        $fuelFills = FuelFill::query()->whereNotNull('cash_account_id')
            ->when($upTo, fn ($q) => $q->whereDate('fill_date', '<=', $upTo))
            ->select('cash_account_id', 'total')->cursor();
        foreach ($fuelFills as $fill) {
            $add($fill->cash_account_id, (string) BigDecimal::of($fill->total)->negated());
        }

        // سلف الموظفين (بتخرج من الخزنة يوم ما تتسجّل)
        $advances = PayrollEntry::query()->where('type', PayrollEntryType::Advance)->whereNotNull('cash_account_id')
            ->when($upTo, fn ($q) => $q->whereDate('entry_date', '<=', $upTo))
            ->select('cash_account_id', 'amount')->cursor();
        foreach ($advances as $advance) {
            $add($advance->cash_account_id, (string) BigDecimal::of($advance->amount)->negated());
        }

        // مسيرات المرتبات (إجمالي الصافي يوم الصرف)
        $runs = PayrollRun::query()
            ->when($upTo, fn ($q) => $q->whereDate('pay_date', '<=', $upTo))
            ->select('cash_account_id', 'total_net')->cursor();
        foreach ($runs as $run) {
            $add($run->cash_account_id, (string) BigDecimal::of($run->total_net)->negated());
        }

        $transactions = CashTransaction::query()
            ->when($upTo, fn ($q) => $q->whereDate('transaction_date', '<=', $upTo))
            ->select('cash_account_id', 'direction', 'amount')->cursor();
        foreach ($transactions as $transaction) {
            $add($transaction->cash_account_id, self::transactionEffect($transaction));
        }

        // التحويل: بيقلّل من خزنة ويزوّد التانية بنفس المبلغ
        $transfers = CashTransfer::query()
            ->when($upTo, fn ($q) => $q->whereDate('transfer_date', '<=', $upTo))
            ->select('from_account_id', 'to_account_id', 'amount')->cursor();
        foreach ($transfers as $transfer) {
            $add($transfer->from_account_id, (string) BigDecimal::of($transfer->amount)->negated());
            $add($transfer->to_account_id, $transfer->amount);
        }

        return array_map(fn (BigDecimal $balance) => AccountStatement::money($balance), $balances);
    }

    // تقرير خزنة يوم واحد ($date بالشكل "2026-12-31")
    //
    // بيرجّع:
    // - accounts: لكل خزنة: الخزنة نفسها، رصيد أول اليوم، الوارد، المنصرف، رصيد آخر اليوم، وحركات اليوم
    // - totals: نفس الأرقام لكل الخزن مع بعض (من غير التحويلات بين الخزن في الوارد والمنصرف)
    //
    // رصيد أول اليوم = رصيد آخر اليوم اللي قبله (نفس الكشف بفترة يوم واحد)
    public static function daily(string $date): array
    {
        $rows = [];
        $totals = ['opening' => BigDecimal::zero(), 'in' => BigDecimal::zero(), 'out' => BigDecimal::zero(), 'closing' => BigDecimal::zero()];

        foreach (CashAccount::orderByDesc('is_active')->orderBy('id')->get() as $account) {
            $ledger = self::for($account, $date, $date);

            // الخزنة الموقوفة اللي مفيهاش فلوس ولا حركات النهارده مالهاش لازمة في التقرير
            $isEmpty = BigDecimal::of($ledger['opening'])->isZero() && $ledger['entries'] === [];
            if (! $account->is_active && $isEmpty) {
                continue;
            }

            $rows[] = [
                'account' => $account,
                'opening' => $ledger['opening'],
                'in' => $ledger['total_in'],
                'out' => $ledger['total_out'],
                'closing' => $ledger['closing'],
                'entries' => $ledger['entries'],
            ];

            $totals['opening'] = $totals['opening']->plus($ledger['opening']);
            $totals['closing'] = $totals['closing']->plus($ledger['closing']);

            // في الإجمالي: التحويلات بين الخزن مش بنحسبها وارد ولا منصرف
            // لأنها فلوس اتنقلت من جيب لجيب، ومدخلتش المحطة ولا خرجت منها
            foreach ($ledger['entries'] as $entry) {
                if (in_array($entry['kind'], [CashMovementKind::TransferIn, CashMovementKind::TransferOut], true)) {
                    continue;
                }
                $totals['in'] = $totals['in']->plus($entry['in'] ?? '0');
                $totals['out'] = $totals['out']->plus($entry['out'] ?? '0');
            }
        }

        return [
            'accounts' => $rows,
            'totals' => array_map(fn (BigDecimal $amount) => AccountStatement::money($amount), $totals),
        ];
    }

    // أثر الوارد أو المنصرف اليدوي: موجب للوارد، سالب للمنصرف
    public static function transactionEffect(CashTransaction $transaction): string
    {
        $amount = BigDecimal::of($transaction->amount);

        return (string) ($transaction->direction === CashDirection::In ? $amount : $amount->negated());
    }

    // كل حركات خزنة واحدة مترتبة بالتاريخ
    // كل حركة: date, kind, model, description, effect
    private static function movements(CashAccount $account): array
    {
        $movements = [];

        // 1) دفعات العملاء اللي دخلت الخزنة دي
        foreach (Payment::with(['customer', 'project'])->where('cash_account_id', $account->id)->get() as $payment) {
            $movements[] = [
                'date' => $payment->payment_date,
                'kind' => CashMovementKind::CustomerPayment,
                'model' => $payment,
                'description' => $payment->customer->name
                    .($payment->project ? " ({$payment->project->name})" : '')
                    .' — '.$payment->method->label()
                    .($payment->reference ? " {$payment->reference}" : ''),
                'effect' => (string) BigDecimal::of($payment->amount),
            ];
        }

        // 2) المصروفات اللي اتدفعت منها
        foreach (Expense::with('category')->where('cash_account_id', $account->id)->get() as $expense) {
            $movements[] = [
                'date' => $expense->expense_date,
                'kind' => CashMovementKind::Expense,
                'model' => $expense,
                'description' => "{$expense->category->name}: {$expense->description}"
                    .($expense->paid_to ? " (لـ {$expense->paid_to})" : ''),
                'effect' => (string) BigDecimal::of($expense->amount)->negated(),
            ];
        }

        // 3) دفعات الموردين اللي خرجت منها
        foreach (SupplierPayment::with('supplier')->where('cash_account_id', $account->id)->get() as $payment) {
            $movements[] = [
                'date' => $payment->payment_date,
                'kind' => CashMovementKind::SupplierPayment,
                'model' => $payment,
                'description' => $payment->supplier->name.' — '.$payment->method->label()
                    .($payment->reference ? " {$payment->reference}" : ''),
                'effect' => (string) BigDecimal::of($payment->amount)->negated(),
            ];
        }

        // 4) السولار اللي اتدفع كاش من الخزنة دي
        foreach (FuelFill::with('truck')->where('cash_account_id', $account->id)->get() as $fill) {
            $movements[] = [
                'date' => $fill->fill_date,
                'kind' => CashMovementKind::Fuel,
                'model' => $fill,
                'description' => "{$fill->truck->label()}: {$fill->liters} لتر × {$fill->price_per_liter}",
                'effect' => (string) BigDecimal::of($fill->total)->negated(),
            ];
        }

        // 5) سلف الموظفين اللي خرجت من الخزنة دي
        $advances = PayrollEntry::with('employee')->where('type', PayrollEntryType::Advance)->where('cash_account_id', $account->id)->get();
        foreach ($advances as $advance) {
            $movements[] = [
                'date' => $advance->entry_date,
                'kind' => CashMovementKind::EmployeeAdvance,
                'model' => $advance,
                'description' => $advance->employee->name.($advance->description ? " — {$advance->description}" : ''),
                'effect' => (string) BigDecimal::of($advance->amount)->negated(),
            ];
        }

        // 6) مسيرات المرتبات اللي اتصرفت من الخزنة دي
        foreach (PayrollRun::withCount('lines')->where('cash_account_id', $account->id)->get() as $run) {
            $movements[] = [
                'date' => $run->pay_date,
                'kind' => CashMovementKind::Payroll,
                'model' => $run,
                'description' => "مسير شهر {$run->month} ({$run->lines_count} موظف)",
                'effect' => (string) BigDecimal::of($run->total_net)->negated(),
            ];
        }

        // 7) الوارد والمنصرف اليدوي
        foreach (CashTransaction::where('cash_account_id', $account->id)->get() as $transaction) {
            $movements[] = [
                'date' => $transaction->transaction_date,
                'kind' => $transaction->direction === CashDirection::In ? CashMovementKind::ManualIn : CashMovementKind::ManualOut,
                'model' => $transaction,
                'description' => $transaction->description,
                'effect' => self::transactionEffect($transaction),
            ];
        }

        // 8) التحويلات: الخارجة من الخزنة دي، والداخلة ليها
        $transfers = CashTransfer::with(['fromAccount', 'toAccount'])
            ->where(fn ($q) => $q->where('from_account_id', $account->id)->orWhere('to_account_id', $account->id))
            ->get();
        foreach ($transfers as $transfer) {
            $isOut = $transfer->from_account_id === $account->id;
            $movements[] = [
                'date' => $transfer->transfer_date,
                'kind' => $isOut ? CashMovementKind::TransferOut : CashMovementKind::TransferIn,
                'model' => $transfer,
                'description' => $isOut ? "لـ {$transfer->toAccount->name}" : "من {$transfer->fromAccount->name}",
                'effect' => (string) ($isOut ? BigDecimal::of($transfer->amount)->negated() : BigDecimal::of($transfer->amount)),
            ];
        }

        // الترتيب: بالتاريخ، وفي نفس اليوم الوارد قبل المنصرف، وبعدين بالأقدم تسجيلًا
        usort($movements, fn ($a, $b) => [$a['date']->format('Y-m-d'), $a['kind']->sortOrder(), $a['model']->id]
            <=> [$b['date']->format('Y-m-d'), $b['kind']->sortOrder(), $b['model']->id]);

        return $movements;
    }
}
