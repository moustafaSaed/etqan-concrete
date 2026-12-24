<?php

namespace App\Support;

use App\Enums\PayrollEntryType;
use App\Models\Employee;
use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

// حسابات المرتبات كلها في مكان واحد
//
// الصافي = المرتب الأساسي + الإضافي + الحوافز − الغياب − الخصومات − السلف
class Payroll
{
    // عدد أيام الشهر في حساب يوم الغياب (قرار افتراضي: 30 يوم دايمًا)
    public const DAYS_PER_MONTH = 30;

    // مبلغ حركة بالعدد:
    // - إضافي = الساعات × سعر ساعة الإضافي
    // - غياب = الأيام × (المرتب الشهري ÷ 30)
    // بنقسم بدقة عالية الأول وبعدين نقرّب النتيجة النهائية لأقرب قرش
    public static function amountFor(PayrollEntryType $type, Employee $employee, string $quantity): string
    {
        return match ($type) {
            PayrollEntryType::Overtime => Money::multiply($quantity, $employee->overtime_hour_rate),
            PayrollEntryType::Absence => (string) BigDecimal::of($employee->monthly_salary)
                ->dividedBy(self::DAYS_PER_MONTH, 10, RoundingMode::HalfUp)
                ->multipliedBy($quantity)
                ->toScale(2, RoundingMode::HalfUp),
            default => throw new \InvalidArgumentException('النوع ده مبلغه بيتكتب يدوي'),
        };
    }

    // "2026-12" ← أول وآخر يوم في الشهر ["2026-12-01", "2026-12-31"]
    public static function monthRange(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m-d', "{$month}-01")->startOfDay();

        return [$start->format('Y-m-d'), $start->copy()->endOfMonth()->format('Y-m-d')];
    }

    // سطر مرتب موظف من حركاته: [base_salary, overtime, bonuses, absence, deductions, advances, net]
    // $entries = حركات الموظف ده في الشهر
    public static function line(Employee $employee, iterable $entries): array
    {
        // نجمع كل نوع لوحده
        $sums = [];
        foreach (PayrollEntryType::cases() as $type) {
            $sums[$type->value] = BigDecimal::zero();
        }
        foreach ($entries as $entry) {
            $sums[$entry->type->value] = $sums[$entry->type->value]->plus($entry->amount);
        }

        $base = BigDecimal::of($employee->monthly_salary);
        $net = $base
            ->plus($sums[PayrollEntryType::Overtime->value])
            ->plus($sums[PayrollEntryType::Bonus->value])
            ->minus($sums[PayrollEntryType::Absence->value])
            ->minus($sums[PayrollEntryType::Deduction->value])
            ->minus($sums[PayrollEntryType::Advance->value]);

        return [
            'base_salary' => Money::format($base),
            'overtime' => Money::format($sums[PayrollEntryType::Overtime->value]),
            'bonuses' => Money::format($sums[PayrollEntryType::Bonus->value]),
            'absence' => Money::format($sums[PayrollEntryType::Absence->value]),
            'deductions' => Money::format($sums[PayrollEntryType::Deduction->value]),
            'advances' => Money::format($sums[PayrollEntryType::Advance->value]),
            'net' => Money::format($net),
        ];
    }

    // معاينة مسير شهر قبل الصرف: سطر لكل موظف شغال + أي موظف موقوف ليه حركات مفتوحة في الشهر
    // ⚠️ المرتب الأساسي = المرتب الحالي للموظف. فلو بتعمل مسير شهر قديم والمرتب اتغيّر من ساعتها، راجع الأرقام
    // بيرجّع: lines (كل سطر فيه employee + الأرقام + entries) و total_net
    public static function preview(string $month): array
    {
        [$from, $to] = self::monthRange($month);

        // الحركات المفتوحة (اللي لسه متصرفتش) في الشهر ده، متقسّمة على الموظفين
        $entries = PayrollEntry::query()
            ->whereNull('payroll_run_id')
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->orderBy('entry_date')
            ->get()
            ->groupBy('employee_id');

        // الشغالين (من غير اللي اتعيّنوا بعد آخر الشهر) + أي حد ليه حركات في الشهر
        $employees = Employee::query()
            ->where(fn ($q) => $q->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('hire_date')->orWhereDate('hire_date', '<=', $to)))
            ->orWhereIn('id', $entries->keys())
            ->orderBy('name')
            ->get();

        $lines = [];
        $total = BigDecimal::zero();
        foreach ($employees as $employee) {
            $employeeEntries = $entries->get($employee->id, collect());
            $line = self::line($employee, $employeeEntries);
            $lines[] = ['employee' => $employee, 'entries' => $employeeEntries] + $line;
            $total = $total->plus($line['net']);
        }

        return ['lines' => $lines, 'total_net' => Money::format($total)];
    }

    // بيحسب المسير ويحفظه هو وسطوره ويقفل حركات الشهر (بيتنادى جوه transaction)
    public static function createRun(array $data): PayrollRun
    {
        // بنحسب المعاينة من جديد وقت الحفظ (مش من الصفحة)، عشان لو حد زوّد حركة في النص تدخل
        $preview = self::preview($data['month']);

        if ($preview['lines'] === []) {
            throw ValidationException::withMessages(['month' => 'مفيش موظفين في المسير ده.']);
        }

        // صافي بالسالب = السلف أكتر من المرتب. لازم تتظبط الأول
        $negative = array_filter($preview['lines'], fn ($line) => BigDecimal::of($line['net'])->isNegative());
        if ($negative !== []) {
            $names = implode('، ', array_map(fn ($line) => $line['employee']->name, $negative));
            throw ValidationException::withMessages(['month' => "صافي المرتب بالسالب لـ: {$names}. أجّل جزء من السلفة للشهر الجاي (عدّل تاريخها) وبعدين اعمل المسير."]);
        }

        $run = PayrollRun::create($data + ['total_net' => $preview['total_net']]);

        foreach ($preview['lines'] as $line) {
            $run->lines()->create([
                'employee_id' => $line['employee']->id,
                'base_salary' => $line['base_salary'],
                'overtime' => $line['overtime'],
                'bonuses' => $line['bonuses'],
                'absence' => $line['absence'],
                'deductions' => $line['deductions'],
                'advances' => $line['advances'],
                'net' => $line['net'],
            ]);

            // الحركات اللي دخلت المسير بتتقفل (payroll_run_id مش في Fillable، فبنستخدم update على الـ query)
            PayrollEntry::whereIn('id', $line['entries']->pluck('id'))->update(['payroll_run_id' => $run->id]);
        }

        return $run;
    }
}
