import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader, Panel } from '@/features/classrooms/components';
import { achievements as achievementsRoute, dashboard } from '@/routes/admin';
import { update as updateAchievement } from '@/routes/admin/achievements';
import { update as updateLevel } from '@/routes/admin/levels';
import { update as updateXpRule } from '@/routes/admin/xp-rules';

type Achievement = {
    id: number;
    key: string;
    name: string;
    description: string;
    icon: string;
    criteria: Record<string, unknown>;
    xpReward: number;
    secret: boolean;
    active: boolean;
    earned: number;
};
type XpRule = {
    id: number;
    key: string;
    description: string;
    xpAmount: number;
    dailyCap: number | null;
    active: boolean;
};
type Level = { id: number; number: number; name: string; xpRequired: number };

function describeCriteria(criteria: Record<string, unknown>): string {
    return Object.entries(criteria)
        .map(
            ([k, v]) =>
                `${k.replace(/_/g, ' ')}: ${String(v).replace(/_/g, ' ')}`,
        )
        .join(', ');
}

function AchievementRow({ a }: { a: Achievement }) {
    const form = useForm({
        name: a.name,
        description: a.description,
        xp_reward: a.xpReward,
        is_secret: a.secret,
        is_active: a.active,
    });

    return (
        <li className="px-5 py-4">
            <form
                className="grid gap-3 sm:grid-cols-[1fr_1.5fr_6rem_auto] sm:items-end"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(updateAchievement(a.id).url, {
                        preserveScroll: true,
                    });
                }}
            >
                <div className="grid gap-1">
                    <Label htmlFor={`a-name-${a.id}`} className="text-xs">
                        Name{' '}
                        <span className="text-muted-foreground">
                            · {a.earned} earned
                        </span>
                    </Label>
                    <Input
                        id={`a-name-${a.id}`}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor={`a-desc-${a.id}`} className="text-xs">
                        Description
                    </Label>
                    <Input
                        id={`a-desc-${a.id}`}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        required
                    />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor={`a-xp-${a.id}`} className="text-xs">
                        XP
                    </Label>
                    <Input
                        id={`a-xp-${a.id}`}
                        type="number"
                        min={0}
                        value={form.data.xp_reward}
                        onChange={(e) =>
                            form.setData('xp_reward', Number(e.target.value))
                        }
                    />
                </div>
                <Button
                    type="submit"
                    size="sm"
                    disabled={form.processing || !form.isDirty}
                >
                    Save
                </Button>
                <div className="flex flex-wrap items-center gap-4 text-xs text-muted-foreground sm:col-span-4">
                    <label className="flex items-center gap-2">
                        <Checkbox
                            checked={form.data.is_active}
                            onCheckedChange={(v) =>
                                form.setData('is_active', v === true)
                            }
                        />
                        Active
                    </label>
                    <label className="flex items-center gap-2">
                        <Checkbox
                            checked={form.data.is_secret}
                            onCheckedChange={(v) =>
                                form.setData('is_secret', v === true)
                            }
                        />
                        Secret until earned
                    </label>
                    <span>Earned by: {describeCriteria(a.criteria)}</span>
                </div>
            </form>
        </li>
    );
}

function XpRuleRow({ r }: { r: XpRule }) {
    const form = useForm({
        xp_amount: r.xpAmount,
        daily_cap: r.dailyCap as number | null,
        is_active: r.active,
    });

    return (
        <li className="px-5 py-3">
            <form
                className="grid gap-3 sm:grid-cols-[1.5fr_6rem_8rem_auto_auto] sm:items-end"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(updateXpRule(r.id).url, { preserveScroll: true });
                }}
            >
                <p className="text-sm">
                    {r.description}
                    <span className="block font-mono text-xs text-muted-foreground">
                        {r.key}
                    </span>
                </p>
                <div className="grid gap-1">
                    <Label htmlFor={`x-amt-${r.id}`} className="text-xs">
                        XP
                    </Label>
                    <Input
                        id={`x-amt-${r.id}`}
                        type="number"
                        min={0}
                        value={form.data.xp_amount}
                        onChange={(e) =>
                            form.setData('xp_amount', Number(e.target.value))
                        }
                    />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor={`x-cap-${r.id}`} className="text-xs">
                        Daily cap (XP)
                    </Label>
                    <Input
                        id={`x-cap-${r.id}`}
                        type="number"
                        min={0}
                        placeholder="None"
                        value={form.data.daily_cap ?? ''}
                        onChange={(e) =>
                            form.setData(
                                'daily_cap',
                                e.target.value === ''
                                    ? null
                                    : Number(e.target.value),
                            )
                        }
                    />
                </div>
                <label className="flex items-center gap-2 pb-2 text-xs">
                    <Checkbox
                        checked={form.data.is_active}
                        onCheckedChange={(v) =>
                            form.setData('is_active', v === true)
                        }
                    />
                    Active
                </label>
                <Button
                    type="submit"
                    size="sm"
                    disabled={form.processing || !form.isDirty}
                >
                    Save
                </Button>
            </form>
        </li>
    );
}

function LevelRow({ l }: { l: Level }) {
    const form = useForm({ name: l.name, xp_required: l.xpRequired });

    return (
        <li className="px-5 py-3">
            <form
                className="grid gap-3 sm:grid-cols-[3rem_1fr_8rem_auto] sm:items-end"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(updateLevel(l.id).url, { preserveScroll: true });
                }}
            >
                <span className="pb-2 font-semibold tabular-nums">
                    {l.number}
                </span>
                <div className="grid gap-1">
                    <Label htmlFor={`l-name-${l.id}`} className="text-xs">
                        Name
                    </Label>
                    <Input
                        id={`l-name-${l.id}`}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                        maxLength={50}
                    />
                </div>
                <div className="grid gap-1">
                    <Label htmlFor={`l-xp-${l.id}`} className="text-xs">
                        XP needed
                    </Label>
                    <Input
                        id={`l-xp-${l.id}`}
                        type="number"
                        min={0}
                        value={form.data.xp_required}
                        readOnly={l.number === 1}
                        onChange={(e) =>
                            form.setData('xp_required', Number(e.target.value))
                        }
                    />
                </div>
                <Button
                    type="submit"
                    size="sm"
                    disabled={form.processing || !form.isDirty}
                >
                    Save
                </Button>
                <InputError
                    message={form.errors.xp_required ?? form.errors.name}
                    className="sm:col-span-4"
                />
            </form>
        </li>
    );
}

export default function AdminAchievements({
    achievements,
    xpRules,
    levels,
}: {
    achievements: Achievement[];
    xpRules: XpRule[];
    levels: Level[];
}) {
    return (
        <>
            <Head title="Achievements, XP and levels" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Achievements, XP and levels"
                    description="Changes apply from now on; XP already earned is not recalculated."
                />

                <Panel
                    title="Achievements"
                    action={
                        <Badge variant="outline">{achievements.length}</Badge>
                    }
                >
                    <ul className="divide-y divide-border">
                        {achievements.map((a) => (
                            <AchievementRow key={a.id} a={a} />
                        ))}
                    </ul>
                </Panel>

                <Panel title="XP rules">
                    <ul className="divide-y divide-border">
                        {xpRules.map((r) => (
                            <XpRuleRow key={r.id} r={r} />
                        ))}
                    </ul>
                </Panel>

                <Panel title="Levels">
                    <ul className="divide-y divide-border">
                        {levels.map((l) => (
                            <LevelRow key={l.id} l={l} />
                        ))}
                    </ul>
                </Panel>
            </div>
        </>
    );
}

AdminAchievements.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Achievements', href: achievementsRoute() },
    ],
};
