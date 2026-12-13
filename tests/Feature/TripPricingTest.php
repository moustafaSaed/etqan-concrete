<?php

namespace Tests\Feature;

use App\Enums\PriceSource;
use App\Models\Customer;
use App\Models\MixType;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\Trip;
use App\Support\TripPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// تيستات حسابات فلوس النقلة: اختيار سعر المتر، والإجمالي، واقتراح سعر المضخة
// دي أهم تيستات في المرحلة دي، لأن أي غلط هنا = فلوس غلط على العميل
class TripPricingTest extends TestCase
{
    use RefreshDatabase;

    private MixType $mix;

    private Project $project;

    // setUp بتشتغل قبل كل تيست: خلطة سعرها العام 1000، ومشروع لعميل
    protected function setUp(): void
    {
        parent::setUp();

        $this->mix = MixType::factory()->create(['default_price' => '1000.00']);
        $this->project = Project::factory()->create();
    }

    public function test_uses_mix_default_price_when_no_special_prices(): void
    {
        $result = TripPricing::unitPrice($this->project, $this->mix);

        $this->assertSame('1000.00', $result['price']);
        $this->assertSame(PriceSource::Default, $result['source']);
    }

    public function test_customer_price_beats_default_price(): void
    {
        PriceList::factory()->create([
            'customer_id' => $this->project->customer_id,
            'mix_type_id' => $this->mix->id,
            'price' => '950.00',
        ]);

        $result = TripPricing::unitPrice($this->project, $this->mix);

        $this->assertSame('950.00', $result['price']);
        $this->assertSame(PriceSource::Customer, $result['source']);
    }

    public function test_project_price_beats_customer_price(): void
    {
        // العميل ليه سعر 950، بس المشروع ده بالذات ليه 900
        PriceList::factory()->create([
            'customer_id' => $this->project->customer_id,
            'mix_type_id' => $this->mix->id,
            'price' => '950.00',
        ]);
        PriceList::factory()->forProject($this->project)->create([
            'mix_type_id' => $this->mix->id,
            'price' => '900.00',
        ]);

        $result = TripPricing::unitPrice($this->project, $this->mix);

        $this->assertSame('900.00', $result['price']);
        $this->assertSame(PriceSource::Project, $result['source']);
    }

    public function test_price_of_another_project_is_not_used(): void
    {
        // مشروع تاني لنفس العميل ليه سعر خاص. ده ميأثرش على مشروعنا
        $otherProject = Project::factory()->for($this->project->customer)->create();
        PriceList::factory()->forProject($otherProject)->create(['mix_type_id' => $this->mix->id, 'price' => '800.00']);

        $this->assertSame('1000.00', TripPricing::unitPrice($this->project, $this->mix)['price']);
    }

    public function test_price_of_another_customer_is_not_used(): void
    {
        PriceList::factory()->create([
            'customer_id' => Customer::factory()->create()->id,
            'mix_type_id' => $this->mix->id,
            'price' => '700.00',
        ]);

        $this->assertSame('1000.00', TripPricing::unitPrice($this->project, $this->mix)['price']);
    }

    public function test_special_price_of_another_mix_is_not_used(): void
    {
        // العميل ليه سعر خاص لخلطة تانية بس، فخلطتنا تاخد السعر العام
        PriceList::factory()->forProject($this->project)->create([
            'mix_type_id' => MixType::factory()->create()->id,
            'price' => '1200.00',
        ]);

        $this->assertSame('1000.00', TripPricing::unitPrice($this->project, $this->mix)['price']);
    }

    // الإجمالي = الكمية × سعر المتر، مقرّب لأقرب قرش
    #[DataProvider('totals')]
    public function test_total_is_quantity_times_price_rounded_to_piasters(string $quantity, string $price, string $expected): void
    {
        $this->assertSame($expected, TripPricing::total($quantity, $price));
    }

    public static function totals(): array
    {
        return [
            'أرقام صحيحة' => ['8', '1450', '11600.00'],
            'نص متر' => ['8.5', '1450.00', '12325.00'],
            // 3.375 بالظبط: النص بيتقرّب لفوق
            'تقريب نص قرش لفوق' => ['2.25', '1.50', '3.38'],
            // 7.33 × 1234.57 = 9049.3981
            'تقريب لأقرب قرش' => ['7.33', '1234.57', '9049.40'],
            // الحالة المشهورة اللي الـ float بيغلط فيها: 0.1 × 3 = 0.30000000000000004
            'أرقام بتلخبط الـ float' => ['0.10', '3.00', '0.30'],
        ];
    }

    public function test_no_pump_suggestion_when_project_never_had_a_pump(): void
    {
        // نقلة من غير مضخة مش بتتحسب
        Trip::factory()->for($this->project)->create();

        $this->assertNull(TripPricing::suggestedPumpPrice($this->project));
    }

    public function test_pump_suggestion_is_latest_pump_price_for_same_project(): void
    {
        Trip::factory()->for($this->project)->withPump('1500.00')->create(['trip_date' => '2026-12-01']);
        Trip::factory()->for($this->project)->withPump('1800.00')->create(['trip_date' => '2026-12-10']);
        // نقلة اتسجّلت بعدهم بس تاريخها أقدم: متتحسبش "آخر سعر"
        Trip::factory()->for($this->project)->withPump('1200.00')->create(['trip_date' => '2026-11-01']);
        // نقلة أحدث بس من غير مضخة: متأثرش
        Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-12']);
        // مشروع تاني بسعر مضخة مختلف: ميأثرش
        Trip::factory()->withPump('3000.00')->create(['trip_date' => '2026-12-12']);

        $this->assertSame('1800.00', TripPricing::suggestedPumpPrice($this->project));
    }
}
