<?php

namespace App\Http\Controllers\Admin\Content;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Courses: create, edit, order and publish. Courses are archived, never
 * deleted, because progress and results point at their lessons.
 */
class CourseAdminController extends Controller
{
    public const LEVELS = ['fundamentals', 'beginner', 'intermediate', 'advanced'];

    public const STATUSES = ['draft', 'published', 'archived'];

    public function index(): Response
    {
        return Inertia::render('admin/courses/index', [
            'courses' => Course::query()
                ->withCount(['lessons', 'lessons as published_lessons_count' => fn ($q) => $q->where('status', 'published')])
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Course $c) => [
                    'id' => $c->id,
                    'slug' => $c->slug,
                    'title' => $c->title,
                    'level' => $c->level,
                    'status' => $c->status,
                    'sortOrder' => $c->sort_order,
                    'lessons' => (int) $c->getAttribute('lessons_count'),
                    'publishedLessons' => (int) $c->getAttribute('published_lessons_count'),
                ])->values()->all(),
            'levels' => self::LEVELS,
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);

        $course = new Course;
        $course->forceFill([
            ...$data,
            'slug' => $this->uniqueSlug((string) $data['title']),
            'status' => 'draft',
            'sort_order' => (int) Course::query()->max('sort_order') + 1,
        ])->save();

        /** @var User $admin */
        $admin = $request->user();
        $audit->record('course.created', $course, new: ['title' => $course->title], actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Course created as a draft. Add lessons, then publish it.']);

        return redirect()->route('admin.courses.show', $course->id);
    }

    public function show(Course $course): Response
    {
        return Inertia::render('admin/courses/show', [
            'course' => [
                'id' => $course->id,
                'slug' => $course->slug,
                'title' => $course->title,
                'description' => $course->description,
                'level' => $course->level,
                'status' => $course->status,
                'sortOrder' => $course->sort_order,
            ],
            'lessons' => $course->lessons()->withoutGlobalScopes()->with('currentContent')->orderBy('sort_order')->get()
                ->map(fn (Lesson $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'mode' => $l->practice_mode,
                    'status' => $l->status,
                    'sortOrder' => $l->sort_order,
                    'chars' => $l->currentContent !== null ? $l->currentContent->char_count : 0,
                    'version' => $l->currentContent?->version,
                ])->values()->all(),
            'levels' => self::LEVELS,
            'statuses' => self::STATUSES,
            'modes' => LessonAdminController::MODES,
        ]);
    }

    public function update(Request $request, Course $course, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request) + $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        if ($data['status'] === 'published' && ! $course->lessons()->where('status', 'published')->exists()) {
            return back()->withErrors(['status' => 'Publish at least one lesson before publishing the course.']);
        }

        $old = $course->only(['title', 'level', 'status', 'sort_order']);
        $course->forceFill([
            ...$data,
            'published_at' => $data['status'] === 'published' ? ($course->published_at ?? now()) : $course->published_at,
        ])->save();

        /** @var User $admin */
        $admin = $request->user();
        $audit->record('course.updated', $course, old: $old, new: $course->only(['title', 'level', 'status', 'sort_order']), actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Course saved.']);

        return back();
    }

    /**
     * @return array{title: string, description: string|null, level: string}
     */
    private function validated(Request $request): array
    {
        /** @var array{title: string, description: string|null, level: string} */
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'level' => ['required', Rule::in(self::LEVELS)],
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'course';
        $slug = $base;
        $n = 2;

        while (Course::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
