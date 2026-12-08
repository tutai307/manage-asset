<?php

namespace Tests\Feature\Achievements;

use App\Actions\Achievements\AwardAchievements;
use App\Actions\Achievements\MeasureAchievements;
use App\Enums\Achievement;
use App\Enums\Companion;
use App\Enums\SkillType;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\FlashcardProgress;
use App\Models\SkillExercise;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * AM-053: badges are earned from what the student did, never taken back, and given once.
 */
class AwardAchievementsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $days  Y-m-d
     */
    private function learnedOn(User $student, array $days): void
    {
        DB::table('learning_days')->insert(array_map(fn ($day) => ['user_id' => $student->id, 'day' => $day], $days));
    }

    /**
     * @return list<string>
     */
    private function daysFrom(string $from, int $count): array
    {
        $start = CarbonImmutable::parse($from);

        return array_map(fn ($i) => $start->addDays($i)->toDateString(), range(0, $count - 1));
    }

    private function held(User $student): array
    {
        return $student->achievements()->pluck('achievement')->map->value->sort()->values()->all();
    }

    public function test_a_seven_day_streak_earns_both_streak_badges_once(): void
    {
        $student = User::factory()->student()->create();
        $this->learnedOn($student, $this->daysFrom('2026-11-01', 7));

        $given = app(AwardAchievements::class)->handle($student);

        $this->assertEqualsCanonicalizing([Achievement::Streak3, Achievement::Streak7], $given->pluck('achievement')->all());
        $this->assertTrue($given->every(fn (UserAchievement $badge) => $badge->in_feed && $badge->seen_at === null));
        $this->assertCount(0, app(AwardAchievements::class)->handle($student));
        $this->assertSame(2, $student->achievements()->count());
    }

    public function test_a_badge_is_kept_after_the_streak_breaks(): void
    {
        $student = User::factory()->student()->create();
        // The longest run counts, not the current one: three days long ago, nothing since.
        $this->learnedOn($student, $this->daysFrom('2026-01-05', 3));

        app(AwardAchievements::class)->handle($student);

        $this->assertSame(['streak_3'], $this->held($student));
    }

    public function test_coming_back_after_a_week_away_and_whole_weekends_are_secret_badges(): void
    {
        $student = User::factory()->student()->create();
        // Saturday 2026-11-07 and Sunday 2026-11-08, then 9 days away, then three days in a row.
        $this->learnedOn($student, ['2026-11-07', '2026-11-08', ...$this->daysFrom('2026-11-18', 3)]);

        $metrics = app(MeasureAchievements::class)->handle($student);

        $this->assertSame(1, $metrics['weekend']);
        $this->assertSame(1, $metrics['comeback']);

        $this->assertContains('comeback', $this->held(tap($student, fn ($s) => app(AwardAchievements::class)->handle($s))));
    }

    public function test_known_words_calls_with_a_companion_and_self_beat_are_counted(): void
    {
        $student = User::factory()->student()->create();

        FlashcardProgress::query()->create([
            'user_id' => $student->id,
            'curriculum_unit_id' => CurriculumUnit::factory()->create()->id,
            'known' => array_map(fn ($i) => "word{$i}", range(1, 55)),
            'quiz_stars' => 3,
            'best_match_ms' => 25_000,
        ]);

        foreach (range(1, 10) as $i) {
            ConversationMessage::factory()->for(Conversation::factory()->create(['user_id' => $student->id, 'companion' => Companion::Robo]))->create();
        }
        // A call where the student said nothing is not a call.
        Conversation::factory()->create(['user_id' => $student->id]);

        $exercise = SkillExercise::factory()->create(['skill' => SkillType::Reading]);
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'skill_exercise_id' => $exercise->id, 'score' => 4, 'max_score' => 10]);
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'skill_exercise_id' => $exercise->id, 'score' => 9, 'max_score' => 10]);

        $metrics = app(MeasureAchievements::class)->handle($student);

        $this->assertSame(55, $metrics['known_words']);
        $this->assertSame(1, $metrics['fast_match']);
        $this->assertSame(10, $metrics['calls']);
        $this->assertSame(10, $metrics['calls_robo']);
        $this->assertSame(0, $metrics['calls_miu']);
        $this->assertSame(1, $metrics['self_beat']);
        $this->assertSame(1, $metrics['reading_aces']);

        app(AwardAchievements::class)->handle($student);

        foreach (['words_50', 'lightning', 'first_call', 'calls_10', 'buddy_robo', 'self_beat'] as $badge) {
            $this->assertContains($badge, $this->held($student));
        }
        $this->assertNotContains('buddy_miu', $this->held($student));
    }

    public function test_assigned_work_handed_in_before_the_due_date_counts_as_on_time(): void
    {
        $student = User::factory()->student()->create();
        $classroom = Classroom::factory()->taughtBy()->create();
        $classroom->students()->attach($student);

        foreach (range(1, 5) as $i) {
            $exercise = SkillExercise::factory()->create();
            Assignment::factory()->create(['skill_exercise_id' => $exercise->id, 'classroom_id' => $classroom->id, 'due_at' => now()->addDay()]);
            ExerciseAttempt::factory()->create(['user_id' => $student->id, 'skill_exercise_id' => $exercise->id]);
        }
        $late = SkillExercise::factory()->create();
        Assignment::factory()->create(['skill_exercise_id' => $late->id, 'classroom_id' => $classroom->id, 'due_at' => now()->subDays(2)]);
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'skill_exercise_id' => $late->id]);

        $this->assertSame(5, app(MeasureAchievements::class)->handle($student)['on_time']);
    }

    public function test_staff_earn_no_badges(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->learnedOn($teacher, $this->daysFrom('2026-11-01', 7));

        $this->assertCount(0, app(AwardAchievements::class)->handle($teacher));
    }

    public function test_the_launch_backfill_keeps_old_badges_out_of_the_feed_and_runs_once(): void
    {
        $student = User::factory()->student()->create();
        $this->learnedOn($student, $this->daysFrom('2026-10-01', 14));

        $this->artisan('achievements:backfill')->expectsOutput('Badges given: 4')->assertSuccessful();
        $this->artisan('achievements:backfill')->expectsOutput('Badges given: 0')->assertSuccessful();

        $badges = $student->achievements()->get();
        // Three streak badges, and the weekend badge a fortnight always includes.
        $this->assertCount(4, $badges);
        // Out of the feed, but the student still gets the summary pop-up.
        $this->assertTrue($badges->every(fn ($badge) => ! $badge->in_feed && $badge->seen_at === null));
    }

    public function test_awarding_badges_sends_nothing_anywhere(): void
    {
        Http::fake();
        $student = User::factory()->student()->create(['name' => 'Nguyễn Văn An']);
        $this->learnedOn($student, $this->daysFrom('2026-11-01', 3));

        app(AwardAchievements::class)->handle($student);

        Http::assertNothingSent();
    }
}
