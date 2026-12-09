<?php

namespace Tests\Feature\Achievements;

use App\Actions\Achievements\AwardAchievements;
use App\Actions\Achievements\DateBadgesFromHistory;
use App\Actions\Achievements\MeasureAchievements;
use App\Enums\Achievement;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A badge caught up from earlier practice is dated to the day the student reached it, and posted
 * to the class feed then.
 */
class DateBadgesFromHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function learnedFrom(User $student, string $from, int $count): void
    {
        $start = CarbonImmutable::parse($from);
        DB::table('learning_days')->insert(array_map(fn ($i) => ['user_id' => $student->id, 'day' => $start->addDays($i)->toDateString()], range(0, $count - 1)));
    }

    private function localDay(UserAchievement $badge): string
    {
        return $badge->earned_at->setTimezone(config('app.display_timezone'))->toDateString();
    }

    public function test_a_caught_up_badge_is_dated_to_the_day_it_was_reached_and_posted(): void
    {
        $student = User::factory()->student()->create();
        $this->learnedFrom($student, '2026-08-01', 7);
        $this->learnedFrom($student, '2026-09-10', 2);
        $call = Conversation::factory()->create(['user_id' => $student->id, 'created_at' => '2026-08-05 12:00:00']);
        ConversationMessage::factory()->for($call)->create(['created_at' => '2026-08-05 12:01:00']);
        app(AwardAchievements::class)->handle($student, inFeed: false);

        $this->assertSame(4, app(DateBadgesFromHistory::class)->handle(collect([$student])));

        $badges = $student->achievements()->get()->keyBy(fn ($badge) => $badge->achievement->value);
        $this->assertSame('2026-08-03', $this->localDay($badges['streak_3']));
        $this->assertSame('2026-08-07', $this->localDay($badges['streak_7']));
        $this->assertSame('2026-08-05', $this->localDay($badges['first_call']));
        // 1 August 2026 is a Saturday: the whole weekend is done on the Sunday.
        $this->assertSame('2026-08-02', $this->localDay($badges['weekend_warrior']));
        foreach ($badges as $badge) {
            $this->assertTrue($badge->in_feed);
            // Seen when it was reached: no pile of old pop-ups waits for the student.
            $this->assertTrue($badge->seen_at->equalTo($badge->earned_at));
        }

        // Running again changes nothing.
        $this->assertSame(0, app(DateBadgesFromHistory::class)->handle(collect([$student])));
    }

    public function test_a_badge_earned_live_or_given_by_a_teacher_is_left_alone(): void
    {
        $student = User::factory()->student()->create();
        $this->learnedFrom($student, '2026-08-01', 3);
        $live = UserAchievement::query()->create(['user_id' => $student->id, 'achievement' => Achievement::Streak3, 'reason' => '', 'in_feed' => true, 'earned_at' => '2026-12-01 10:00:00']);
        $award = UserAchievement::query()->create(['user_id' => $student->id, 'achievement' => Achievement::TeacherAward, 'reason' => 'Chăm chỉ', 'awarded_by' => User::factory()->teacher()->create()->id, 'in_feed' => false, 'earned_at' => '2026-12-02 10:00:00']);

        $this->assertSame(0, app(DateBadgesFromHistory::class)->handle(collect([$student])));
        $this->assertSame('2026-12-01 10:00:00', $live->refresh()->earned_at->toDateTimeString());
        $this->assertFalse($award->refresh()->in_feed);
    }

    public function test_measuring_as_of_a_moment_ignores_what_came_after(): void
    {
        $student = User::factory()->student()->create();
        $this->learnedFrom($student, '2026-08-01', 10);
        $call = Conversation::factory()->create(['user_id' => $student->id, 'created_at' => '2026-08-09 12:00:00']);
        ConversationMessage::factory()->for($call)->create();

        $early = app(MeasureAchievements::class)->handle($student, CarbonImmutable::parse('2026-08-04 23:59:59', config('app.display_timezone')));
        $now = app(MeasureAchievements::class)->handle($student);

        $this->assertSame(4, $early['longest_streak']);
        $this->assertSame(0, $early['calls']);
        $this->assertSame(10, $now['longest_streak']);
        $this->assertSame(1, $now['calls']);
    }

    public function test_the_command_dates_only_the_trial_classes(): void
    {
        config(['school.pilot_classes' => ['9G']]);
        $inTrial = User::factory()->student()->create();
        $outside = User::factory()->student()->create();
        Classroom::factory()->create(['name' => '9G', 'grade' => 9])->students()->attach($inTrial);
        Classroom::factory()->create(['name' => '9A', 'grade' => 9])->students()->attach($outside);
        foreach ([$inTrial, $outside] as $student) {
            $this->learnedFrom($student, '2026-08-01', 3);
            app(AwardAchievements::class)->handle($student, inFeed: false);
        }

        $this->artisan('achievements:date-from-history')->assertSuccessful();

        $this->assertTrue($inTrial->achievements()->first()->in_feed);
        $this->assertFalse($outside->achievements()->first()->in_feed);
    }
}
