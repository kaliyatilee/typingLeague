<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Packages: plans, their limits and their 1/3/12-month prices. Changes
 * apply to new payments; people who already paid keep what they bought
 * until it ends. Plans are hidden rather than deleted.
 */
class PlanController extends Controller
{
    private const LIMIT_KEYS = ['max_classes', 'max_students_per_class', 'max_students_total', 'max_teachers'];

    public function index(): Response
    {
        $subscribers = Subscription::query()->current()->selectRaw('plan_id, count(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id');

        return Inertia::render('admin/settings/plans', [
            'plans' => Plan::query()->with('prices')->orderBy('audience')->orderBy('sort_order')->get()
                ->map(fn (Plan $plan) => [
                    'id' => $plan->id,
                    'key' => $plan->key,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'audience' => $plan->audience,
                    'free' => $plan->is_free,
                    'builtInFree' => in_array($plan->key, [Plan::FREE_INDIVIDUAL, Plan::FREE_SCHOOL], true),
                    'active' => $plan->is_active,
                    'limits' => $plan->limits,
                    'subscribers' => (int) ($subscribers[$plan->id] ?? 0),
                    'prices' => collect(PlanPrice::PERIODS)->mapWithKeys(function (int $months) use ($plan) {
                        $price = $plan->prices->first(fn (PlanPrice $p) => $p->period_months === $months && $p->is_active);

                        return [$months => $price !== null ? number_format($price->amount_cents / 100, 2, '.', '') : null];
                    })->all(),
                ])->values()->all(),
            'currency' => config('keymaster.payments.currency', 'USD'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:plans,key'],
            'name' => ['required', 'string', 'max:80'],
            'audience' => ['required', Rule::in(['individual', 'school'])],
        ], ['key.regex' => 'Use lowercase letters, numbers and _ (e.g. school_district).']);

        $free = Plan::freeFor((string) $data['audience']);

        $plan = new Plan;
        $plan->forceFill([
            'key' => $data['key'],
            'name' => $data['name'],
            'audience' => $data['audience'],
            'limits' => $free->limits,
            'is_free' => false,
            // Hidden until it has prices and the Owner turns it on.
            'is_active' => false,
            'sort_order' => (int) Plan::query()->max('sort_order') + 1,
        ])->save();

        /** @var User $owner */
        $owner = $request->user();
        $audit->record('plan.created', $plan, new: ['key' => $plan->key], actor: $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Plan {$plan->name} created. Set its limits and prices, then make it available."]);

        return back();
    }

    public function update(Request $request, Plan $plan, AuditLogger $audit): RedirectResponse
    {
        $builtInFree = in_array($plan->key, [Plan::FREE_INDIVIDUAL, Plan::FREE_SCHOOL], true);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'active' => ['boolean'],
            'limits' => ['required', 'array'],
            'limits.max_classes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'limits.max_students_per_class' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'limits.max_students_total' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limits.max_teachers' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'limits.managed_accounts' => ['boolean'],
            'limits.ad_free' => ['boolean'],
            'prices' => $plan->is_free ? ['prohibited'] : ['required', 'array'],
            'prices.1' => ['nullable', 'numeric', 'min:0.5', 'max:100000'],
            'prices.3' => ['nullable', 'numeric', 'min:0.5', 'max:100000'],
            'prices.12' => ['nullable', 'numeric', 'min:0.5', 'max:100000'],
        ], ['prices.prohibited' => 'Free plans have no prices.']);

        $active = (bool) ($data['active'] ?? false);

        if ($builtInFree && ! $active) {
            throw ValidationException::withMessages(['active' => 'The free plans are what everyone falls back to, so they stay available.']);
        }

        /** @var array<int|string, string|int|float|null> $prices */
        $prices = (array) ($data['prices'] ?? []);

        if (! $plan->is_free && $active && array_filter($prices, fn ($v) => $v !== null && $v !== '') === []) {
            throw ValidationException::withMessages(['prices' => 'Give the plan at least one price before making it available.']);
        }

        /** @var array<string, mixed> $limitsInput */
        $limitsInput = $data['limits'];
        $limits = [];

        foreach (self::LIMIT_KEYS as $key) {
            $limits[$key] = isset($limitsInput[$key]) ? (int) $limitsInput[$key] : null;
        }

        $limits['managed_accounts'] = (bool) ($limitsInput['managed_accounts'] ?? false);
        $limits['ad_free'] = (bool) ($limitsInput['ad_free'] ?? false);

        $old = ['name' => $plan->name, 'active' => $plan->is_active, 'limits' => $plan->limits, 'prices' => $plan->prices()->where('is_active', true)->pluck('amount_cents', 'period_months')->all()];

        DB::transaction(function () use ($plan, $data, $active, $limits, $prices) {
            $plan->forceFill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => $active,
                'limits' => $limits,
            ])->save();

            if ($plan->is_free) {
                return;
            }

            foreach (PlanPrice::PERIODS as $months) {
                $value = $prices[$months] ?? null;
                $price = PlanPrice::query()->where('plan_id', $plan->id)->where('period_months', $months)->first();

                if ($value === null || $value === '') {
                    $price?->forceFill(['is_active' => false])->save();

                    continue;
                }

                ($price ?? (new PlanPrice)->forceFill(['plan_id' => $plan->id, 'period_months' => $months, 'currency' => config('keymaster.payments.currency', 'USD')]))
                    ->forceFill(['amount_cents' => (int) round(((float) $value) * 100), 'is_active' => true])
                    ->save();
            }
        });

        /** @var User $owner */
        $owner = $request->user();
        $audit->record('plan.updated', $plan, old: $old, new: [
            'name' => $plan->name,
            'active' => $plan->is_active,
            'limits' => $limits,
            'prices' => $plan->prices()->where('is_active', true)->pluck('amount_cents', 'period_months')->all(),
        ], actor: $owner);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$plan->name} saved. New prices apply to new payments."]);

        return back();
    }
}
