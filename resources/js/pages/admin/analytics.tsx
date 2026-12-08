import { Head } from '@inertiajs/react';
import {
    Activity,
    BadgeCheck,
    CreditCard,
    Gauge,
    School,
    Users,
} from 'lucide-react';
import { StatCard } from '@/components/dashboard/stat-card';
import { money } from '@/features/billing/format';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { analytics, dashboard } from '@/routes/admin';

type Props = {
    days: string[];
    series: {
        signups: number[];
        activeUsers: number[];
        attempts: number[];
        revenueCents: number[];
    };
    totals: {
        users: number;
        students: number;
        teachers: number;
        schools: number;
        classes: number;
        attempts30: number;
        revenue30Cents: number;
        paidSubscriptions: number;
        certificates: number;
        averageWpm: number | null;
        averageAccuracy: number | null;
    };
    courses: { title: string; passes: number; learners: number }[];
};

/** A small bar chart with an accessible summary and per-day tooltips. */
function Bars({
    title,
    values,
    days,
    format = (v: number) => String(v),
}: {
    title: string;
    values: number[];
    days: string[];
    format?: (v: number) => string;
}) {
    const max = Math.max(1, ...values);
    const total = values.reduce((a, b) => a + b, 0);

    return (
        <Panel
            title={title}
            action={
                <span className="text-sm text-muted-foreground">
                    {format(total)} in 30 days
                </span>
            }
        >
            <div className="p-5">
                <div
                    className="flex h-32 items-end gap-[3px]"
                    role="img"
                    aria-label={`${title}: ${format(total)} over the last 30 days, highest ${format(max)} in a day.`}
                >
                    {values.map((v, i) => (
                        <div
                            key={days[i]}
                            className="flex-1 rounded-t bg-primary/70 hover:bg-primary"
                            style={{
                                height: `${v === 0 ? 2 : Math.max(4, (v / max) * 100)}%`,
                            }}
                            title={`${new Date(days[i]).toLocaleDateString(undefined, { day: 'numeric', month: 'short' })}: ${format(v)}`}
                        />
                    ))}
                </div>
                <div className="mt-1 flex justify-between text-xs text-muted-foreground">
                    <span>
                        {new Date(days[0]).toLocaleDateString(undefined, {
                            day: 'numeric',
                            month: 'short',
                        })}
                    </span>
                    <span>Today</span>
                </div>
            </div>
        </Panel>
    );
}

export default function AdminAnalytics({
    days,
    series,
    totals,
    courses,
}: Props) {
    return (
        <>
            <Head title="Analytics" />
            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Analytics"
                    description="The last 30 days (UTC). Only validated typing results count."
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        icon={Users}
                        label="Users"
                        value={String(totals.users)}
                        hint={`${totals.students} students · ${totals.teachers} teachers`}
                    />
                    <StatCard
                        icon={School}
                        label="Schools"
                        value={String(totals.schools)}
                        hint={`${totals.classes} active classes`}
                    />
                    <StatCard
                        icon={CreditCard}
                        label="Revenue (30 days)"
                        value={money(totals.revenue30Cents)}
                        hint={`${totals.paidSubscriptions} paid plans active`}
                        tone="success"
                    />
                    <StatCard
                        icon={Gauge}
                        label="Average speed (30 days)"
                        value={
                            totals.averageWpm !== null
                                ? `${totals.averageWpm} WPM`
                                : '—'
                        }
                        hint={
                            totals.averageAccuracy !== null
                                ? `${totals.averageAccuracy}% accuracy`
                                : undefined
                        }
                    />
                    <StatCard
                        icon={Activity}
                        label="Typing results (30 days)"
                        value={String(totals.attempts30)}
                    />
                    <StatCard
                        icon={BadgeCheck}
                        label="Certificates issued"
                        value={String(totals.certificates)}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Bars
                        title="New sign-ups"
                        values={series.signups}
                        days={days}
                    />
                    <Bars
                        title="People practising"
                        values={series.activeUsers}
                        days={days}
                        format={(v) => `${v}`}
                    />
                    <Bars
                        title="Typing results"
                        values={series.attempts}
                        days={days}
                    />
                    <Bars
                        title="Revenue"
                        values={series.revenueCents}
                        days={days}
                        format={(v) => money(v)}
                    />
                </div>

                <Panel title="Courses">
                    {courses.length === 0 ? (
                        <EmptyState>No published courses.</EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {courses.map((c) => (
                                <li
                                    key={c.title}
                                    className="flex justify-between gap-3 px-5 py-2.5"
                                >
                                    <span>{c.title}</span>
                                    <span className="text-muted-foreground tabular-nums">
                                        {c.learners} learners · {c.passes}{' '}
                                        lessons passed
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}

AdminAnalytics.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Analytics', href: analytics() },
    ],
};
