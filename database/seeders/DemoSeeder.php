<?php

namespace Database\Seeders;

use App\Enums\AdjustmentType;
use App\Enums\AppMode;
use App\Enums\CashAccountType;
use App\Enums\CashDirection;
use App\Enums\PaymentMethod;
use App\Enums\PayrollEntryType;
use App\Models\AccountAdjustment;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\CashTransfer;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FuelFill;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\MixType;
use App\Models\Payment;
use App\Models\PayrollEntry;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Trip;
use App\Models\Truck;
use App\Support\AccountStatement;
use App\Support\CashLedger;
use App\Support\MaterialStock;
use App\Support\Money;
use App\Support\Payroll;
use App\Support\SupplierStatement;
use App\Support\TripPricing;
use Brick\Math\BigDecimal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// بيانات تجريبية: محطة شغالة من أول الشهر قبل اللي فات لحد النهارده، عشان تجرّب كل الشاشات بأرقام منطقية
//
// php artisan db:seed --class=DemoSeeder
//
// كل الأسماء والأرقام متألّفة. والحسابات بتعدّي على نفس كود البرنامج (TripPricing، MaterialStock، Payroll)،
// فلو فيه غلط في الحساب هيبان هنا كمان
// ⚠️ بيشتغل بس على قاعدة بيانات مفيهاش نقلات، عشان ميتخلطش بشغل حقيقي
class DemoSeeder extends Seeder
{
    private Carbon $start;

    private CashAccount $box;

    private CashAccount $bank;

    public function run(): void
    {
        if (! AppMode::Plant->isActive() || app()->isProduction()) {
            throw new RuntimeException('البيانات التجريبية لجهاز التجربة بس، مش للسيرفر المركزي ولا لجهاز محطة حقيقي (APP_ENV=production).');
        }
        if (Trip::exists()) {
            throw new RuntimeException('فيه نقلات متسجّلة بالفعل، فمنزّلناش البيانات التجريبية فوقها. جرّب على قاعدة بيانات فاضية.');
        }

        // نفس "العشوائية" كل مرة، عشان لو جرّبت على جهازين تلاقي نفس الأرقام تقريبًا (بتفرق حسب تاريخ النهارده)
        mt_srand(2026);
        $this->start = today()->subMonthsNoOverflow(2)->startOfMonth();

        // transaction: يا كل البيانات تنزل يا مفيش (وأسرع بكتير كمان)
        DB::transaction(function () {
            $this->call(DatabaseSeeder::class); // المستخدمين والخلطات والبنود والخامات الأساسية
            $this->setup();
            $this->dailyWork();
            $this->monthlyWork();
            $this->oneOffs();
        });
    }

    // الأساسيات: خزن، موردين، وصفات، عملاء ومشاريع وأسعار، عربيات وسواقين وموظفين
    private function setup(): void
    {
        $this->box = CashAccount::where('type', CashAccountType::Cash)->orderBy('id')->firstOrFail();
        $this->box->update(['opening_balance' => '150000']);
        $this->bank = CashAccount::create(['name' => 'البنك', 'type' => CashAccountType::Bank, 'opening_balance' => '600000']);

        // [الاسم => [رصيد أول المدة، حد الطلب]]
        foreach (['أسمنت' => ['60', '40'], 'رمل' => ['120', '80'], 'سن' => ['200', '150'], 'إضافات' => ['900', '500']] as $name => [$stock, $reorder]) {
            Material::where('name', $name)->update(['opening_stock' => $stock, 'reorder_level' => $reorder]);
        }
        // الوصفة: كمية كل خامة في المتر المكعب
        $materials = Material::pluck('id', 'name');
        foreach (['250' => ['0.250', '0.400', '0.800', '1.500'], '300' => ['0.300', '0.400', '0.800', '2.000'], '350' => ['0.350', '0.380', '0.800', '2.500']] as $mix => $recipe) {
            foreach (['أسمنت', 'رمل', 'سن', 'إضافات'] as $i => $material) {
                MixType::where('name', $mix)->firstOrFail()->recipe()->create(['material_id' => $materials[$material], 'quantity_per_m3' => $recipe[$i]]);
            }
        }

        foreach (['شركة الأسمنت التجريبية' => '120000', 'محجر التجربة' => '0', 'كيماويات البناء التجريبية' => '15000', 'بنزينة التجربة' => '0'] as $name => $opening) {
            Supplier::create(['name' => $name, 'phone' => '0100000'.mt_rand(1000, 9999), 'opening_balance' => $opening]);
        }

        // [العميل => مشاريعه]
        $customers = [
            'شركة النور للمقاولات' => ['برج النور', 'مول النور'],
            'المهندس كريم سالم' => ['فيلا كريم سالم'],
            'مقاولات أبو العز' => ['عمارة شارع النصر', 'سور المدرسة'],
            'شركة الرواد' => ['مصنع الرواد', 'مخازن الرواد'],
            'الحاج محمود عوض' => ['بيت الحاج محمود'],
            'جمعية الأمل للإسكان' => ['عمارات الأمل'],
        ];
        foreach ($customers as $name => $projects) {
            $customer = Customer::create(['name' => $name, 'phone' => '0110000'.mt_rand(1000, 9999)]);
            foreach ($projects as $project) {
                $customer->projects()->create(['name' => $project, 'location' => 'موقع تجريبي']);
            }
        }

        // سعر خاص لعميل كله، وسعر أخص منه لمشروع واحد (سعر المشروع بيغلب)
        $mix300 = MixType::where('name', '300')->firstOrFail();
        $nour = Customer::where('name', 'شركة النور للمقاولات')->firstOrFail();
        PriceList::create(['mix_type_id' => $mix300->id, 'customer_id' => $nour->id, 'price' => '1560']);
        PriceList::create(['mix_type_id' => $mix300->id, 'customer_id' => $nour->id, 'project_id' => $nour->projects()->where('name', 'برج النور')->value('id'), 'price' => '1530']);

        foreach (['سيد', 'رمضان', 'عادل', 'حسن', 'جمال'] as $i => $name) {
            $number = $i + 1;
            Truck::create(['plate_number' => "ت ج ر {$number}00{$number}", 'code' => "خلاط {$number}", 'capacity_m3' => $i < 3 ? '9' : '7']);
            $driver = Driver::create(['name' => $name, 'phone' => '0120000'.mt_rand(1000, 9999)]);
            // السواق موظف كمان، عشان يبقى ليه مرتب
            Employee::create(['name' => $name, 'job_title' => 'سواق خلاط', 'hire_date' => '2024-01-01', 'monthly_salary' => '9000', 'overtime_hour_rate' => '60', 'driver_id' => $driver->id]);
        }
        foreach (['مروة' => ['محاسبة', '10000'], 'طارق' => ['مشغّل محطة', '11000'], 'فتحي' => ['عامل', '6500'], 'نبيل' => ['غفير', '6000']] as $name => [$job, $salary]) {
            Employee::create(['name' => $name, 'job_title' => $job, 'hire_date' => '2024-06-01', 'monthly_salary' => $salary, 'overtime_hour_rate' => '45']);
        }
    }

    // شغل كل يوم: نقلات، سولار، مشتريات لما المخزن يقل، مدفوعات، مصروفات. الجمعة إجازة
    private function dailyWork(): void
    {
        $projects = Project::with('customer')->get();
        $mixTypes = MixType::orderBy('name')->get();
        $trucks = Truck::orderBy('id')->get();
        $drivers = Driver::orderBy('id')->get();
        $order = 1000;

        for ($day = $this->start->copy(); $day->lte(today()); $day->addDay()) {
            if ($day->isFriday()) {
                continue;
            }

            foreach (range(1, mt_rand(3, 6)) as $ignored) {
                $i = mt_rand(0, $trucks->count() - 1);
                $this->trip($day, ++$order, $projects[mt_rand(0, $projects->count() - 1)], $mixTypes[mt_rand(0, 2)], $trucks[$i], $drivers[$i]);
            }

            $this->refillStock($day);

            // كل يومين تموين لعربية، بالدور: مرة كاش ومرة آجل على البنزينة
            if ($day->day % 2 === 0) {
                $this->fuel($day, $trucks[intdiv($day->day, 2) % $trucks->count()], onCredit: $day->day % 4 === 0);
            }
            // يوم السبت: العملاء بيدفعوا جزء من اللي عليهم
            if ($day->isSaturday()) {
                $this->customerPayments($day);
                $this->depositExtraCash($day);
            }
            // يوم الأربع: بندفع للموردين جزء من اللي علينا
            if ($day->isWednesday()) {
                $this->supplierPayments($day);
            }
            if ($day->day % 3 === 0) {
                $this->expense($day, 'بوفيه وضيافة', mt_rand(150, 450), 'شاي وسكر ومية');
            }
        }
    }

    private function trip(Carbon $day, int $order, Project $project, MixType $mixType, Truck $truck, Driver $driver): void
    {
        $quantity = (string) (mt_rand(10, (int) $truck->capacity_m3 * 2) / 2); // من 5 متر لحد سعة العربية، بنص متر
        $price = TripPricing::unitPrice($project, $mixType)['price'];
        $hasPump = mt_rand(1, 4) === 1;

        $trip = Trip::create([
            'order_number' => (string) $order, 'trip_date' => $day, 'project_id' => $project->id, 'mix_type_id' => $mixType->id,
            'quantity' => $quantity, 'unit_price' => $price, 'price_is_manual' => false, 'total' => TripPricing::total($quantity, $price),
            'truck_id' => $truck->id, 'driver_id' => $driver->id, 'operating_hours' => (string) (mt_rand(4, 10) / 4),
            'has_pump' => $hasPump, 'pump_price' => $hasPump ? '1500' : null,
        ]);
        MaterialStock::recordConsumption($trip->fresh());
    }

    // أي خامة وصلت لحد الطلب بنشتري منها
    private function refillStock(Carbon $day): void
    {
        // [الخامة => [المورد، الكمية، السعر]]
        $orders = [
            'أسمنت' => ['شركة الأسمنت التجريبية', '60', '2600'],
            'رمل' => ['محجر التجربة', '120', '150'],
            'سن' => ['محجر التجربة', '240', '280'],
            'إضافات' => ['كيماويات البناء التجريبية', '1000', '32'],
        ];
        foreach (MaterialStock::lowStock() as $row) {
            $name = $row['material']->name;
            [$supplier, $quantity, $price] = $orders[$name];
            Purchase::create([
                'purchase_date' => $day, 'supplier_id' => $this->supplierId($supplier), 'material_id' => $row['material']->id,
                'quantity' => $quantity, 'unit_price' => $price, 'total' => Money::multiply($quantity, $price), 'reference' => (string) mt_rand(10000, 99999),
            ]);
        }
    }

    private function fuel(Carbon $day, Truck $truck, bool $onCredit): void
    {
        $liters = (string) mt_rand(80, 160);
        FuelFill::create([
            'fill_date' => $day, 'truck_id' => $truck->id, 'liters' => $liters, 'price_per_liter' => '17.50', 'total' => Money::multiply($liters, '17.50'),
            'cash_account_id' => $onCredit ? null : $this->box->id, 'supplier_id' => $onCredit ? $this->supplierId('بنزينة التجربة') : null,
        ]);
    }

    // كل عميل عليه فلوس بيدفع من 60% لـ 90% من رصيده، والتحويلات بتدخل البنك
    private function customerPayments(Carbon $day): void
    {
        foreach (AccountStatement::allBalances() as $customerId => $balance) {
            if ((float) $balance < 5000 || mt_rand(1, 5) === 1) {
                continue; // عليه قليل، أو مدفعش الأسبوع ده
            }
            $byTransfer = mt_rand(0, 1) === 1;
            Payment::create([
                'customer_id' => $customerId, 'payment_date' => $day, 'amount' => $this->part($balance, mt_rand(60, 90)),
                'method' => $byTransfer ? PaymentMethod::Transfer : PaymentMethod::Cash,
                'cash_account_id' => $byTransfer ? $this->bank->id : $this->box->id,
            ]);
        }
    }

    // الكاش اللي زيادة عن 150 ألف في الخزنة بيتورّد البنك، عشان مدفوعات الموردين والمرتبات بتخرج منه
    private function depositExtraCash(Carbon $day): void
    {
        $extra = (int) CashLedger::balance($this->box) - 150000;
        if ($extra >= 1000) {
            CashTransfer::create([
                'transfer_date' => $day, 'from_account_id' => $this->box->id, 'to_account_id' => $this->bank->id,
                'amount' => (string) (intdiv($extra, 1000) * 1000), 'notes' => 'توريد كاش للبنك',
            ]);
        }
    }

    // بندفع لكل مورد 70% من اللي علينا، من البنك
    private function supplierPayments(Carbon $day): void
    {
        foreach (SupplierStatement::allBalances() as $supplierId => $balance) {
            if ((float) $balance >= 2000) {
                SupplierPayment::create([
                    'payment_date' => $day, 'supplier_id' => $supplierId, 'cash_account_id' => $this->bank->id,
                    'amount' => $this->part($balance, 70), 'method' => PaymentMethod::Transfer,
                ]);
            }
        }
    }

    // شغل كل شهر: مصروفات ثابتة، حركات مرتبات، وللشهور اللي خلصت: مسير وفواتير
    private function monthlyWork(): void
    {
        for ($month = $this->start->copy(); $month->lte(today()); $month->addMonthNoOverflow()) {
            $this->expense($month->copy(), 'إيجار', 20000, 'إيجار أرض المحطة');
            $this->expense($month->copy(), 'كهربا', mt_rand(9000, 12000), 'فاتورة الكهربا');
            $this->expense($month->copy(), 'صيانة', mt_rand(3000, 7000), 'تغيير زيت وفلاتر', Truck::where('code', 'خلاط '.mt_rand(1, 5))->value('id'));

            foreach (Employee::orderBy('id')->take(4)->get() as $i => $employee) {
                $this->payrollEntry($month, $employee, PayrollEntryType::Overtime, (string) mt_rand(4, 20));
                if ($i === 0) {
                    $this->payrollEntry($month, $employee, PayrollEntryType::Absence, '1');
                    $this->payrollEntry($month, $employee, PayrollEntryType::Advance, null, '1500');
                }
                if ($i === 1) {
                    $this->payrollEntry($month, $employee, PayrollEntryType::Bonus, null, '500');
                    $this->payrollEntry($month, $employee, PayrollEntryType::Deduction, null, '200');
                }
            }

            // الشهر خلص؟ المرتبات بتتصرف أول يوم في الشهر اللي بعده، ونقلاته بتتفوتر
            if ($month->copy()->endOfMonth()->lt(today())) {
                Payroll::createRun(['month' => $month->format('Y-m'), 'pay_date' => $month->copy()->addMonthNoOverflow(), 'cash_account_id' => $this->bank->id]);
                $this->invoices($month);
            }
        }
    }

    private function payrollEntry(Carbon $month, Employee $employee, PayrollEntryType $type, ?string $quantity, ?string $amount = null): void
    {
        PayrollEntry::create([
            'entry_date' => $month->copy(), 'employee_id' => $employee->id, 'type' => $type, 'quantity' => $quantity,
            'amount' => $amount ?? Payroll::amountFor($type, $employee, $quantity),
            'cash_account_id' => $type === PayrollEntryType::Advance ? $this->box->id : null, 'description' => 'حركة تجريبية',
        ]);
    }

    // فاتورة لكل عميل بنقلات الشهر
    private function invoices(Carbon $month): void
    {
        [$from, $to] = Payroll::monthRange($month->format('Y-m'));
        $trips = Trip::with('project')->whereDate('trip_date', '>=', $from)->whereDate('trip_date', '<=', $to)->get();
        foreach ($trips->groupBy('project.customer_id') as $customerId => $customerTrips) {
            $invoice = Invoice::create([
                'customer_id' => $customerId, 'invoice_date' => $to, 'period_from' => $from, 'period_to' => $to,
                'total' => Money::sum($customerTrips->map(fn (Trip $trip) => $trip->amountDue())),
            ]);
            Trip::whereIn('id', $customerTrips->pluck('id'))->update(['invoice_id' => $invoice->id]);
        }
    }

    // حالات بتحصل كل فين وفين، عشان كل شاشة يبقى فيها مثال
    private function oneOffs(): void
    {
        $customers = Customer::orderBy('id')->get();
        $day = $this->start->copy()->addDays(20);

        AccountAdjustment::create(['customer_id' => $customers[0]->id, 'adjustment_date' => $day, 'type' => AdjustmentType::CustomerDiscount, 'amount' => '2000', 'reason' => 'خصم كمية']);
        AccountAdjustment::create(['customer_id' => $customers[1]->id, 'adjustment_date' => $day, 'type' => AdjustmentType::Charge, 'amount' => '750', 'reason' => 'انتظار العربية في الموقع']);
        AccountAdjustment::create(['customer_id' => $customers[4]->id, 'adjustment_date' => $this->start, 'type' => AdjustmentType::Settlement, 'amount' => '8000', 'reason' => 'مديونية قديمة من قبل البرنامج']);
        // شيك لسه متصرفش: بيقلّل مديونية العميل، بس لسه مدخلش أي خزنة
        Payment::create(['customer_id' => $customers[3]->id, 'payment_date' => today(), 'amount' => '10000', 'method' => PaymentMethod::Cheque, 'reference' => 'شيك 55501']);

        CashTransaction::create(['transaction_date' => $day, 'cash_account_id' => $this->box->id, 'direction' => CashDirection::In, 'amount' => '20000', 'description' => 'إيداع من صاحب المحطة']);
        CashTransaction::create(['transaction_date' => $day->copy()->addDays(5), 'cash_account_id' => $this->box->id, 'direction' => CashDirection::Out, 'amount' => '15000', 'description' => 'سحب لصاحب المحطة']);
        StockAdjustment::create(['adjustment_date' => $day, 'material_id' => Material::where('name', 'رمل')->value('id'), 'quantity' => '-3.500', 'reason' => 'فرق جرد']);

        // بنرفع حد طلب الإضافات فوق رصيدها الحالي، عشان تشوف تنبيه "الخامات الناقصة" من غير ما الرصيد يبقى بالسالب
        $additive = Material::where('name', 'إضافات')->firstOrFail();
        $additive->update(['reorder_level' => (string) BigDecimal::of(MaterialStock::allStock()[$additive->id])->plus(100)]);
    }

    private function expense(Carbon $day, string $category, int $amount, string $description, ?int $truckId = null): void
    {
        Expense::create([
            'expense_date' => $day, 'expense_category_id' => ExpenseCategory::where('name', $category)->value('id'),
            'cash_account_id' => $this->box->id, 'truck_id' => $truckId, 'amount' => (string) $amount, 'description' => $description,
        ]);
    }

    private function supplierId(string $name): int
    {
        return Supplier::where('name', $name)->valueOrFail('id');
    }

    // نسبة من مبلغ مقرّبة لأقرب 100 جنيه (الناس بتدفع أرقام مقفولة)
    private function part(string $amount, int $percent): string
    {
        return Money::multiply((string) Money::divide(Money::multiply($amount, (string) $percent), '10000', 0), '100');
    }
}
