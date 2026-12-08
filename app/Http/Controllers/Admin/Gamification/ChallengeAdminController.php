<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Domain\Admin\AuditLogger;
use App\Domain\Challenges\ChallengeScheduler;
use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\TextPassage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daily, weekly and monthly challenges are created automatically every
 * hour. Admins can change a challenge's passage and rules before people
 * start it, change its title and reward at any time, or archive it.
 */
class ChallengeAdminController extends Controller
{
    public function index(): Response
    {
        $attempts = DB::table('challenge_attempts')
            ->selectRaw('challenge_id, count(*) as attempts, count(distinct user_id) as players')
            ->groupBy('challenge_id')
            ->get()
            ->keyBy('challenge_id');

        return Inertia::render('admin/challenges', [
            'challenges' => Challenge::query()
                ->with('passage:id,title')
                ->orderByDesc('active_from')
                ->limit(60)
                ->get()
                ->map(function (Challenge $c) use ($attempts) {
                    $stats = $attempts->get($c->id);

                    return [
                        'id' => $c->id,
                        'title' => $c->title,
                        'description' => $c->description,
                        'category' => $c->category,
                        'passageId' => $c->text_passage_id,
                        'passageTitle' => $c->passage->title,
                        'durationSeconds' => $c->duration_seconds,
                        'minAccuracy' => (float) $c->min_accuracy,
                        'xpReward' => $c->xp_reward,
                        'activeFrom' => $c->active_from->toISOString(),
                        'expiresAt' => $c->expires_at->toISOString(),
                        'status' => $c->status,
                        'open' => $c->isOpen(),
                        'attempts' => (int) ($stats->attempts ?? 0),
                        'players' => (int) ($stats->players ?? 0),
                    ];
                })->values()->all(),
            'passages' => TextPassage::query()->where('source', 'system')->where('status', 'active')->orderBy('title')->get(['id', 'title', 'char_count'])
                ->map(fn (TextPassage $p) => ['id' => $p->id, 'title' => (string) $p->title, 'chars' => $p->char_count])->values()->all(),
        ]);
    }

    public function generate(ChallengeScheduler $scheduler): RedirectResponse
    {
        $scheduler->ensureCurrent();
        Inertia::flash('toast', ['type' => 'success', 'message' => "This period's daily, weekly and monthly challenges are in place."]);

        return back();
    }

    public function update(Request $request, Challenge $challenge, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'text_passage_id' => ['required', 'integer', Rule::exists('text_passages', 'id')->where('source', 'system')->where('status', 'active')],
            'min_accuracy' => ['required', 'numeric', 'min:50', 'max:100'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $started = DB::table('challenge_attempts')->where('challenge_id', $challenge->id)->exists();

        // Everyone must play the same challenge: once someone has played,
        // the passage and accuracy rule are fixed.
        if ($started && ((int) $data['text_passage_id'] !== $challenge->text_passage_id || (float) $data['min_accuracy'] !== (float) $challenge->min_accuracy)) {
            return back()->withErrors(['text_passage_id' => 'People have already played this challenge, so its passage and accuracy rule cannot change. Archive it instead.']);
        }

        $old = $challenge->only(['title', 'text_passage_id', 'min_accuracy', 'xp_reward', 'status']);
        $challenge->forceFill($data)->save();

        /** @var User $admin */
        $admin = $request->user();
        $audit->record('challenge.updated', $challenge, old: $old, new: $challenge->only(array_keys($old)), actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Challenge saved.']);

        return back();
    }
}
