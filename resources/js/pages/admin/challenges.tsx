import { Form, Head } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { formatDateTime, selectClass } from '@/features/classrooms/format';
import { challenges as challengesRoute, dashboard } from '@/routes/admin';
import { generate, update } from '@/routes/admin/challenges';

type Challenge = {
    id: number;
    title: string;
    description: string | null;
    category: string;
    passageId: number;
    passageTitle: string | null;
    durationSeconds: number;
    minAccuracy: number;
    xpReward: number;
    activeFrom: string;
    expiresAt: string;
    status: string;
    open: boolean;
    attempts: number;
    players: number;
};

type Props = {
    challenges: Challenge[];
    passages: { id: number; title: string; chars: number }[];
};

export default function AdminChallenges({ challenges, passages }: Props) {
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <>
            <Head title="Challenges" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Challenges"
                    description="A daily, weekly and monthly challenge is created automatically every hour. Change one here, or archive it to take it down."
                    actions={
                        <Form
                            {...generate.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    <RefreshCw aria-hidden="true" /> Create
                                    current challenges now
                                </Button>
                            )}
                        </Form>
                    }
                />

                <Panel title="Recent and current">
                    {challenges.length === 0 ? (
                        <EmptyState>
                            No challenges yet. They appear within the hour, or
                            create them now.
                        </EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {challenges.map((c) => (
                                <li key={c.id} className="px-5 py-3">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <span>
                                            <span className="font-medium">
                                                {c.title}
                                            </span>{' '}
                                            <Badge
                                                variant="outline"
                                                className="capitalize"
                                            >
                                                {c.category}
                                            </Badge>{' '}
                                            {c.open && <Badge>Open now</Badge>}
                                            {c.status === 'archived' && (
                                                <Badge variant="secondary">
                                                    Archived
                                                </Badge>
                                            )}
                                            <span className="block text-muted-foreground">
                                                {formatDateTime(c.activeFrom)} –{' '}
                                                {formatDateTime(c.expiresAt)} ·{' '}
                                                {c.passageTitle} ·{' '}
                                                {c.durationSeconds}s at{' '}
                                                {c.minAccuracy}% · {c.xpReward}{' '}
                                                XP · {c.players} players,{' '}
                                                {c.attempts} attempts
                                            </span>
                                        </span>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                setEditing(
                                                    editing === c.id
                                                        ? null
                                                        : c.id,
                                                )
                                            }
                                        >
                                            {editing === c.id
                                                ? 'Close'
                                                : 'Edit'}
                                        </Button>
                                    </div>
                                    {editing === c.id && (
                                        <Form
                                            {...update.form(c.id)}
                                            options={{ preserveScroll: true }}
                                            onSuccess={() => setEditing(null)}
                                            className="mt-3 grid gap-3 rounded-xl border border-border p-4 sm:grid-cols-2"
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <div className="grid gap-1">
                                                        <Label
                                                            htmlFor={`title-${c.id}`}
                                                        >
                                                            Title
                                                        </Label>
                                                        <Input
                                                            id={`title-${c.id}`}
                                                            name="title"
                                                            defaultValue={
                                                                c.title
                                                            }
                                                            required
                                                            maxLength={150}
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.title
                                                            }
                                                        />
                                                    </div>
                                                    <div className="grid gap-1">
                                                        <Label
                                                            htmlFor={`description-${c.id}`}
                                                        >
                                                            Description
                                                        </Label>
                                                        <Input
                                                            id={`description-${c.id}`}
                                                            name="description"
                                                            defaultValue={
                                                                c.description ??
                                                                ''
                                                            }
                                                            maxLength={255}
                                                        />
                                                    </div>
                                                    <div className="grid gap-1">
                                                        <Label
                                                            htmlFor={`passage-${c.id}`}
                                                        >
                                                            Passage
                                                        </Label>
                                                        <select
                                                            id={`passage-${c.id}`}
                                                            name="text_passage_id"
                                                            defaultValue={
                                                                c.passageId
                                                            }
                                                            className={
                                                                selectClass
                                                            }
                                                            disabled={
                                                                c.attempts > 0
                                                            }
                                                        >
                                                            {passages.map(
                                                                (p) => (
                                                                    <option
                                                                        key={
                                                                            p.id
                                                                        }
                                                                        value={
                                                                            p.id
                                                                        }
                                                                    >
                                                                        {
                                                                            p.title
                                                                        }{' '}
                                                                        (
                                                                        {
                                                                            p.chars
                                                                        }{' '}
                                                                        characters)
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        {c.attempts > 0 && (
                                                            <>
                                                                <input
                                                                    type="hidden"
                                                                    name="text_passage_id"
                                                                    value={
                                                                        c.passageId
                                                                    }
                                                                />
                                                                <p className="text-xs text-muted-foreground">
                                                                    Fixed:
                                                                    people have
                                                                    played it.
                                                                </p>
                                                            </>
                                                        )}
                                                        <InputError
                                                            message={
                                                                errors.text_passage_id
                                                            }
                                                        />
                                                    </div>
                                                    <div className="grid grid-cols-3 gap-2">
                                                        <div className="grid gap-1">
                                                            <Label
                                                                htmlFor={`acc-${c.id}`}
                                                            >
                                                                Accuracy %
                                                            </Label>
                                                            <Input
                                                                id={`acc-${c.id}`}
                                                                name="min_accuracy"
                                                                type="number"
                                                                min={50}
                                                                max={100}
                                                                step="0.5"
                                                                defaultValue={
                                                                    c.minAccuracy
                                                                }
                                                                readOnly={
                                                                    c.attempts >
                                                                    0
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                htmlFor={`xp-${c.id}`}
                                                            >
                                                                XP
                                                            </Label>
                                                            <Input
                                                                id={`xp-${c.id}`}
                                                                name="xp_reward"
                                                                type="number"
                                                                min={0}
                                                                max={1000}
                                                                defaultValue={
                                                                    c.xpReward
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                htmlFor={`status-${c.id}`}
                                                            >
                                                                Status
                                                            </Label>
                                                            <select
                                                                id={`status-${c.id}`}
                                                                name="status"
                                                                defaultValue={
                                                                    c.status ===
                                                                    'archived'
                                                                        ? 'archived'
                                                                        : 'active'
                                                                }
                                                                className={
                                                                    selectClass
                                                                }
                                                            >
                                                                <option value="active">
                                                                    Active
                                                                </option>
                                                                <option value="archived">
                                                                    Archived
                                                                </option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div className="sm:col-span-2">
                                                        <Button
                                                            type="submit"
                                                            size="sm"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Save challenge
                                                        </Button>
                                                    </div>
                                                </>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}

AdminChallenges.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Challenges', href: challengesRoute() },
    ],
};
