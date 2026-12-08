<?php

namespace App\Http\Controllers\Admin\Content;

use App\Domain\Admin\AuditLogger;
use App\Domain\Content\TextNormaliser;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lessons and their text. Saving changed text creates a new version;
 * earlier versions stay so past results still show what was typed.
 */
class LessonAdminController extends Controller
{
    public const MODES = ['home_row', 'top_row', 'bottom_row', 'keys', 'finger_placement', 'words', 'sentences', 'paragraphs', 'numbers', 'punctuation', 'custom'];

    public function index(Request $request): Response
    {
        $courseId = $request->integer('course') ?: null;

        return Inertia::render('admin/lessons/index', [
            'lessons' => Lesson::query()
                ->with(['course:id,title', 'currentContent'])
                ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
                ->orderBy('course_id')
                ->orderBy('sort_order')
                ->limit(500)
                ->get()
                ->map(fn (Lesson $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'course' => $l->course->title,
                    'courseId' => $l->course_id,
                    'mode' => $l->practice_mode,
                    'status' => $l->status,
                    'chars' => $l->currentContent !== null ? $l->currentContent->char_count : 0,
                ])->values()->all(),
            'courses' => Course::query()->orderBy('sort_order')->get(['id', 'title'])
                ->map(fn (Course $c) => ['id' => $c->id, 'title' => $c->title])->values()->all(),
            'courseId' => $courseId,
        ]);
    }

    public function store(Request $request, Course $course, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'practice_mode' => ['required', Rule::in(self::MODES)],
        ]);

        $lesson = new Lesson;
        $lesson->forceFill([
            'course_id' => $course->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($course, (string) $data['title']),
            'practice_mode' => $data['practice_mode'],
            'status' => 'draft',
            'sort_order' => (int) $course->lessons()->max('sort_order') + 1,
        ])->save();

        /** @var User $admin */
        $admin = $request->user();
        $audit->record('lesson.created', $lesson, new: ['title' => $lesson->title], actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lesson created as a draft. Add its text, then publish it.']);

        return redirect()->route('admin.lessons.show', $lesson->id);
    }

    public function show(Lesson $lesson): Response
    {
        $lesson->load(['course', 'currentContent']);

        return Inertia::render('admin/lessons/show', [
            'lesson' => [
                'id' => $lesson->id,
                'courseId' => $lesson->course_id,
                'courseTitle' => $lesson->course->title,
                'courseSlug' => $lesson->course->slug,
                'slug' => $lesson->slug,
                'title' => $lesson->title,
                'description' => $lesson->description,
                'instructions' => $lesson->instructions,
                'practiceMode' => $lesson->practice_mode,
                'difficulty' => $lesson->difficulty,
                'estimatedMinutes' => $lesson->estimated_minutes,
                'passingAccuracy' => (float) $lesson->passing_accuracy,
                'targetWpm' => $lesson->target_wpm,
                'xpReward' => $lesson->xp_reward,
                'backspaceMode' => $lesson->backspace_mode,
                'timeLimitSeconds' => $lesson->time_limit_seconds,
                'sortOrder' => $lesson->sort_order,
                'status' => $lesson->status,
                'text' => $lesson->currentContent->body ?? '',
                'version' => $lesson->currentContent?->version,
                'versions' => $lesson->contents()->count(),
            ],
            'modes' => self::MODES,
            'statuses' => CourseAdminController::STATUSES,
        ]);
    }

    public function update(Request $request, Lesson $lesson, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'practice_mode' => ['required', Rule::in(self::MODES)],
            'difficulty' => ['required', 'integer', 'min:1', 'max:5'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'passing_accuracy' => ['required', 'numeric', 'min:50', 'max:100'],
            'target_wpm' => ['required', 'integer', 'min:0', 'max:200'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:1000'],
            'backspace_mode' => ['required', Rule::in(['allowed', 'blocked', 'errors_only'])],
            'time_limit_seconds' => ['nullable', 'integer', 'min:15', 'max:1800'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'status' => ['required', Rule::in(CourseAdminController::STATUSES)],
            'text' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $text = TextNormaliser::normalise((string) $data['text']);

        if (mb_strlen($text) < 10) {
            return back()->withErrors(['text' => 'The text must be at least 10 characters after removing unsupported characters.']);
        }

        $newVersion = DB::transaction(function () use ($lesson, $data, $text) {
            $lesson->forceFill([
                ...Arr::except($data, ['text']),
                'published_at' => $data['status'] === 'published' ? ($lesson->published_at ?? now()) : $lesson->published_at,
            ])->save();

            $checksum = hash('sha256', $text);
            $current = $lesson->contents()->where('is_current', true)->lockForUpdate()->first();

            if ($current !== null && $current->checksum === $checksum) {
                return null;
            }

            $lesson->contents()->update(['is_current' => false]);
            $content = new LessonContent;
            $content->forceFill([
                'lesson_id' => $lesson->id,
                'version' => (int) $lesson->contents()->max('version') + 1,
                'body' => $text,
                'char_count' => mb_strlen($text),
                'checksum' => $checksum,
                'is_current' => true,
            ])->save();

            return $content->version;
        });

        /** @var User $admin */
        $admin = $request->user();
        $audit->record('lesson.updated', $lesson, new: ['status' => $lesson->status, 'text_version' => $newVersion], actor: $admin);

        Inertia::flash('toast', ['type' => 'success', 'message' => $newVersion !== null
            ? "Lesson saved. The text is now version {$newVersion}."
            : 'Lesson saved.']);

        return back();
    }

    private function uniqueSlug(Course $course, string $title): string
    {
        $base = Str::slug($title) ?: 'lesson';
        $slug = $base;
        $n = 2;

        while (Lesson::withTrashed()->where('course_id', $course->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
