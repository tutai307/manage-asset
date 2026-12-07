<?php

namespace Tests\Feature\Achievements;

use App\Enums\Achievement;
use App\Enums\CheerMessage;
use App\Enums\CheerReaction;
use App\Livewire\Achievements\Feed;
use App\Models\AchievementCheer;
use App\Models\Classroom;
use App\Models\ExerciseAttempt;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-054 / AM-056: classmates congratulate each other with emoji and preset cheers only; staff
 * moderate the feed.
 */
class ClassFeedTest extends TestCase
{
    use RefreshDatabase;

    private Classroom $classroom;

    private User $teacher;

    private User $an;

    private User $binh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->teacher()->create();
        $this->classroom = Classroom::factory()->taughtBy($this->teacher)->create();
        $this->an = User::factory()->student()->create(['name' => 'Trần Thị An']);
        $this->binh = User::factory()->student()->create(['name' => 'Lê Văn Bình']);
        $this->classroom->students()->attach([$this->an->id, $this->binh->id]);
    }

    private function badgeOf(User $student, Achievement $badge = Achievement::Streak7, array $attributes = []): UserAchievement
    {
        return UserAchievement::query()->create(['user_id' => $student->id, 'achievement' => $badge->value, 'earned_at' => now()] + $attributes);
    }

    public function test_a_classmate_sees_the_badge_and_reacts_and_cheers_once_each(): void
    {
        $post = $this->badgeOf($this->an);

        Livewire::actingAs($this->binh)->test(Feed::class)
            ->assertSee('Trần Thị An')
            ->assertSee(Achievement::Streak7->name())
            ->call('react', $post->id, CheerReaction::Clap->value)
            ->call('react', $post->id, CheerReaction::Fire->value)
            ->call('cheer', $post->id, CheerMessage::WellDone->value)
            ->call('cheer', $post->id, CheerMessage::Amazing->value)
            ->assertSee(CheerMessage::Amazing->english());

        $cheers = AchievementCheer::query()->where('user_achievement_id', $post->id)->get();
        $this->assertCount(2, $cheers);
        $this->assertSame(CheerReaction::Fire, $cheers->firstWhere('kind', 'reaction')->reaction());
        $this->assertSame(CheerMessage::Amazing, $cheers->firstWhere('kind', 'cheer')->message());

        // The same emoji again takes the reaction back.
        Livewire::actingAs($this->binh)->test(Feed::class)->call('react', $post->id, CheerReaction::Fire->value);
        $this->assertSame(1, AchievementCheer::query()->count());
    }

    public function test_there_is_no_free_text(): void
    {
        $post = $this->badgeOf($this->an);

        Livewire::actingAs($this->binh)->test(Feed::class)
            ->call('cheer', $post->id, 'You are stupid')
            ->assertStatus(422);

        $this->assertSame(0, AchievementCheer::query()->count());
    }

    public function test_a_student_cannot_cheer_their_own_badge_or_a_stranger(): void
    {
        $own = $this->badgeOf($this->binh);
        $stranger = $this->badgeOf(User::factory()->student()->create());

        Livewire::actingAs($this->binh)->test(Feed::class)->call('react', $own->id, CheerReaction::Clap->value)->assertForbidden();
        Livewire::actingAs($this->binh)->test(Feed::class)->call('react', $stranger->id, CheerReaction::Clap->value)->assertForbidden();
    }

    public function test_hidden_and_launch_badges_stay_out_of_the_feed(): void
    {
        $this->badgeOf($this->an, Achievement::Streak3, ['hidden_by_student' => true]);
        $this->badgeOf($this->an, Achievement::Words50, ['in_feed' => false]);
        $this->badgeOf($this->an, Achievement::FirstCall, ['hidden_by_teacher' => true]);

        Livewire::actingAs($this->binh)->test(Feed::class)
            ->assertDontSee(Achievement::Streak3->name())
            ->assertDontSee(Achievement::Words50->name())
            ->assertDontSee(Achievement::FirstCall->name())
            ->assertSee(__('achievements.feed_empty'));
    }

    public function test_the_feed_shows_badges_and_never_marks(): void
    {
        $this->badgeOf($this->an);
        ExerciseAttempt::factory()->create(['user_id' => $this->an->id, 'score' => 7, 'max_score' => 9]);

        foreach ([route('feed.index'), route('classmates.show', $this->an)] as $page) {
            $this->actingAs($this->binh)->get($page)
                ->assertOk()
                ->assertSee(Achievement::Streak7->name())
                ->assertDontSee('7/9');
        }
    }

    public function test_the_student_sees_new_congratulations_once_and_the_bell_clears(): void
    {
        $post = $this->badgeOf($this->an);
        AchievementCheer::query()->create(['user_achievement_id' => $post->id, 'user_id' => $this->binh->id, 'kind' => 'cheer', 'value' => CheerMessage::ProudOfYou->value]);

        $this->actingAs($this->an)->get(route('achievements.index'))->assertSee(__('achievements.bell_label').': 1', false);

        Livewire::actingAs($this->an)->test(Feed::class)
            ->assertSee(__('achievements.inbox_title'))
            ->assertSee(CheerMessage::ProudOfYou->english());

        $this->assertNotNull($this->an->fresh()->cheers_seen_at);
        $this->travel(1)->minutes();

        Livewire::actingAs($this->an->fresh())->test(Feed::class)->assertDontSee(__('achievements.inbox_title'));
    }

    public function test_a_teacher_hides_a_post_and_turns_congratulations_off(): void
    {
        $post = $this->badgeOf($this->an);

        Livewire::actingAs($this->teacher)->test(Feed::class, ['classroom' => $this->classroom])
            ->assertSee('Trần Thị An')
            ->call('moderate', $post->id)
            ->call('toggleCheers');

        $this->assertTrue($post->fresh()->hidden_by_teacher);
        $this->assertFalse($this->classroom->fresh()->cheers_enabled);

        Livewire::actingAs($this->binh)->test(Feed::class)->assertDontSee(Achievement::Streak7->name());

        $post->update(['hidden_by_teacher' => false]);
        Livewire::actingAs($this->binh)->test(Feed::class)
            ->assertSee(__('achievements.feed_off'))
            ->call('react', $post->id, CheerReaction::Clap->value)
            ->assertForbidden();
    }

    public function test_staff_of_another_class_cannot_moderate(): void
    {
        $post = $this->badgeOf($this->an);
        $other = User::factory()->englishTeacher()->create();

        $this->actingAs($other)->get(route('classrooms.feed', $this->classroom))->assertForbidden();
        Livewire::actingAs($other)->test(Feed::class, ['classroom' => $other->staffedClassrooms()->first()])
            ->call('moderate', $post->id)
            ->assertForbidden();
    }
}
