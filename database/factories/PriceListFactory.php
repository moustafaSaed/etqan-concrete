<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\MixType;
use App\Models\PriceList;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PriceList> */
class PriceListFactory extends Factory
{
    // الافتراضي: سعر للعميل كله (من غير مشروع)
    public function definition(): array
    {
        return [
            'mix_type_id' => MixType::factory(),
            'customer_id' => Customer::factory(),
            'project_id' => null,
            'price' => '900.00',
        ];
    }

    // سعر لمشروع معيّن: PriceList::factory()->forProject($project)->create()
    // بياخد العميل من المشروع نفسه عشان الاتنين يبقوا متطابقين
    public function forProject(Project $project): static
    {
        return $this->state(['project_id' => $project->id, 'customer_id' => $project->customer_id]);
    }
}
