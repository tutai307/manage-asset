<?php

namespace Tests\Feature\Achievements;

use App\Actions\Achievements\BuildBadgeStats;
use App\Enums\Achievement;
use App\Enums\AwardReason;
use App\Livewire\Achievements\Celebration;
use App\Livewire\Achievements\Index;
use App\Livewire\Achievements\Profile;
use App\Livewire\Classrooms\StudentProgress;
use App\Models\Classroom;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-053 / AM-055 / AM-056: the pop-up, the collection, profiles, teacher badges and statistics.
 */
class BadgePagesTest extends TestCase
{
    use RefreshDatabase;

    private function badge(User $student, Achievement $badge, array $attributes = []): UserAchievement
    {
        return UserAchievement::query()->create(['user_id' => $student->id, 'achievement' => $badge->value, 'earned_at' => now()] + $attributes);
    }

    public function test_the_pop_up_shows_a_new_badge_until_the_student_closes_it(): void
    {
        $student = User::factory()->student()->create();
        $badge = $this->badge($student, Achievement::Streak7);

        Livewire::actingAs($student)->test(Celebration::class)
            ->assertSee(Achievement::Streak7->name())
            ->assertSee(Achievement::Streak7->cheer())
            ->call('dismiss', [$badge->id])
            ->assertDontSee(Achievement::Streak7->name());

        $this->assertNotNull($badge->fresh()->seen_at);
    }

    public function test_many_new_badges_are_shown_as_one_summary(): void
    {
        $student = User::factory()->student()->create();
        foreach ([Achievement::Streak3, Achievement::Streak7, Achievement::Words50, Achievement::FirstCall] as $badge) {
            $this->badge($student, $badge, ['in_feed' => false]);
        }

        Livewire::actingAs($student)->test(Celebration::class)
            ->assertSee(__('achievements.popup_summary_title', ['count' => 4]));
    }

    public function test_a_student_cannot_mark_someone_elses_badge_as_seen(): void
    {
        $student = User::factory()->student()->create();
        $other = $this->badge(User::factory()->student()->create(), Achievement::Streak3);

        Livewire::actingAs($student)->test(Celebration::class)->call('dismiss', [$other->id]);

        $this->assertNull($other->fresh()->seen_at);
    }

    public function test_every_student_page_carries_the_pop_up_and_staff_pages_do_not(): void
    {
        $this->actingAs(User::factory()->student()->create())->get(route('home'))->assertSeeLivewire(Celebration::class);
        $this->actingAs(User::factory()->englishTeacher()->create())->get(route('home'))->assertDontSeeLivewire(Celebration::class);
    }

    public function test_the_collection_shows_earned_locked_and_secret_badges(): void
    {
        $student = User::factory()->student()->create();
        $this->badge($student, Achievement::Streak3);

        $this->actingAs($student)->get(route('achievements.index'))
            ->assertOk()
            ->assertSee(Achievement::Streak3->name())
            ->assertSee(Achievement::Words1000->name())
            ->assertSee(__('achievements.progress', ['value' => 0, 'target' => 1000]))
            ->assertSee(__('achievements.secret_name'))
            ->assertDontSee(Achievement::Comeback->name());

        $this->actingAs(User::factory()->englishTeacher()->create())->get(route('achievements.index'))->assertNotFound();
    }

    public function test_a_student_pins_up_to_three_badges_and_hides_one_from_the_feed(): void
    {
        $student = User::factory()->student()->create();
        $badges = collect([Achievement::Streak3, Achievement::Streak7, Achievement::Words50, Achievement::FirstCall])
            ->map(fn ($badge) => $this->badge($student, $badge));

        $page = Livewire::actingAs($student)->test(Index::class);
        $badges->take(3)->each(fn ($badge) => $page->call('togglePin', $badge->id));
        $page->call('togglePin', $badges[3]->id)->assertDispatched('notify', type: 'error');
        $page->call('toggleFeed', $badges[0]->id);

        $this->assertSame(3, $student->achievements()->whereNotNull('pinned_at')->count());
        $this->assertTrue($badges[0]->fresh()->hidden_by_student);

        $intruder = User::factory()->student()->create();
        Livewire::actingAs($intruder)->test(Index::class)->call('togglePin', $badges[3]->id)->assertForbidden();
    }

    public function test_classmates_see_a_profile_with_streak_and_badges_but_not_hidden_ones(): void
    {
        $classroom = Classroom::factory()->taughtBy()->create();
        [$an, $binh] = User::factory()->student()->count(2)->create();
        $classroom->students()->attach([$an->id, $binh->id]);
        $this->badge($an, Achievement::Streak7, ['pinned_at' => now()]);
        $this->badge($an, Achievement::Words50, ['hidden_by_student' => true]);

        Livewire::actingAs($binh)->test(Profile::class, ['user' => $an])
            ->assertSee($an->name)
            ->assertSee(Achievement::Streak7->name())
            ->assertSee(__('achievements.profile_pinned'))
            ->assertDontSee(Achievement::Words50->name());

        // The student sees their own hidden badge.
        Livewire::actingAs($an)->test(Profile::class, ['user' => $an])->assertSee(Achievement::Words50->name());

        $stranger = User::factory()->student()->create();
        $this->actingAs($stranger)->get(route('classmates.show', $an))->assertForbidden();
    }

    public function test_an_english_teacher_gives_a_badge_once_per_reason_and_a_homeroom_teacher_cannot(): void
    {
        $teacher = User::factory()->teacher()->create();
        $homeroom = User::factory()->teacher()->create();
        $classroom = Classroom::factory()->taughtBy($teacher)->homeroom($homeroom)->create();
        $student = User::factory()->student()->create();
        $classroom->students()->attach($student);

        Livewire::actingAs($teacher)->test(StudentProgress::class, ['classroom' => $classroom, 'student' => $student->id])
            ->call('award', AwardReason::Effort->value)
            ->assertDispatched('notify', type: 'success')
            ->call('award', AwardReason::Effort->value)
            ->assertDispatched('notify', type: 'info');

        $badge = $student->achievements()->sole();
        $this->assertSame(Achievement::TeacherAward, $badge->achievement);
        $this->assertSame(AwardReason::Effort, $badge->awardReason());
        $this->assertTrue($badge->awarder->is($teacher));
        $this->assertTrue($badge->in_feed);

        Livewire::actingAs($homeroom)->test(StudentProgress::class, ['classroom' => $classroom, 'student' => $student->id])
            ->call('award', AwardReason::Helping->value)
            ->assertForbidden();
    }

    public function test_the_staff_dashboard_counts_badges_and_lists_the_most_earned(): void
    {
        $teacher = User::factory()->teacher()->create();
        $classroom = Classroom::factory()->taughtBy($teacher)->create();
        $students = User::factory()->student()->count(3)->create();
        $classroom->students()->attach($students->pluck('id'));
        $students->each(fn ($student) => $this->badge($student, Achievement::Streak3));
        $this->badge($students[0], Achievement::Words50);
        // A student of another class does not count.
        $this->badge(User::factory()->student()->create(), Achievement::Calls100);

        $this->actingAs($teacher)->get(route('home'))
            ->assertOk()
            ->assertSee(__('achievements.stats_title'))
            ->assertSee(Achievement::Streak3->name())
            ->assertDontSee(Achievement::Calls100->name());

        $stats = app(BuildBadgeStats::class)->handle($teacher);
        $this->assertSame([4, 3, 3, 4], [$stats['total'], $stats['students'], $stats['studentCount'], $stats['week']]);
        $this->assertSame([[Achievement::Streak3, 3], [Achievement::Words50, 1]], array_map(fn ($row) => [$row['badge'], $row['count']], $stats['top']));
    }
}
