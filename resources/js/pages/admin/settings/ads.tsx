import { Form, Head } from '@inertiajs/react';
import { Info } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SettingsNav, SourceBadge } from '@/features/admin/settings-nav';
import type { DescribedSetting } from '@/features/admin/settings-nav';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { dashboard, settings } from '@/routes/admin';
import { ads } from '@/routes/admin/settings';
import { update } from '@/routes/admin/settings/ads';

type Props = {
    settings: Record<string, DescribedSetting>;
    mobileConfigUrl: string;
};

const admobFields = [
    ['app_id', 'App ID', 'ca-app-pub-1234567890123456~1234567890'],
    ['banner', 'Banner ad unit', 'ca-app-pub-1234567890123456/1234567890'],
    [
        'interstitial',
        'Interstitial ad unit',
        'ca-app-pub-1234567890123456/1234567890',
    ],
    ['rewarded', 'Rewarded ad unit', 'ca-app-pub-1234567890123456/1234567890'],
] as const;

export default function AdsSettings({ settings: s, mobileConfigUrl }: Props) {
    const text = (key: string) =>
        typeof s[key]?.value === 'string' ? (s[key].value as string) : '';

    const field = (
        key: string,
        label: string,
        placeholder: string,
        errors: Record<string, string>,
    ) => {
        const name = key.replace('.', '_');

        return (
            <div key={key} className="grid gap-2">
                <Label htmlFor={name} className="flex items-center gap-2">
                    {label} <SourceBadge source={s[key].source} />
                </Label>
                <Input
                    id={name}
                    name={name}
                    defaultValue={text(key)}
                    placeholder={placeholder}
                    autoComplete="off"
                    className="font-mono text-xs"
                />
                <InputError message={errors[name]} />
            </div>
        );
    };

    return (
        <>
            <Head title="Ad settings" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Ads"
                    description="Ads are shown only to signed-in adults on free plans who accept ad cookies, never to children, school accounts or paid plans."
                />
                <SettingsNav />

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    transform={(data) => ({
                        ...data,
                        adsense_enabled: data.adsense_enabled ? 1 : 0,
                        admob_enabled: data.admob_enabled ? 1 : 0,
                    })}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Panel title="Website: Google AdSense">
                                <div className="grid gap-4 p-5">
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            name="adsense_enabled"
                                            value="1"
                                            defaultChecked={Boolean(
                                                s['adsense.enabled'].value,
                                            )}
                                        />
                                        Show ads on the website
                                    </label>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        {field(
                                            'adsense.client_id',
                                            'Publisher ID',
                                            'ca-pub-1234567890123456',
                                            errors,
                                        )}
                                        {field(
                                            'adsense.slot_id',
                                            'Ad slot ID',
                                            '1234567890',
                                            errors,
                                        )}
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        From AdSense → Ads → By ad unit →
                                        Display ads. Your site must be approved
                                        in AdSense first.
                                    </p>
                                </div>
                            </Panel>

                            <Panel title="Mobile apps: Google AdMob">
                                <div className="grid gap-4 p-5">
                                    <div className="flex gap-3 rounded-xl border border-border bg-muted/40 p-3 text-sm">
                                        <Info
                                            className="mt-0.5 size-4 shrink-0 text-primary"
                                            aria-hidden="true"
                                        />
                                        <p>
                                            AdMob works only inside Android and
                                            iOS apps, not on the website. These
                                            IDs are stored for the mobile app,
                                            which reads them from{' '}
                                            <code className="break-all">
                                                {mobileConfigUrl}
                                            </code>
                                            . There is no mobile app yet, so
                                            nothing is shown until one is built.
                                        </p>
                                    </div>
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            name="admob_enabled"
                                            value="1"
                                            defaultChecked={Boolean(
                                                s['admob.enabled'].value,
                                            )}
                                        />
                                        Show ads in the mobile apps
                                    </label>
                                    <div className="grid gap-6 lg:grid-cols-2">
                                        {(['android', 'ios'] as const).map(
                                            (platform) => (
                                                <fieldset
                                                    key={platform}
                                                    className="grid gap-3"
                                                >
                                                    <legend className="mb-1 text-sm font-semibold">
                                                        {platform === 'android'
                                                            ? 'Android'
                                                            : 'iPhone / iPad'}
                                                    </legend>
                                                    {admobFields.map(
                                                        ([
                                                            suffix,
                                                            label,
                                                            placeholder,
                                                        ]) =>
                                                            field(
                                                                `admob.${platform}_${suffix}`,
                                                                label,
                                                                placeholder,
                                                                errors,
                                                            ),
                                                    )}
                                                </fieldset>
                                            ),
                                        )}
                                    </div>
                                </div>
                            </Panel>

                            <div>
                                <Button type="submit" disabled={processing}>
                                    Save ad settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AdsSettings.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Settings', href: settings() },
        { title: 'Ads', href: ads() },
    ],
};
