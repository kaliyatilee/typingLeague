import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { humanise, StatusBadge } from '@/features/admin/status-badge';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { selectClass, textareaClass } from '@/features/classrooms/format';
import { dashboard, lessons } from '@/routes/admin';
import { show as showCourse } from '@/routes/admin/courses';
import { update } from '@/routes/admin/lessons';

type Lesson = {
    id: number;
    courseId: number;
    courseTitle: string;
    title: string;
    description: string | null;
    instructions: string | null;
    practiceMode: string;
    difficulty: number;
    estimatedMinutes: number;
    passingAccuracy: number;
    targetWpm: number;
    xpReward: number;
    backspaceMode: string;
    timeLimitSeconds: number | null;
    sortOrder: number;
    status: string;
    text: string;
    version: number | null;
    versions: number;
};

export default function AdminLesson({
    lesson,
    modes,
    statuses,
}: {
    lesson: Lesson;
    modes: string[];
    statuses: string[];
}) {
    const [text, setText] = useState(lesson.text);

    const number = (
        name: string,
        label: string,
        value: number | null,
        props: { min?: number; max?: number; step?: string } = {},
        errors: Record<string, string>,
    ) => (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type="number"
                defaultValue={value ?? ''}
                {...props}
            />
            <InputError message={errors[name]} />
        </div>
    );

    return (
        <>
            <Head title={lesson.title} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={lesson.title}
                    back={{
                        href: showCourse(lesson.courseId).url,
                        label: lesson.courseTitle,
                    }}
                    description={<StatusBadge status={lesson.status} />}
                />

                <Form
                    {...update.form(lesson.id)}
                    options={{ preserveScroll: true }}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Panel title="Text to type">
                                <div className="grid gap-2 p-5">
                                    <Label htmlFor="text" className="sr-only">
                                        Text
                                    </Label>
                                    <textarea
                                        id="text"
                                        name="text"
                                        rows={8}
                                        required
                                        minLength={10}
                                        maxLength={5000}
                                        value={text}
                                        onChange={(e) =>
                                            setText(e.target.value)
                                        }
                                        className={`${textareaClass} font-mono`}
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {text.length} characters
                                        {lesson.version
                                            ? ` · currently version ${lesson.version} of ${lesson.versions}`
                                            : ''}
                                        . Changing the text saves a new version;
                                        past results keep the version that was
                                        typed. Smart quotes and unusual
                                        characters are simplified.
                                    </p>
                                    <InputError message={errors.text} />
                                </div>
                            </Panel>

                            <Panel title="Details and rules">
                                <div className="grid gap-4 p-5">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="title">Title</Label>
                                            <Input
                                                id="title"
                                                name="title"
                                                defaultValue={lesson.title}
                                                required
                                                maxLength={150}
                                            />
                                            <InputError
                                                message={errors.title}
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-3">
                                            <div className="grid gap-2">
                                                <Label htmlFor="status">
                                                    Status
                                                </Label>
                                                <select
                                                    id="status"
                                                    name="status"
                                                    defaultValue={lesson.status}
                                                    className={selectClass}
                                                >
                                                    {statuses.map((s) => (
                                                        <option
                                                            key={s}
                                                            value={s}
                                                        >
                                                            {humanise(s)}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="practice_mode">
                                                    Type
                                                </Label>
                                                <select
                                                    id="practice_mode"
                                                    name="practice_mode"
                                                    defaultValue={
                                                        lesson.practiceMode
                                                    }
                                                    className={selectClass}
                                                >
                                                    {modes.map((m) => (
                                                        <option
                                                            key={m}
                                                            value={m}
                                                        >
                                                            {humanise(m)}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Description
                                        </Label>
                                        <textarea
                                            id="description"
                                            name="description"
                                            rows={2}
                                            defaultValue={
                                                lesson.description ?? ''
                                            }
                                            className={textareaClass}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="instructions">
                                            Instructions shown before typing
                                        </Label>
                                        <textarea
                                            id="instructions"
                                            name="instructions"
                                            rows={2}
                                            defaultValue={
                                                lesson.instructions ?? ''
                                            }
                                            className={textareaClass}
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-4">
                                        {number(
                                            'passing_accuracy',
                                            'Pass accuracy (%)',
                                            lesson.passingAccuracy,
                                            { min: 50, max: 100, step: '0.5' },
                                            errors,
                                        )}
                                        {number(
                                            'target_wpm',
                                            'Target WPM (0 = none)',
                                            lesson.targetWpm,
                                            { min: 0, max: 200 },
                                            errors,
                                        )}
                                        {number(
                                            'xp_reward',
                                            'XP reward',
                                            lesson.xpReward,
                                            { min: 0, max: 1000 },
                                            errors,
                                        )}
                                        {number(
                                            'time_limit_seconds',
                                            'Time limit (s, optional)',
                                            lesson.timeLimitSeconds,
                                            { min: 15, max: 1800 },
                                            errors,
                                        )}
                                        {number(
                                            'difficulty',
                                            'Difficulty (1–5)',
                                            lesson.difficulty,
                                            { min: 1, max: 5 },
                                            errors,
                                        )}
                                        {number(
                                            'estimated_minutes',
                                            'Minutes',
                                            lesson.estimatedMinutes,
                                            { min: 1, max: 120 },
                                            errors,
                                        )}
                                        {number(
                                            'sort_order',
                                            'Order in course',
                                            lesson.sortOrder,
                                            { min: 0 },
                                            errors,
                                        )}
                                        <div className="grid gap-2">
                                            <Label htmlFor="backspace_mode">
                                                Backspace
                                            </Label>
                                            <select
                                                id="backspace_mode"
                                                name="backspace_mode"
                                                defaultValue={
                                                    lesson.backspaceMode
                                                }
                                                className={selectClass}
                                            >
                                                <option value="allowed">
                                                    Allowed
                                                </option>
                                                <option value="errors_only">
                                                    Only to fix mistakes
                                                </option>
                                                <option value="blocked">
                                                    Not allowed
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </Panel>

                            <div>
                                <Button type="submit" disabled={processing}>
                                    Save lesson
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AdminLesson.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Lessons', href: lessons() },
    ],
};
