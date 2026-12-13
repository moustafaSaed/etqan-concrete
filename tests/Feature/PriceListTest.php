<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MixType;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// تيستات شاشة الأسعار الخاصة
class PriceListTest extends TestCase
{
    use RefreshDatabase;

    private MixType $mix;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mix = MixType::factory()->create();
        $this->project = Project::factory()->create();
        $this->actingAs(User::factory()->create());
    }

    public function test_can_add_a_price_for_the_whole_customer(): void
    {
        $this->post('/price-lists', [
            'customer_id' => $this->project->customer_id,
            'project_id' => '', // فاضي = كل مشاريع العميل
            'mix_type_id' => $this->mix->id,
            'price' => '1450.50',
        ])->assertRedirect('/price-lists');

        $priceList = PriceList::sole();
        $this->assertNull($priceList->project_id);
        $this->assertSame('1450.50', $priceList->price);
    }

    public function test_can_add_a_project_price_next_to_customer_price(): void
    {
        // نفس الخلطة: سعر للعميل كله + سعر لمشروع منهم = مسموح (المشروع بيكسب)
        PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id]);

        $this->post('/price-lists', [
            'customer_id' => $this->project->customer_id,
            'project_id' => $this->project->id,
            'mix_type_id' => $this->mix->id,
            'price' => '1400',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, PriceList::count());
    }

    public function test_project_must_belong_to_the_chosen_customer(): void
    {
        $otherCustomer = Customer::factory()->create();

        $this->post('/price-lists', [
            'customer_id' => $otherCustomer->id,
            'project_id' => $this->project->id, // المشروع ده مش تبعه
            'mix_type_id' => $this->mix->id,
            'price' => '1400',
        ])->assertSessionHasErrors(['project_id' => 'المشروع ده مش تبع العميل اللي اخترته.']);
    }

    public function test_same_customer_price_cannot_be_added_twice(): void
    {
        PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id]);

        $this->post('/price-lists', [
            'customer_id' => $this->project->customer_id,
            'mix_type_id' => $this->mix->id,
            'price' => '1400',
        ])->assertSessionHasErrors('mix_type_id');
    }

    public function test_same_project_price_cannot_be_added_twice(): void
    {
        PriceList::factory()->forProject($this->project)->create(['mix_type_id' => $this->mix->id]);

        $this->post('/price-lists', [
            'customer_id' => $this->project->customer_id,
            'project_id' => $this->project->id,
            'mix_type_id' => $this->mix->id,
            'price' => '1400',
        ])->assertSessionHasErrors('mix_type_id');
    }

    public function test_price_can_be_edited_without_being_counted_as_duplicate(): void
    {
        $priceList = PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id]);

        $this->put("/price-lists/{$priceList->id}", [
            'customer_id' => $this->project->customer_id,
            'mix_type_id' => $this->mix->id,
            'price' => '1111.11',
        ])->assertSessionHasNoErrors();

        $this->assertSame('1111.11', $priceList->fresh()->price);
    }

    public function test_price_can_be_deleted(): void
    {
        $priceList = PriceList::factory()->create();

        $this->delete("/price-lists/{$priceList->id}")->assertRedirect('/price-lists');

        $this->assertSame(0, PriceList::count());
    }

    public function test_moving_project_to_another_customer_moves_its_prices(): void
    {
        PriceList::factory()->forProject($this->project)->create(['mix_type_id' => $this->mix->id]);
        $newCustomer = Customer::factory()->create();

        $this->put("/projects/{$this->project->id}", ['customer_id' => $newCustomer->id, 'name' => $this->project->name]);

        $this->assertSame($newCustomer->id, PriceList::sole()->customer_id);
    }

    public function test_customer_page_and_list_show_special_prices(): void
    {
        PriceList::factory()->create(['customer_id' => $this->project->customer_id, 'mix_type_id' => $this->mix->id, 'price' => '1234.00']);

        $this->actingAs(User::factory()->owner()->create());

        $this->get("/customers/{$this->project->customer_id}")->assertOk()->assertSee('1,234.00')->assertSee('كل المشاريع');
        $this->get('/price-lists')->assertOk()->assertSee('1,234.00')->assertSee($this->project->customer->name);
    }
}
