import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SettingsNav, SourceBadge } from '@/features/admin/settings-nav';
import type { DescribedSetting } from '@/features/admin/settings-nav';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { selectClass } from '@/features/classrooms/format';
import { dashboard, settings } from '@/routes/admin';
import { payments } from '@/routes/admin/settings';
import { destroy, testPaypal, update } from '@/routes/admin/settings/payments';

type Props = {
    settings: Record<string, DescribedSetting>;
    urls: { paynowResult: string; paypalReturn: string };
};

function SecretField({
    id,
    label,
    setting,
    error,
}: {
    id: string;
    label: string;
    setting: DescribedSetting;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id} className="flex items-center gap-2">
                {label} <SourceBadge source={setting.source} />
            </Label>
            <Input
                id={id}
                name={id}
                type="password"
                autoComplete="off"
                placeholder={
                    setting.hint
                        ? `Current: ${setting.hint} (leave blank to keep)`
                        : 'Not set'
                }
            />
            <InputError message={error} />
        </div>
    );
}

function TextField({
    id,
    label,
    setting,
    error,
    hint,
}: {
    id: string;
    label: string;
    setting: DescribedSetting;
    error?: string;
    hint?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id} className="flex items-center gap-2">
                {label} <SourceBadge source={setting.source} />
            </Label>
            <Input
                id={id}
                name={id}
                autoComplete="off"
                defaultValue={
                    typeof setting.value === 'string' ? setting.value : ''
                }
            />
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

export default function PaymentSettings({ settings: s, urls }: Props) {
    const saved = (keys: string[]) =>
        keys.some((k) => s[k]?.source === 'saved');

    return (
        <>
            <Head title="Payment settings" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Payments"
                    description="Keys are stored encrypted. Secrets are never shown again after saving; only their last 4 characters."
                />
                <SettingsNav />

                <Panel title="PayPal">
                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="gateway"
                                    value="paypal"
                                />
                                <p className="text-sm text-muted-foreground">
                                    Create an app at developer.paypal.com → Apps
                                    &amp; Credentials. Use Sandbox keys to test,
                                    then Live keys with the mode set to Live.
                                </p>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        id="paypal_client_id"
                                        label="Client ID"
                                        setting={s['paypal.client_id']}
                                        error={errors.paypal_client_id}
                                    />
                                    <SecretField
                                        id="paypal_secret"
                                        label="Secret"
                                        setting={s['paypal.secret']}
                                        error={errors.paypal_secret}
                                    />
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor="paypal_mode"
                                            className="flex items-center gap-2"
                                        >
                                            Mode{' '}
                                            <SourceBadge
                                                source={s['paypal.mode'].source}
                                            />
                                        </Label>
                                        <select
                                            id="paypal_mode"
                                            name="paypal_mode"
                                            defaultValue={String(
                                                s['paypal.mode'].value ??
                                                    'sandbox',
                                            )}
                                            className={selectClass}
                                        >
                                            <option value="sandbox">
                                                Sandbox (testing)
                                            </option>
                                            <option value="live">
                                                Live (real money)
                                            </option>
                                        </select>
                                        <InputError
                                            message={errors.paypal_mode}
                                        />
                                    </div>
                                </div>
                                <InputError message={errors.paypal} />
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Save PayPal
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                    <div className="flex flex-wrap gap-2 border-t border-border px-5 py-3">
                        <Form
                            {...testPaypal.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing: testing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    size="sm"
                                    disabled={testing}
                                >
                                    Test connection
                                </Button>
                            )}
                        </Form>
                        {saved([
                            'paypal.client_id',
                            'paypal.secret',
                            'paypal.mode',
                        ]) && (
                            <Form
                                {...destroy.form('paypal')}
                                options={{ preserveScroll: true }}
                                onBefore={() =>
                                    window.confirm(
                                        'Remove the PayPal keys saved here? Values in the server .env file will apply, if any.',
                                    )
                                }
                            >
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                >
                                    Remove saved keys
                                </Button>
                            </Form>
                        )}
                    </div>
                </Panel>

                <Panel title="Paynow (EcoCash, OneMoney, cards)">
                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="gateway"
                                    value="paynow"
                                />
                                <p className="text-sm text-muted-foreground">
                                    In Paynow: Receive Payments → New
                                    Integration (choose a USD integration).
                                    Paynow will email the integration key.
                                </p>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        id="paynow_integration_id"
                                        label="Integration ID"
                                        setting={s['paynow.integration_id']}
                                        error={errors.paynow_integration_id}
                                    />
                                    <SecretField
                                        id="paynow_integration_key"
                                        label="Integration key"
                                        setting={s['paynow.integration_key']}
                                        error={errors.paynow_integration_key}
                                    />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Paynow sends payment updates to{' '}
                                    <code className="break-all">
                                        {urls.paynowResult}
                                    </code>
                                    . It must be a public HTTPS address on your
                                    live server.
                                </p>
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Save Paynow
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                    {saved([
                        'paynow.integration_id',
                        'paynow.integration_key',
                    ]) && (
                        <div className="border-t border-border px-5 py-3">
                            <Form
                                {...destroy.form('paynow')}
                                options={{ preserveScroll: true }}
                                onBefore={() =>
                                    window.confirm(
                                        'Remove the Paynow keys saved here? Values in the server .env file will apply, if any.',
                                    )
                                }
                            >
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                >
                                    Remove saved keys
                                </Button>
                            </Form>
                        </div>
                    )}
                </Panel>
            </div>
        </>
    );
}

PaymentSettings.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Settings', href: settings() },
        { title: 'Payments', href: payments() },
    ],
};
