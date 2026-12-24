<?php

namespace App\Support\Ledger;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

// "مصدر حركات" = جدول واحد بيزوّد أو بيقلّل رصيد حد (خزنة أو مورد)
// مثال: جدول المصروفات مصدر بيقلّل الخزنة، وجدول المشتريات مصدر بيزوّد اللي علينا للمورد
//
// السكة: الموديول بيكتب مصادره في config/modules.php ← CashLedger أو SupplierStatement بيلفّوا عليها ← الكشف والرصيد
//
// ليه كده؟ عشان لو ضفت موديول جديد بيدفع من الخزنة، تعمل كلاس صغير زي اللي في مجلد Cash
// وتكتب اسمه في config/modules.php، من غير ما تلمس حسابات الخزنة نفسها ولا أي موديول تاني
abstract class LedgerSource
{
    // العمود اللي فيه رقم صاحب الحساب (الخزنة أو المورد)
    protected string $ownerColumn = 'cash_account_id';

    // عمود التاريخ، وعمود المبلغ
    protected string $dateColumn;

    protected string $amountColumn = 'amount';

    // الحركة بتزوّد الرصيد (true) ولا بتقلّله (false)؟
    protected bool $increases = false;

    // الجدول والشروط والعلاقات اللي محتاجينها عشان نكتب البيان
    abstract protected function query(): Builder;

    // نوع الحركة (Enum) والبيان اللي بيظهروا في الكشف
    abstract protected function kind(Model $row): UnitEnum;

    abstract protected function description(Model $row): string;

    // رابط تعديل الحركة، بيظهر في الكشف. null = من غير رابط
    protected function editUrl(Model $row): ?string
    {
        return null;
    }

    // أثر الحركة بالإشارة: موجب بيزوّد، سالب بيقلّل
    protected function effect(Model $row): BigDecimal
    {
        $amount = BigDecimal::of($row->{$this->amountColumn});

        return $this->increases ? $amount : $amount->negated();
    }

    // آثار الحركات من غير تفاصيل: [رقم صاحب الحساب، الأثر]. بنستخدمها في حساب الأرصدة
    // $upTo = لحد آخر اليوم ده، $ownerId = لواحد بس (null = للكل)
    // الجمع بيتعمل في PHP بـ BigDecimal مش بـ SUM، لأن SQLite بيجمع الكسور كـ float وممكن يغلط في القروش
    public function effects(?string $upTo = null, ?int $ownerId = null): iterable
    {
        $rows = $this->rows($ownerId, null, $upTo)
            ->whereNotNull($this->ownerColumn)
            ->cursor(); // cursor = صف صف، عشان الذاكرة متتمليش

        foreach ($rows as $row) {
            yield [$row->{$this->ownerColumn}, $this->effect($row)];
        }
    }

    // حركات واحد (خزنة أو مورد) في فترة، بكل تفاصيلها، عشان نعرضها في الكشف
    public function movements(int $ownerId, ?string $from = null, ?string $to = null): array
    {
        return $this->rows($ownerId, $from, $to)->get()->map(fn (Model $row) => [
            'date' => $row->{$this->dateColumn},
            'kind' => $this->kind($row),
            'model' => $row,
            'description' => $this->description($row),
            'edit_url' => $this->editUrl($row),
            'effect' => (string) $this->effect($row),
        ])->all();
    }

    // when = الشرط بيتضاف بس لو القيمة موجودة. whereDate عشان SQLite بيخزّن التاريخ ومعاه الساعة
    private function rows(?int $ownerId, ?string $from, ?string $to): Builder
    {
        return $this->query()
            ->when($ownerId, fn ($q) => $q->where($this->ownerColumn, $ownerId))
            ->when($from, fn ($q) => $q->whereDate($this->dateColumn, '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($this->dateColumn, '<=', $to));
    }
}
