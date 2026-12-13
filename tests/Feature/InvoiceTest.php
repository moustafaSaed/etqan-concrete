<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات الفواتير: النقلات الصح بتدخل، والإجمالي صح، ومفيش نقلة بتدخل فاتورتين
class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::factory()->create();
        $this->actingAs(User::factory()->create());
    }

    private function invoiceData(array $tripIds, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->project->customer_id,
            'project_id' => '',
            'period_from' => '2026-12-01',
            'period_to' => '2026-12-31',
            'invoice_date' => '2026-12-31',
            'trip_ids' => $tripIds,
        ], $overrides);
    }

    public function test_create_page_lists_only_uninvoiced_trips_of_customer_in_period(): void
    {
        Trip::factory()->for($this->project)->create(['order_number' => 'جوه-الفترة', 'trip_date' => '2026-12-31']);
        Trip::factory()->for($this->project)->create(['order_number' => 'برّه-الفترة', 'trip_date' => '2026-11-30']);
        Trip::factory()->create(['order_number' => 'عميل-تاني', 'trip_date' => '2026-12-10']);
        $invoiced = Trip::factory()->for($this->project)->create(['order_number' => 'متفوترة', 'trip_date' => '2026-12-10']);
        $invoiced->forceFill(['invoice_id' => Invoice::factory()->create()->id])->save();

        $this->get("/invoices/create?customer_id={$this->project->customer_id}&from=2026-12-01&to=2026-12-31")
            ->assertOk()
            ->assertSee('جوه-الفترة') // آخر يوم في الفترة داخل فيها
            ->assertDontSee('برّه-الفترة')
            ->assertDontSee('عميل-تاني')
            ->assertDontSee('متفوترة');
    }

    public function test_invoice_total_is_concrete_plus_pumps_and_trips_get_linked(): void
    {
        $a = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05', 'total' => '8500.00']);
        $b = Trip::factory()->for($this->project)->withPump('1500.50')->create(['trip_date' => '2026-12-06', 'total' => '4000.25']);

        $this->post('/invoices', $this->invoiceData([$a->id, $b->id]))->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertSame('14000.75', $invoice->total); // 8500 + 4000.25 + 1500.50
        $this->assertSame($invoice->id, $a->fresh()->invoice_id);
        $this->assertSame($invoice->id, $b->fresh()->invoice_id);
    }

    public function test_unchecked_trips_stay_uninvoiced(): void
    {
        $chosen = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05']);
        $left = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-06']);

        $this->post('/invoices', $this->invoiceData([$chosen->id]));

        $this->assertNull($left->fresh()->invoice_id);
        $this->assertSame('8000.00', Invoice::sole()->total);
    }

    public function test_trip_cannot_be_in_two_invoices(): void
    {
        $trip = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05']);
        $this->post('/invoices', $this->invoiceData([$trip->id]));

        $this->post('/invoices', $this->invoiceData([$trip->id]))->assertSessionHasErrors('trip_ids');

        $this->assertSame(1, Invoice::count());
    }

    public function test_trip_of_another_customer_is_rejected(): void
    {
        $otherTrip = Trip::factory()->create(['trip_date' => '2026-12-05']);

        $this->post('/invoices', $this->invoiceData([$otherTrip->id]))->assertSessionHasErrors('trip_ids');

        $this->assertSame(0, Invoice::count());
        $this->assertNull($otherTrip->fresh()->invoice_id);
    }

    public function test_project_invoice_takes_only_that_project_trips(): void
    {
        $otherProject = Project::factory()->for($this->project->customer)->create();
        $mine = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05']);
        $other = Trip::factory()->for($otherProject)->create(['trip_date' => '2026-12-05']);

        $this->post('/invoices', $this->invoiceData([$mine->id, $other->id], ['project_id' => $this->project->id]))
            ->assertSessionHasErrors('trip_ids');
    }

    public function test_at_least_one_trip_is_required(): void
    {
        $this->post('/invoices', $this->invoiceData([]))->assertSessionHasErrors('trip_ids');
    }

    public function test_invoiced_trip_cannot_be_edited(): void
    {
        $trip = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05']);
        $this->post('/invoices', $this->invoiceData([$trip->id]));

        $this->get("/trips/{$trip->id}/edit")->assertRedirect('/trips');
        $this->put("/trips/{$trip->id}", ['quantity' => '100'])->assertRedirect('/trips')->assertSessionHas('error');

        $this->assertSame('8.00', $trip->fresh()->quantity);
    }

    public function test_cancelling_invoice_frees_its_trips(): void
    {
        $trip = Trip::factory()->for($this->project)->create(['trip_date' => '2026-12-05']);
        $this->post('/invoices', $this->invoiceData([$trip->id]));

        $this->delete('/invoices/'.Invoice::sole()->id)->assertRedirect('/invoices');

        $this->assertSame(0, Invoice::count());
        $this->assertNull($trip->fresh()->invoice_id);
    }

    public function test_invoice_date_and_notes_can_be_edited(): void
    {
        $invoice = Invoice::factory()->create();

        $this->put("/invoices/{$invoice->id}", ['invoice_date' => '2026-12-20', 'notes' => 'اتسلّمت للمحاسب'])
            ->assertRedirect("/invoices/{$invoice->id}");

        $this->assertSame('اتسلّمت للمحاسب', $invoice->fresh()->notes);
    }

    public function test_owner_can_view_invoice(): void
    {
        $customer = Customer::factory()->create(['name' => 'عميل الفاتورة']);
        $invoice = Invoice::factory()->for($customer)->create(['total' => '12345.00']);

        $this->actingAs(User::factory()->owner()->create());
        $this->get('/invoices')->assertOk()->assertSee('عميل الفاتورة');
        $this->get("/invoices/{$invoice->id}")->assertOk()->assertSee('12,345.00')->assertDontSee('إلغاء الفاتورة');
    }
}
