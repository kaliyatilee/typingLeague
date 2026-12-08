import { Head, Link, router } from '@inertiajs/react';
import { humanise, StatusBadge } from '@/features/admin/status-badge';
import { EmptyState, PageHeader } from '@/features/classrooms/components';
import { selectClass } from '@/features/classrooms/format';
import { dashboard, lessons as lessonsRoute } from '@/routes/admin';
import { show } from '@/routes/admin/lessons';

type Props = {
    lessons: {
        id: number;
        title: string;
        course: string;
        courseId: number;
        mode: string;
        status: string;
        chars: number;
    }[];
    courses: { id: number; title: string }[];
    courseId: number | null;
};

export default function AdminLessons({ lessons, courses, courseId }: Props) {
    return (
        <>
            <Head title="Lessons" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Lessons"
                    description="Add new lessons from their course page."
                    actions={
                        <select
                            aria-label="Course"
                            className={selectClass}
                            value={courseId ?? ''}
                            onChange={(e) =>
                                router.get(
                                    lessonsRoute().url,
                                    e.target.value
                                        ? { course: e.target.value }
                                        : {},
                                    { preserveState: true },
                                )
                            }
                        >
                            <option value="">All courses</option>
                            {courses.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.title}
                                </option>
                            ))}
                        </select>
                    }
                />
                <div className="rounded-2xl border border-border bg-card">
                    {lessons.length === 0 ? (
                        <EmptyState>No lessons.</EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {lessons.map((l) => (
                                <li key={l.id}>
                                    <Link
                                        href={show(l.id)}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                    >
                                        <span>
                                            <span className="font-medium">
                                                {l.title}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {l.course} · {humanise(l.mode)}{' '}
                                                · {l.chars} characters
                                            </span>
                                        </span>
                                        <StatusBadge status={l.status} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

AdminLessons.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Lessons', href: lessonsRoute() },
    ],
};
