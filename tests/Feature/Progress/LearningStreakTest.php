<?php

namespace Tests\Feature\Progress;

use App\Actions\Flashcards\SaveFlashcardProgress;
use App\Actions\Progress\BuildStreakRace;
use App\Actions\Progress\CalculateLearningStreak;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\LearningDay;
use App\Models\SkillExercise;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The learning streak counts every kind of practice, and classmates race on it.
 */
class LearningStreakTest extends TestCase
{
    use RefreshDatabase;

    private ?SkillExercise $exercise = null;

    private function practise(User $student, int $daysAgo): void
    {
        $this->exercise ??= SkillExercise::factory()->create();

        ExerciseAttempt::factory()->create([
            'user_id' => $student->id,
            'skill_exercise_id' => $this->exercise->id,
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    public function test_studying_flashcards_starts_a_streak(): void
    {
        $student = User::factory()->student()->create();
        $unit = CurriculumUnit::factory()->create(['grade' => 6]);
        UnitVocabulary::factory()->for($unit, 'unit')->create(['word' => 'school']);

        $this->assertSame(0, app(CalculateLearningStreak::class)->handle($student));

        app(SaveFlashcardProgress::class)->handle($student, $unit, ['school']);

        $this->assertSame(1, app(CalculateLearningStreak::class)->handle($student));
        $this->actingAs($student)->get(route('home'))->assertSee(trans_choice('dashboard.streak', 1, ['count' => 1]));
    }

    public function test_exercises_on_consecutive_days_make_a_streak_and_a_gap_breaks_it(): void
    {
        $student = User::factory()->student()->create();
        foreach ([0, 1, 2, 4] as $daysAgo) {
            $this->practise($student, $daysAgo);
        }
        $this->practise($student, 0);

        $this->assertSame(3, app(CalculateLearningStreak::class)->handle($student));
        $this->assertSame(4, LearningDay::query()->where('user_id', $student->id)->count());
    }

    public function test_a_late_evening_counts_for_that_day_in_vietnam(): void
    {
        $student = User::factory()->student()->create();

        // 23:30 in Hà Nội is 16:30 UTC the same day; 00:30 the next morning is 17:30 UTC.
        $this->travelTo(now(config('app.display_timezone'))->setTime(0, 30));
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'created_at' => now()->subHour()]);
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'created_at' => now()]);

        $this->assertSame(2, app(CalculateLearningStreak::class)->handle($student));
    }

    public function test_classmates_race_on_their_streaks(): void
    {
        $classroom = Classroom::factory()->create(['name' => '6A']);
        [$an, $binh, $chi, $dung, $me] = collect(['An', 'Bình', 'Chi', 'Dũng', 'Em'])
            ->map(fn ($name) => User::factory()->student()->create(['name' => $name]))->all();
        $classroom->students()->attach([$an->id, $binh->id, $chi->id, $dung->id, $me->id]);

        $outsider = User::factory()->student()->create(['name' => 'Lớp khác']);
        Classroom::factory()->create()->students()->attach($outsider);

        foreach ([[$an, 3], [$binh, 5], [$chi, 3], [$me, 1], [$outsider, 9]] as [$student, $days]) {
            foreach (range(0, $days - 1) as $daysAgo) {
                $this->practise($student, $daysAgo);
            }
        }

        $race = app(BuildStreakRace::class)->handle($me);

        $this->assertSame('6A', $race['classroom']);
        $this->assertSame(5, $race['total']);
        $this->assertSame(
            [['Bình', 5, 1], ['An', 3, 2], ['Chi', 3, 2], ['Em', 1, 4]],
            $race['leaders']->map(fn ($row) => [$row['name'], $row['streak'], $row['rank']])->all(),
        );
        $this->assertSame(4, $race['me']['rank']);

        $this->actingAs($me)->get(route('home'))
            ->assertSee(__('dashboard.race_title', ['class' => '6A']))
            ->assertSeeInOrder(['Bình', 'An', 'Chi', 'Em'])
            ->assertDontSee('Lớp khác');
    }

    public function test_a_student_outside_the_leaders_sees_their_own_place(): void
    {
        $classroom = Classroom::factory()->create();
        $me = User::factory()->student()->create();
        $classroom->students()->attach($me);

        foreach (range(1, BuildStreakRace::LEADERS) as $i) {
            $classmate = User::factory()->student()->create();
            $classroom->students()->attach($classmate);
            $this->practise($classmate, 0);
        }

        $this->actingAs($me)->get(route('home'))->assertSee(__('dashboard.race_me_none'));
    }

    public function test_a_student_without_a_class_has_no_race(): void
    {
        $student = User::factory()->student()->create();

        $this->assertNull(app(BuildStreakRace::class)->handle($student));
        $this->actingAs($student)->get(route('home'))->assertOk()->assertDontSee(__('dashboard.race_empty'));
    }
}
