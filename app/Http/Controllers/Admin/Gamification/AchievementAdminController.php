<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Level;
use App\Models\User;
use App\Models\XpRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Achievements (names, rewards, on/off), XP rules and levels. What earns
 * an achievement (its criteria) is defined in code and shown read-only.
 */
class AchievementAdminController extends Controller
{
    public function index(): Response
    {
        $earned = DB::table('user_achievements')->selectRaw('achievement_id, count(*) as n')->groupBy('achievement_id')->pluck('n', 'achievement_id');

        return Inertia::render('admin/achievements', [
            'achievements' => Achievement::query()->orderBy('sort_order')->get()->map(fn (Achievement $a) => [
                'id' => $a->id,
                'key' => $a->key,
                'name' => $a->name,
                'description' => $a->description,
                'icon' => $a->icon,
                'criteria' => $a->criteria,
                'xpReward' => $a->xp_reward,
                'secret' => $a->is_secret,
                'active' => $a->is_active,
                'earned' => (int) ($earned[$a->id] ?? 0),
            ])->values()->all(),
            'xpRules' => XpRule::query()->orderBy('key')->get()->map(fn (XpRule $r) => [
                'id' => $r->id,
                'key' => $r->key,
                'description' => $r->description,
                'xpAmount' => $r->xp_amount,
                'dailyCap' => $r->daily_cap,
                'active' => $r->is_active,
            ])->values()->all(),
            'levels' => Level::query()->orderBy('level_number')->get()->map(fn (Level $l) => [
                'id' => $l->id,
                'number' => $l->level_number,
                'name' => $l->name,
                'xpRequired' => $l->xp_required,
            ])->values()->all(),
        ]);
    }

    public function updateAchievement(Request $request, Achievement $achievement, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:5000'],
            'is_secret' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $this->save($request, $audit, $achievement, 'achievement.updated', $data);

        return back();
    }

    public function updateXpRule(Request $request, XpRule $xpRule, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'xp_amount' => ['required', 'integer', 'min:0', 'max:5000'],
            'daily_cap' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ]);

        $this->save($request, $audit, $xpRule, 'xp_rule.updated', $data);

        return back();
    }

    public function updateLevel(Request $request, Level $level, AuditLogger $audit): RedirectResponse
    {
        $previous = Level::query()->where('level_number', $level->level_number - 1)->value('xp_required');
        $next = Level::query()->where('level_number', $level->level_number + 1)->value('xp_required');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            // Level 1 starts at 0 XP; others must sit between their neighbours.
            'xp_required' => $level->level_number === 1
                ? ['required', 'integer', Rule::in([0])]
                : ['required', 'integer', 'gt:'.(int) $previous, ...($next !== null ? ['lt:'.(int) $next] : []), Rule::unique('levels', 'xp_required')->ignore($level->id)],
        ], [
            'xp_required.in' => 'Level 1 always starts at 0 XP.',
            'xp_required.gt' => 'Must be more than the previous level ('.(int) $previous.' XP).',
            'xp_required.lt' => 'Must be less than the next level ('.(int) $next.' XP).',
        ]);

        $this->save($request, $audit, $level, 'level.updated', $data);

        return back();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(Request $request, AuditLogger $audit, Achievement|XpRule|Level $model, string $action, array $data): void
    {
        $old = $model->only(array_keys($data));
        $model->forceFill($data)->save();

        /** @var User $admin */
        $admin = $request->user();
        $audit->record($action, $model, old: $old, new: $data, actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.']);
    }
}
