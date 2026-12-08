<?php

namespace Tests\Feature\Admin;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlansAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->owner()->create())->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function payload(Plan $plan, array $overrides = []): array
    {
        return [
            'name' => $plan->name,
            'description' => $plan->description,
            'active' => true,
            'limits' => $plan->limits,
            'prices' => ['1' => '6.00', '3' => '16.00', '12' => null],
            ...$overrides,
        ];
    }

    public function test_the_owner_changes_prices_and_limits()
    {
        $tutor = Plan::query()->where('key', 'tutor')->firstOrFail();

        $this->put(route('admin.settings.plans.update', $tutor), $this->payload($tutor, [
            'limits' => [...$tutor->limits, 'max_classes' => 20, 'max_students_per_class' => null],
        ]))->assertSessionHasNoErrors();

        $prices = PlanPrice::query()->where('plan_id', $tutor->id)->get()->keyBy('period_months');
        $this->assertSame(600, $prices[1]->amount_cents);
        $this->assertSame(1600, $prices[3]->amount_cents);
        $this->assertFalse($prices[12]->is_active);

        $tutor->refresh();
        $this->assertSame(20, $tutor->limits['max_classes']);
        $this->assertNull($tutor->limits['max_students_per_class']);

        $this->get(route('pages.pricing'))->assertInertia(fn ($p) => $p
            ->where('individualPlans.1.key', 'tutor')
            ->has('individualPlans.1.prices', 2)
            ->where('individualPlans.1.prices.0.amountCents', 600));

        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.updated', 'auditable_id' => $tutor->id]);
    }

    public function test_free_plans_stay_available_and_have_no_prices()
    {
        $free = Plan::query()->where('key', Plan::FREE_INDIVIDUAL)->firstOrFail();

        $this->put(route('admin.settings.plans.update', $free), $this->payload($free, ['active' => false, 'prices' => null]))
            ->assertSessionHasErrors('active');
        $this->put(route('admin.settings.plans.update', $free), $this->payload($free))
            ->assertSessionHasErrors('prices');

        // Raising the free class size is allowed.
        $this->put(route('admin.settings.plans.update', $free), $this->payload($free, [
            'prices' => null,
            'limits' => [...$free->limits, 'max_students_per_class' => 8],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(8, $free->refresh()->limits['max_students_per_class']);
    }

    public function test_new_plans_start_hidden_and_need_a_price_to_go_on_sale()
    {
        $this->post(route('admin.settings.plans.store'), ['key' => 'school_district', 'name' => 'School District', 'audience' => 'school'])
            ->assertSessionHasNoErrors();

        $plan = Plan::query()->where('key', 'school_district')->firstOrFail();
        $this->assertFalse($plan->is_active);
        $this->assertSame(Plan::freeFor('school')->limits, $plan->limits);

        $this->put(route('admin.settings.plans.update', $plan), $this->payload($plan, ['prices' => ['1' => null, '3' => null, '12' => null]]))
            ->assertSessionHasErrors('prices');

        $this->put(route('admin.settings.plans.update', $plan), $this->payload($plan, ['prices' => ['1' => null, '3' => null, '12' => '1500']]))
            ->assertSessionHasNoErrors();

        $this->get(route('pages.pricing'))->assertInertia(fn ($p) => $p->has('schoolPlans', 4));
    }

    public function test_seeding_again_keeps_the_owners_prices()
    {
        $tutor = Plan::query()->where('key', 'tutor')->firstOrFail();
        $this->put(route('admin.settings.plans.update', $tutor), $this->payload($tutor));

        $this->seed(PlanSeeder::class);

        $this->assertSame(600, PlanPrice::query()->where('plan_id', $tutor->id)->where('period_months', 1)->value('amount_cents'));
    }
}
