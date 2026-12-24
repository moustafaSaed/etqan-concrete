<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Money::sumGrouped لازم يجمع بالقرش بالظبط، حتى في الأرقام اللي SUM العادي بيغلط فيها
class MoneySumTest extends TestCase
{
    use RefreshDatabase;

    public function test_sum_grouped_is_exact_and_split_by_owner(): void
    {
        $first = Payment::factory()->create(['amount' => '0.10']);
        Payment::factory()->create(['amount' => '0.20', 'customer_id' => $first->customer_id]);
        $second = Payment::factory()->create(['amount' => '9999999999.99']);
        Payment::factory()->create(['amount' => '-0.05', 'customer_id' => $second->customer_id]);

        $this->assertSame([
            $first->customer_id => '0.30', // الجمع العادي بيطلّعها 0.30000000000000004
            $second->customer_id => '9999999999.94',
        ], Money::sumGrouped(Payment::query(), 'customer_id', 'amount'));
    }
}
