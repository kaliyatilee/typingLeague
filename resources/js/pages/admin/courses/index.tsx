import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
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
import { courses as coursesRoute, dashboard } from '@/routes/admin';
import { show, store } from '@/routes/admin/courses';

type Course = {
    id: number;
    slug: string;
    title: string;
    level: string;
    status: string;
    sortOrder: number;
    lessons: number;
    publishedLessons: number;
};

export default function AdminCourses({
    courses,
    levels,
}: {
    courses: Course[];
    levels: string[];
}) {
    const [creating, setCreating] = useState(false);

    return (
        <>
            <Head title="Courses" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Courses"
                    description="Learners see published courses, in this order, on the Courses page."
                    actions={
                        !creating && (
                            <Button onClick={() => setCreating(true)}>
                                <Plus aria-hidden="true" /> New course
                            </Button>
                        )
                    }
                />

                {creating && (
                    <Panel title="New course">
                        <Form {...store.form()} className="grid gap-4 p-5">
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="title">Title</Label>
                                            <Input
                                                id="title"
                                                name="title"
                                                required
                                                maxLength={150}
                                                autoFocus
                                            />
                                            <InputError
                                                message={errors.title}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="level">Level</Label>
                                            <select
                                                id="level"
                                                name="level"
                                                className={selectClass}
                                            >
                                                {levels.map((l) => (
                                                    <option key={l} value={l}>
                                                        {humanise(l)}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Description
                                        </Label>
                                        <textarea
                                            id="description"
                                            name="description"
                                            rows={3}
                                            maxLength={2000}
                                            className={textareaClass}
                                        />
                                    </div>
                                    <div className="flex gap-2">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Create draft
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setCreating(false)}
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </Panel>
                )}

                <div className="rounded-2xl border border-border bg-card">
                    {courses.length === 0 ? (
                        <EmptyState>No courses yet.</EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {courses.map((c) => (
                                <li key={c.id}>
                                    <Link
                                        href={show(c.id)}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 hover:bg-muted/50"
                                    >
                                        <span>
                                            <span className="font-medium">
                                                {c.title}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {humanise(c.level)} ·{' '}
                                                {c.publishedLessons} of{' '}
                                                {c.lessons} lessons published ·
                                                order {c.sortOrder}
                                            </span>
                                        </span>
                                        <StatusBadge status={c.status} />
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

AdminCourses.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Courses', href: coursesRoute() },
    ],
};
