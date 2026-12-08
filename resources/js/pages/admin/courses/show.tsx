import { Form, Head, Link } from '@inertiajs/react';
import { ExternalLink, Plus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { humanise, StatusBadge } from '@/features/admin/status-badge';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { selectClass, textareaClass } from '@/features/classrooms/format';
import { courses, dashboard } from '@/routes/admin';
import { update } from '@/routes/admin/courses';
import { store as storeLesson } from '@/routes/admin/courses/lessons';
import { show as showLesson } from '@/routes/admin/lessons';
import { show as publicCourse } from '@/routes/courses';

type Props = {
    course: {
        id: number;
        slug: string;
        title: string;
        description: string | null;
        level: string;
        status: string;
        sortOrder: number;
    };
    lessons: {
        id: number;
        title: string;
        mode: string;
        status: string;
        sortOrder: number;
        chars: number;
        version: number | null;
    }[];
    levels: string[];
    statuses: string[];
    modes: string[];
};

export default function AdminCourse({
    course,
    lessons,
    levels,
    statuses,
    modes,
}: Props) {
    return (
        <>
            <Head title={course.title} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={course.title}
                    back={{ href: courses().url, label: 'Courses' }}
                    description={<StatusBadge status={course.status} />}
                    actions={
                        course.status === 'published' && (
                            <Button asChild variant="outline">
                                <a
                                    href={publicCourse(course.slug).url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink aria-hidden="true" /> View as
                                    learner
                                </a>
                            </Button>
                        )
                    }
                />

                <Panel title="Course details">
                    <Form
                        {...update.form(course.id)}
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="title">Title</Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            defaultValue={course.title}
                                            required
                                            maxLength={150}
                                        />
                                        <InputError message={errors.title} />
                                    </div>
                                    <div className="grid grid-cols-3 gap-3">
                                        <div className="grid gap-2">
                                            <Label htmlFor="level">Level</Label>
                                            <select
                                                id="level"
                                                name="level"
                                                defaultValue={course.level}
                                                className={selectClass}
                                            >
                                                {levels.map((l) => (
                                                    <option key={l} value={l}>
                                                        {humanise(l)}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="status">
                                                Status
                                            </Label>
                                            <select
                                                id="status"
                                                name="status"
                                                defaultValue={course.status}
                                                className={selectClass}
                                            >
                                                {statuses.map((s) => (
                                                    <option key={s} value={s}>
                                                        {humanise(s)}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="sort_order">
                                                Order
                                            </Label>
                                            <Input
                                                id="sort_order"
                                                name="sort_order"
                                                type="number"
                                                min={0}
                                                defaultValue={course.sortOrder}
                                            />
                                        </div>
                                    </div>
                                </div>
                                <InputError message={errors.status} />
                                <div className="grid gap-2">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        rows={3}
                                        maxLength={2000}
                                        defaultValue={course.description ?? ''}
                                        className={textareaClass}
                                    />
                                </div>
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Save course
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>

                <Panel title="Lessons">
                    {lessons.length === 0 ? (
                        <EmptyState>No lessons yet.</EmptyState>
                    ) : (
                        <ol className="divide-y divide-border text-sm">
                            {lessons.map((l) => (
                                <li key={l.id}>
                                    <Link
                                        href={showLesson(l.id)}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                    >
                                        <span>
                                            <span className="text-muted-foreground tabular-nums">
                                                {l.sortOrder}.
                                            </span>{' '}
                                            <span className="font-medium">
                                                {l.title}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {humanise(l.mode)} · {l.chars}{' '}
                                                characters
                                                {l.version
                                                    ? ` · text v${l.version}`
                                                    : ' · no text yet'}
                                            </span>
                                        </span>
                                        <StatusBadge status={l.status} />
                                    </Link>
                                </li>
                            ))}
                        </ol>
                    )}
                    <Form
                        {...storeLesson.form(course.id)}
                        className="grid gap-3 border-t border-border p-5 sm:grid-cols-[1fr_12rem_auto] sm:items-end"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="lesson_title">
                                        New lesson title
                                    </Label>
                                    <Input
                                        id="lesson_title"
                                        name="title"
                                        required
                                        maxLength={150}
                                    />
                                    <InputError message={errors.title} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="practice_mode">Type</Label>
                                    <select
                                        id="practice_mode"
                                        name="practice_mode"
                                        defaultValue="words"
                                        className={selectClass}
                                    >
                                        {modes.map((m) => (
                                            <option key={m} value={m}>
                                                {humanise(m)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <Button type="submit" disabled={processing}>
                                    <Plus aria-hidden="true" /> Add lesson
                                </Button>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </>
    );
}

AdminCourse.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Courses', href: courses() },
    ],
};
