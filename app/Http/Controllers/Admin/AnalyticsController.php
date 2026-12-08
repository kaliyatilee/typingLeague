<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform analytics for the last 30 days, plus totals. Days are UTC.
 */
class AnalyticsController extends Controller
{
    public function __invoke(): Response
    {
        $from = CarbonImmutable::now('UTC')->startOfDay()->subDays(29);

        $signups = $this->daily($from, DB::table('users')->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, count(*) as n'));
        $attempts = $this->daily($from, DB::table('typing_attempts')->where('created_at', '>=', $from)->where('validation_status', 'valid')
            ->selectRaw('date(created_at) as day, count(*) as n'));
        $activeUsers = $this->daily($from, DB::table('typing_attempts')->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, count(distinct user_id) as n'));
        $revenue = $this->daily($from, DB::table('payments')->where('paid_at', '>=', $from)->where('status', 'paid')
            ->selectRaw('date(paid_at) as day, sum(amount_cents) as n'));

        $roles = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->join('users', 'users.id', '=', 'role_user.user_id')
            ->whereNull('users.deleted_at')
            ->groupBy('roles.name')
            ->selectRaw('roles.name as role, count(*) as n')
            ->pluck('n', 'role');

        $averages = DB::table('typing_attempts')
            ->where('validation_status', 'valid')
            ->where('completed', true)
            ->where('created_at', '>=', $from)
            ->selectRaw('avg(net_wpm) as wpm, avg(accuracy) as accuracy')
            ->first();

        $courses = DB::table('courses')
            ->leftJoin('lessons', 'lessons.course_id', '=', 'courses.id')
            ->leftJoin('lesson_progress', fn ($j) => $j->on('lesson_progress.lesson_id', '=', 'lessons.id')->where('lesson_progress.status', 'passed'))
            ->where('courses.status', 'published')
            ->groupBy('courses.id', 'courses.title', 'courses.sort_order')
            ->orderBy('courses.sort_order')
            ->get(['courses.title', DB::raw('count(lesson_progress.id) as passes'), DB::raw('count(distinct lesson_progress.user_id) as learners')]);

        return Inertia::render('admin/analytics', [
            'days' => array_keys($signups),
            'series' => [
                'signups' => array_values($signups),
                'activeUsers' => array_values($activeUsers),
                'attempts' => array_values($attempts),
                'revenueCents' => array_values($revenue),
            ],
            'totals' => [
                'users' => DB::table('users')->whereNull('deleted_at')->count(),
                'students' => (int) ($roles['student'] ?? 0),
                'teachers' => (int) ($roles['teacher'] ?? 0),
                'schools' => DB::table('schools')->whereNull('deleted_at')->count(),
                'classes' => DB::table('classes')->whereNull('deleted_at')->whereNull('archived_at')->count(),
                'attempts30' => array_sum($attempts),
                'revenue30Cents' => array_sum($revenue),
                'paidSubscriptions' => DB::table('subscriptions')->where('status', 'active')->where('ends_at', '>', now())->count(),
                'certificates' => DB::table('certificates')->count(),
                'averageWpm' => $averages?->wpm !== null ? round((float) $averages->wpm, 1) : null,
                'averageAccuracy' => $averages?->accuracy !== null ? round((float) $averages->accuracy, 1) : null,
            ],
            'courses' => $courses->map(fn (object $c) => [
                'title' => (string) $c->title,
                'passes' => (int) $c->passes,
                'learners' => (int) $c->learners,
            ])->values()->all(),
        ]);
    }

    /**
     * One number per day for the 30 days from $from (zero-filled). The
     * query selects `day` and `n`.
     *
     * @return array<string, int>
     */
    private function daily(CarbonImmutable $from, Builder $query): array
    {
        $rows = $query->groupBy('day')->pluck('n', 'day');
        $out = [];

        for ($i = 0; $i < 30; $i++) {
            $day = $from->addDays($i)->toDateString();
            $out[$day] = (int) ($rows[$day] ?? 0);
        }

        return $out;
    }
}
