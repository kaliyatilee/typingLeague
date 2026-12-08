import { Form, Head, Link } from '@inertiajs/react';
import { CreditCard, Megaphone, Package, ShieldCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SettingsNav } from '@/features/admin/settings-nav';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { dashboard, settings } from '@/routes/admin';
import { ads, general, payments, plans } from '@/routes/admin/settings';

type Props = {
    general: { certificatePrice: string; certificateMinAccuracy: number };
    status: {
        gateways: string[];
        activePlans: number;
        adsense: boolean;
        admob: boolean;
    };
};

export default function SettingsOverview({ general: values, status }: Props) {
    const cards = [
        {
            icon: Package,
            title: 'Plans & prices',
            text: `${status.activePlans} paid ${status.activePlans === 1 ? 'plan' : 'plans'} on sale. Change limits and 1, 3 and 12-month prices.`,
            href: plans().url,
        },
        {
            icon: CreditCard,
            title: 'Payments',
            text:
                status.gateways.length > 0
                    ? `Taking payments with ${status.gateways.map((g) => (g === 'paypal' ? 'PayPal' : 'Paynow')).join(' and ')}.`
                    : 'No payment method is set up yet. Add your PayPal or Paynow keys.',
            href: payments().url,
        },
        {
            icon: Megaphone,
            title: 'Ads',
            text: `Website ads (AdSense) ${status.adsense ? 'on' : 'off'}; mobile app ads (AdMob) ${status.admob ? 'on' : 'off'}.`,
            href: ads().url,
        },
    ];

    return (
        <>
            <Head title="Settings" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Settings"
                    description={
                        <span className="flex items-center gap-2">
                            <ShieldCheck
                                className="size-4 text-primary"
                                aria-hidden="true"
                            />
                            Owner only. Every change is recorded in the audit
                            log.
                        </span>
                    }
                />
                <SettingsNav />

                <div className="grid gap-4 md:grid-cols-3">
                    {cards.map((card) => (
                        <Link
                            key={card.title}
                            href={card.href}
                            className="rounded-2xl border border-border bg-card p-5 transition-colors hover:border-primary/50"
                        >
                            <card.icon
                                className="size-5 text-primary"
                                aria-hidden="true"
                            />
                            <h2 className="mt-3 font-semibold">{card.title}</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {card.text}
                            </p>
                        </Link>
                    ))}
                </div>

                <Panel title="Certificates">
                    <Form
                        {...general.form()}
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5 sm:grid-cols-3 sm:items-end"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="certificate_price">
                                        Price (USD)
                                    </Label>
                                    <Input
                                        id="certificate_price"
                                        name="certificate_price"
                                        type="number"
                                        step="0.01"
                                        min={0}
                                        defaultValue={values.certificatePrice}
                                        required
                                    />
                                    <InputError
                                        message={errors.certificate_price}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="certificate_min_accuracy">
                                        Minimum accuracy (%)
                                    </Label>
                                    <Input
                                        id="certificate_min_accuracy"
                                        name="certificate_min_accuracy"
                                        type="number"
                                        min={50}
                                        max={100}
                                        defaultValue={
                                            values.certificateMinAccuracy
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            errors.certificate_min_accuracy
                                        }
                                    />
                                </div>
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Save
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </>
    );
}

SettingsOverview.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Settings', href: settings() },
    ],
};
