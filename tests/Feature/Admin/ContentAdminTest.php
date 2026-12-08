<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Models\Achievement;
use App\Models\Challenge;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\TypingSession;
use App\Models\User;
use App\Models\XpRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContentAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $this->actingAs($admin);

        return $admin;
    }

    /** @return array<string, mixed> */
    private function lessonPayload(array $overrides = []): array
    {
        return [
            'title' => 'Home row warm-up',
            'description' => null,
            'instructions' => 'Keep your fingers on the home row.',
            'practice_mode' => 'home_row',
            'difficulty' => 1,
            'estimated_minutes' => 3,
            'passing_accuracy' => 90,
            'target_wpm' => 10,
            'xp_reward' => 15,
            'backspace_mode' => 'allowed',
            'time_limit_seconds' => null,
            'sort_order' => 1,
            'status' => 'published',
            'text' => 'asdf jkl; asdf jkl; fjfj dkdk',
            ...$overrides,
        ];
    }

    public function test_an_admin_builds_and_publishes_a_course()
    {
        $this->admin();

        $this->post(route('admin.courses.store'), ['title' => 'Typing for Accountants', 'level' => 'intermediate', 'description' => 'Numbers and more.'])
            ->assertRedirect();
        $course = Course::query()->where('title', 'Typing for Accountants')->firstOrFail();
        $this->assertSame('typing-for-accountants', $course->slug);
        $this->assertSame('draft', $course->status);

        // Cannot publish a course with no published lessons.
        $this->put(route('admin.courses.update', $course->id), ['title' => $course->title, 'level' => 'intermediate', 'status' => 'published', 'sort_order' => 9])
            ->assertSessionHasErrors('status');

        $this->post(route('admin.courses.lessons.store', $course->id), ['title' => 'Number row', 'practice_mode' => 'numbers'])->assertRedirect();
        $lesson = Lesson::query()->where('course_id', $course->id)->firstOrFail();

        $this->put(route('admin.lessons.update', $lesson->id), $this->lessonPayload(['title' => 'Number row', 'practice_mode' => 'numbers', 'text' => '123 456 789 0 12 34 56']))
            ->assertSessionHasNoErrors();

        $this->put(route('admin.courses.update', $course->id), ['title' => $course->title, 'level' => 'intermediate', 'status' => 'published', 'sort_order' => 9])
            ->assertSessionHasNoErrors();

        $this->get(route('courses.show', $course->slug))->assertOk();
    }

    public function test_changing_lesson_text_creates_a_new_version()
    {
        $this->admin();
        $lesson = Lesson::query()->published()->with('currentContent')->firstOrFail();
        $before = $lesson->currentContent;

        $this->put(route('admin.lessons.update', $lesson->id), $this->lessonPayload(['text' => $before->body, 'title' => 'Renamed']))->assertSessionHasNoErrors();
        $this->assertSame($before->id, $lesson->fresh()->currentContent->id);

        $this->put(route('admin.lessons.update', $lesson->id), $this->lessonPayload(['text' => 'A brand new sentence to type today.']))->assertSessionHasNoErrors();

        $current = $lesson->fresh()->currentContent;
        $this->assertNotSame($before->id, $current->id);
        $this->assertSame($before->version + 1, $current->version);
        $this->assertDatabaseHas('lesson_content', ['id' => $before->id, 'is_current' => false]);
    }

    public function test_teachers_cannot_manage_content()
    {
        $this->actingAs(User::factory()->withRole(RoleName::Teacher)->create());
        $lesson = Lesson::query()->firstOrFail();

        $this->get(route('admin.courses'))->assertForbidden();
        $this->put(route('admin.lessons.update', $lesson->id), $this->lessonPayload())->assertForbidden();
    }

    public function test_achievements_xp_rules_and_levels_are_editable()
    {
        $this->admin();
        $achievement = Achievement::query()->firstOrFail();
        $rule = XpRule::query()->firstOrFail();

        $this->put(route('admin.achievements.update', $achievement->id), ['name' => 'First Steps!', 'description' => 'Pass your first lesson.', 'xp_reward' => 40, 'is_secret' => false, 'is_active' => false])
            ->assertSessionHasNoErrors();
        $this->assertFalse($achievement->fresh()->is_active);
        $this->assertSame(40, $achievement->fresh()->xp_reward);

        $this->put(route('admin.xp-rules.update', $rule->id), ['xp_amount' => 7, 'daily_cap' => null, 'is_active' => true])->assertSessionHasNoErrors();
        $this->assertNull($rule->fresh()->daily_cap);

        $level2 = Level::query()->where('level_number', 2)->firstOrFail();
        $level3 = Level::query()->where('level_number', 3)->firstOrFail();

        $this->put(route('admin.levels.update', $level2->id), ['name' => 'Home Row Hero', 'xp_required' => $level3->xp_required + 10])
            ->assertSessionHasErrors('xp_required');
        $this->put(route('admin.levels.update', Level::query()->where('level_number', 1)->value('id')), ['name' => 'Beginner', 'xp_required' => 5])
            ->assertSessionHasErrors('xp_required');
        $this->put(route('admin.levels.update', $level2->id), ['name' => 'Home Row Champion', 'xp_required' => 120])->assertSessionHasNoErrors();

        $this->assertSame('Home Row Champion', $level2->fresh()->name);
    }

    public function test_a_played_challenge_keeps_its_passage()
    {
        $admin = $this->admin();
        $this->post(route('admin.challenges.generate'))->assertRedirect();
        $challenge = Challenge::query()->where('category', 'daily')->firstOrFail();
        $other = DB::table('text_passages')->where('source', 'system')->where('id', '!=', $challenge->text_passage_id)->value('id');

        $payload = fn (array $o = []) => ['title' => 'Monday sprint', 'description' => null, 'text_passage_id' => $challenge->text_passage_id, 'min_accuracy' => (float) $challenge->min_accuracy, 'xp_reward' => 50, 'status' => 'active', ...$o];

        $this->put(route('admin.challenges.update', $challenge->id), $payload(['text_passage_id' => $other]))->assertSessionHasNoErrors();
        $challenge->refresh();
        $this->assertSame((int) $other, $challenge->text_passage_id);

        // Someone plays it: the passage is now fixed.
        $session = new TypingSession;
        $session->forceFill([
            'id' => (string) Str::ulid(), 'user_id' => $admin->id, 'context_type' => 'challenge', 'context_id' => $challenge->id,
            'mode' => 'challenge', 'content_type' => 'text_passage', 'content_id' => $other, 'content_body' => 'x',
            'content_checksum' => hash('sha256', 'x'), 'rules' => ['backspace' => 'allowed', 'timeLimitMs' => 60000, 'allowPause' => false],
            'issued_at' => now()->subMinute(), 'expires_at' => now()->addHour(), 'consumed_at' => now(),
        ])->save();
        $attemptId = DB::table('typing_attempts')->insertGetId([
            'user_id' => $admin->id, 'session_id' => $session->id, 'context_type' => 'challenge', 'context_id' => $challenge->id,
            'content_type' => 'text_passage', 'content_id' => $other, 'started_at' => now(), 'ended_at' => now(), 'elapsed_ms' => 60000,
            'chars_typed' => 10, 'chars_correct' => 10, 'chars_incorrect' => 0, 'gross_wpm' => 2, 'net_wpm' => 2, 'accuracy' => 100,
            'completed' => true, 'validation_status' => 'valid',
        ]);
        DB::table('challenge_attempts')->insert(['challenge_id' => $challenge->id, 'user_id' => $admin->id, 'typing_attempt_id' => $attemptId, 'qualified' => true]);

        $first = DB::table('text_passages')->where('source', 'system')->whereNotIn('id', [$other])->value('id');
        $this->put(route('admin.challenges.update', $challenge->id), $payload(['text_passage_id' => $first]))->assertSessionHasErrors('text_passage_id');
        $this->put(route('admin.challenges.update', $challenge->id), $payload(['text_passage_id' => $other, 'status' => 'archived']))->assertSessionHasNoErrors();

        $this->assertSame('archived', $challenge->fresh()->status);
    }

    public function test_admin_overview_pages_render()
    {
        $this->admin();

        $this->get(route('admin.classes', ['search' => 'nothing']))->assertInertia(fn ($p) => $p->component('admin/classes')->where('search', 'nothing'));
        $this->get(route('admin.analytics'))->assertInertia(fn ($p) => $p->component('admin/analytics')->has('days', 30)->has('series.signups', 30));
        $this->get(route('admin.lessons', ['course' => Course::query()->value('id')]))->assertInertia(fn ($p) => $p->component('admin/lessons/index'));
    }
}
