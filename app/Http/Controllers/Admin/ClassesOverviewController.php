<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\BillingPresenter;
use App\Domain\Billing\Entitlements;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every class and school on the platform, for support and oversight.
 * Admins can open any class (the class policy allows administrators).
 */
class ClassesOverviewController extends Controller
{
    public function __invoke(Request $request, Entitlements $entitlements): Response
    {
        $search = trim((string) $request->query('search', ''));

        $classes = Classroom::query()
            ->with(['teacher:id,name,username', 'school:id,name'])
            ->withCount('students')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('join_code', strtoupper($search))
                ->orWhereHas('teacher', fn ($t) => $t->where('username', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))))
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(fn (Classroom $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'teacher' => $c->teacher->name.' (@'.$c->teacher->username.')',
                'school' => $c->school?->name,
                'students' => (int) $c->getAttribute('students_count'),
                'joinCode' => $c->join_code,
                'archived' => $c->isArchived(),
                'createdAt' => $c->created_at?->toISOString(),
            ])->values()->all();

        $schools = School::query()
            ->with('owner:id,name,email')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(function (School $s) use ($entitlements) {
                $plan = $entitlements->forSchool($s);

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'location' => trim(($s->city ?? '').', '.($s->country ?? ''), ', '),
                    'owner' => $s->owner !== null ? $s->owner->name.' <'.$s->owner->email.'>' : null,
                    'phone' => $s->phone,
                    'plan' => $plan->plan->name,
                    'paidUntil' => $plan->subscription?->ends_at->toISOString(),
                    ...BillingPresenter::schoolUsage($s),
                    'createdAt' => $s->created_at?->toISOString(),
                ];
            })->values()->all();

        return Inertia::render('admin/classes', [
            'classes' => $classes,
            'schools' => $schools,
            'search' => $search,
        ]);
    }
}
