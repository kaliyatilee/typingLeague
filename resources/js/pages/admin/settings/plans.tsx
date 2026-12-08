import { Form, Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SettingsNav } from '@/features/admin/settings-nav';
import type { Limits } from '@/features/billing/types';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { selectClass } from '@/features/classrooms/format';
import { dashboard, settings } from '@/routes/admin';
import { plans as plansRoute } from '@/routes/admin/settings';
import { store, update } from '@/routes/admin/settings/plans';

type AdminPlan = {
    id: number;
    key: string;
    name: string;
    description: string | null;
    audience: 'individual' | 'school';
    free: boolean;
    builtInFree: boolean;
    active: boolean;
    limits: Limits;
    subscribers: number;
    prices: Record<'1' | '3' | '12', string | null>;
};

const limitFields: {
    key: keyof Limits;
    label: string;
    school?: boolean;
    individual?: boolean;
}[] = [
    { key: 'max_classes', label: 'Classes' },
    { key: 'max_students_per_class', label: 'Students per class' },
    { key: 'max_students_total', label: 'Students in total', school: true },
    { key: 'max_teachers', label: 'Teachers', school: true },
];

function PlanEditor({ plan, currency }: { plan: AdminPlan; currency: string }) {
    const form = useForm({
        name: plan.name,
        description: plan.description ?? '',
        active: plan.active,
        limits: { ...plan.limits },
        prices: {
            1: plan.prices['1'] ?? '',
            3: plan.prices['3'] ?? '',
            12: plan.prices['12'] ?? '',
        } as Record<1 | 3 | 12, string>,
    });

    const setLimit = (key: keyof Limits, value: number | boolean | null) =>
        form.setData('limits', { ...form.data.limits, [key]: value });
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <Panel
            title={plan.name}
            action={
                <span className="flex flex-wrap items-center gap-2 text-xs">
                    <Badge variant="outline">
                        {plan.audience === 'school' ? 'Schools' : 'Individuals'}
                    </Badge>
                    {plan.free && <Badge variant="secondary">Free</Badge>}
                    <Badge variant={plan.active ? 'default' : 'outline'}>
                        {plan.active ? 'On sale' : 'Hidden'}
                    </Badge>
                    <span className="text-muted-foreground">
                        {plan.subscribers} paying now
                    </span>
                </span>
            }
        >
            <form
                className="grid gap-5 p-5"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform((data) => ({
                        ...data,
                        prices: plan.free ? undefined : data.prices,
                    }));
                    form.put(update(plan.id).url, { preserveScroll: true });
                }}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor={`name-${plan.id}`}>Name</Label>
                        <Input
                            id={`name-${plan.id}`}
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            required
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`description-${plan.id}`}>
                            Description
                        </Label>
                        <Input
                            id={`description-${plan.id}`}
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            maxLength={300}
                        />
                    </div>
                </div>

                <fieldset>
                    <legend className="mb-2 text-sm font-medium">
                        Limits (leave empty for unlimited)
                    </legend>
                    <div className="grid gap-3 sm:grid-cols-4">
                        {limitFields
                            .filter(
                                (f) => !f.school || plan.audience === 'school',
                            )
                            .map((f) => (
                                <div key={f.key} className="grid gap-1">
                                    <Label
                                        htmlFor={`${f.key}-${plan.id}`}
                                        className="text-xs"
                                    >
                                        {f.label}
                                    </Label>
                                    <Input
                                        id={`${f.key}-${plan.id}`}
                                        type="number"
                                        min={1}
                                        value={
                                            (form.data.limits[f.key] as
                                                | number
                                                | null) ?? ''
                                        }
                                        placeholder="Unlimited"
                                        onChange={(e) =>
                                            setLimit(
                                                f.key,
                                                e.target.value === ''
                                                    ? null
                                                    : Number(e.target.value),
                                            )
                                        }
                                    />
                                    <InputError
                                        message={errors[`limits.${f.key}`]}
                                    />
                                </div>
                            ))}
                    </div>
                    <div className="mt-3 flex flex-wrap gap-4 text-sm">
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={form.data.limits.managed_accounts}
                                onCheckedChange={(v) =>
                                    setLimit('managed_accounts', v === true)
                                }
                            />
                            Student logins (children without email)
                        </label>
                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={form.data.limits.ad_free}
                                onCheckedChange={(v) =>
                                    setLimit('ad_free', v === true)
                                }
                            />
                            No ads
                        </label>
                    </div>
                </fieldset>

                {!plan.free && (
                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            Prices in {currency} (leave empty to not offer that
                            period)
                        </legend>
                        <div className="grid gap-3 sm:grid-cols-3">
                            {([1, 3, 12] as const).map((months) => (
                                <div key={months} className="grid gap-1">
                                    <Label
                                        htmlFor={`price-${months}-${plan.id}`}
                                        className="text-xs"
                                    >
                                        {months === 1
                                            ? '1 month'
                                            : months === 3
                                              ? '3 months'
                                              : '1 year'}
                                    </Label>
                                    <Input
                                        id={`price-${months}-${plan.id}`}
                                        type="number"
                                        step="0.01"
                                        min={0.5}
                                        value={form.data.prices[months]}
                                        onChange={(e) =>
                                            form.setData('prices', {
                                                ...form.data.prices,
                                                [months]: e.target.value,
                                            })
                                        }
                                    />
                                    <InputError
                                        message={errors[`prices.${months}`]}
                                    />
                                </div>
                            ))}
                        </div>
                        <InputError message={errors.prices} />
                    </fieldset>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={form.data.active}
                            disabled={plan.builtInFree}
                            onCheckedChange={(v) =>
                                form.setData('active', v === true)
                            }
                        />
                        {plan.free
                            ? 'Available (free plans always are)'
                            : 'On sale (shown on Pricing and Billing)'}
                    </label>
                    <InputError message={errors.active} />
                    <Button
                        type="submit"
                        disabled={form.processing || !form.isDirty}
                    >
                        Save {plan.name}
                    </Button>
                </div>
                <p className="text-xs text-muted-foreground">
                    Changes apply to new payments. People who already paid keep
                    what they bought until it ends.
                </p>
            </form>
        </Panel>
    );
}

export default function Plans({
    plans,
    currency,
}: {
    plans: AdminPlan[];
    currency: string;
}) {
    return (
        <>
            <Head title="Plans & prices" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Plans & prices"
                    description="The packages tutors and schools can buy, and what each allows."
                />
                <SettingsNav />

                {plans.map((plan) => (
                    <PlanEditor key={plan.id} plan={plan} currency={currency} />
                ))}

                <Panel title="Add a plan">
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5 sm:grid-cols-4 sm:items-end"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_name">Name</Label>
                                    <Input
                                        id="new_name"
                                        name="name"
                                        required
                                        maxLength={80}
                                        placeholder="School District"
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_key">Code</Label>
                                    <Input
                                        id="new_key"
                                        name="key"
                                        required
                                        maxLength={40}
                                        placeholder="school_district"
                                        className="font-mono"
                                    />
                                    <InputError message={errors.key} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_audience">For</Label>
                                    <select
                                        id="new_audience"
                                        name="audience"
                                        className={selectClass}
                                        defaultValue="school"
                                    >
                                        <option value="school">Schools</option>
                                        <option value="individual">
                                            Individuals
                                        </option>
                                    </select>
                                </div>
                                <Button type="submit" disabled={processing}>
                                    <Plus aria-hidden="true" /> Add plan
                                </Button>
                                <p className="text-xs text-muted-foreground sm:col-span-4">
                                    New plans start hidden with the free plan's
                                    limits. Set their limits and prices above,
                                    then put them on sale.
                                </p>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </>
    );
}

Plans.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Settings', href: settings() },
        { title: 'Plans & prices', href: plansRoute() },
    ],
};
