import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { formatDate } from '@/features/classrooms/format';
import { cn } from '@/lib/utils';
import { classes as classesRoute, dashboard } from '@/routes/admin';
import { show as classShow } from '@/routes/teacher/classes';

type ClassRow = {
    id: number;
    name: string;
    teacher: string;
    school: string | null;
    students: number;
    joinCode: string;
    archived: boolean;
    createdAt: string | null;
};
type SchoolRow = {
    id: number;
    name: string;
    location: string;
    owner: string | null;
    phone: string | null;
    plan: string;
    paidUntil: string | null;
    teachers: number;
    students: number;
    createdAt: string | null;
};

export default function AdminClasses({
    classes,
    schools,
    search,
}: {
    classes: ClassRow[];
    schools: SchoolRow[];
    search: string;
}) {
    const [tab, setTab] = useState<'classes' | 'schools'>('classes');
    const [term, setTerm] = useState(search);

    return (
        <>
            <Head title="Classes and schools" />
            <div className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Classes and schools"
                    actions={
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                router.get(
                                    classesRoute().url,
                                    term ? { search: term } : {},
                                    { preserveState: true },
                                );
                            }}
                        >
                            <Input
                                aria-label="Search classes, teachers, schools or join codes"
                                placeholder="Search name, teacher, school or code"
                                value={term}
                                onChange={(e) => setTerm(e.target.value)}
                                className="w-72"
                            />
                        </form>
                    }
                />

                <div
                    role="tablist"
                    className="flex gap-1 border-b border-border"
                >
                    {(['classes', 'schools'] as const).map((t) => (
                        <button
                            key={t}
                            role="tab"
                            aria-selected={tab === t}
                            onClick={() => setTab(t)}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm font-medium capitalize',
                                tab === t
                                    ? 'border-primary'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t} (
                            {t === 'classes' ? classes.length : schools.length})
                        </button>
                    ))}
                </div>

                {tab === 'classes' ? (
                    <Panel title="Classes">
                        {classes.length === 0 ? (
                            <EmptyState>No classes found.</EmptyState>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="text-left text-muted-foreground">
                                        <tr className="border-b border-border">
                                            <th
                                                scope="col"
                                                className="px-5 py-2 font-medium"
                                            >
                                                Class
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Teacher
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                School
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Students
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Code
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-5 py-2 font-medium"
                                            >
                                                Created
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {classes.map((c) => (
                                            <tr key={c.id}>
                                                <td className="px-5 py-2.5">
                                                    <Link
                                                        href={classShow(c.id)}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {c.name}
                                                    </Link>{' '}
                                                    {c.archived && (
                                                        <Badge variant="secondary">
                                                            Archived
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    {c.teacher}
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    {c.school ?? '—'}
                                                </td>
                                                <td className="px-3 py-2.5 text-right tabular-nums">
                                                    {c.students}
                                                </td>
                                                <td className="px-3 py-2.5 font-mono text-xs">
                                                    {c.joinCode}
                                                </td>
                                                <td className="px-5 py-2.5 whitespace-nowrap">
                                                    {formatDate(c.createdAt)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </Panel>
                ) : (
                    <Panel title="Schools">
                        {schools.length === 0 ? (
                            <EmptyState>No schools found.</EmptyState>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead className="text-left text-muted-foreground">
                                        <tr className="border-b border-border">
                                            <th
                                                scope="col"
                                                className="px-5 py-2 font-medium"
                                            >
                                                School
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Owner
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Plan
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Teachers
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Students
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-5 py-2 font-medium"
                                            >
                                                ID
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {schools.map((s) => (
                                            <tr key={s.id}>
                                                <td className="px-5 py-2.5">
                                                    <span className="font-medium">
                                                        {s.name}
                                                    </span>
                                                    <span className="block text-xs text-muted-foreground">
                                                        {s.location || '—'}
                                                        {s.phone
                                                            ? ` · ${s.phone}`
                                                            : ''}
                                                    </span>
                                                </td>
                                                <td className="px-3 py-2.5 text-xs">
                                                    {s.owner ?? '—'}
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    {s.plan}
                                                    {s.paidUntil && (
                                                        <span className="block text-xs text-muted-foreground">
                                                            until{' '}
                                                            {formatDate(
                                                                s.paidUntil,
                                                            )}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-2.5 text-right tabular-nums">
                                                    {s.teachers}
                                                </td>
                                                <td className="px-3 py-2.5 text-right tabular-nums">
                                                    {s.students}
                                                </td>
                                                <td
                                                    className="px-5 py-2.5 text-xs text-muted-foreground tabular-nums"
                                                    title="Use this ID when recording a manual payment"
                                                >
                                                    {s.id}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </Panel>
                )}
            </div>
        </>
    );
}

AdminClasses.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Classes', href: classesRoute() },
    ],
};
