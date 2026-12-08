import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { settings } from '@/routes/admin';
import { ads, payments, plans } from '@/routes/admin/settings';

const tabs = [
    { title: 'Overview', href: () => settings().url },
    { title: 'Plans & prices', href: () => plans().url },
    { title: 'Payments', href: () => payments().url },
    { title: 'Ads', href: () => ads().url },
];

/** Tabs across the Owner settings pages. */
export function SettingsNav() {
    const { url } = usePage();
    const path = url.split('?')[0];

    return (
        <nav
            aria-label="Settings sections"
            className="flex flex-wrap gap-1 border-b border-border"
        >
            {tabs.map((tab) => {
                const href = tab.href();
                const active = new URL(href, 'http://x').pathname === path;

                return (
                    <Link
                        key={tab.title}
                        href={href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-sm font-medium',
                            active
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {tab.title}
                    </Link>
                );
            })}
        </nav>
    );
}

/** Where a setting's current value comes from. */
export function SourceBadge({ source }: { source: 'saved' | 'env' | 'unset' }) {
    const labels = {
        saved: 'Set here',
        env: 'From server .env',
        unset: 'Not set',
    };

    return (
        <span
            className={cn(
                'rounded-full px-2 py-0.5 text-xs',
                source === 'saved' && 'bg-primary/10 text-primary',
                source === 'env' && 'bg-muted text-muted-foreground',
                source === 'unset' &&
                    'bg-amber-500/15 text-amber-700 dark:text-amber-400',
            )}
        >
            {labels[source]}
        </span>
    );
}

export type DescribedSetting = {
    source: 'saved' | 'env' | 'unset';
    value: string | number | boolean | null;
    hint: string | null;
};
