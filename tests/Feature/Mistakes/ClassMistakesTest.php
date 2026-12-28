<?php

namespace Tests\Feature\Mistakes;

use App\Actions\Mistakes\BuildClassMistakes;
use App\Livewire\Classrooms\Mistakes;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseQuestion;
use App\Models\Mistake;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-068: what a class got wrong most, for the teacher going over the work.
 */
class ClassMistakesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Classroom $classroom;

    private SkillExercise $exercise;

    private ExerciseQuestion $easy;

    private ExerciseQuestion $hard;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-04 08:00:00');
        $this->teacher = User::factory()->englishTeacher()->create();
        $this->classroom = Classroom::factory()->taughtBy($this->teacher)->create(['grade' => 6]);
        $this->exercise = SkillExercise::factory()->create();
        $this->easy = ExerciseQuestion::factory()->for($this->exercise, 'exercise')->create(['prompt' => 'Easy one?']);
        $this->hard = ExerciseQuestion::factory()->for($this->exercise, 'exercise')->create(['prompt' => 'Hard one?', 'sort_order' => 2]);
        Assignment::factory()->for($this->exercise, 'exercise')->for($this->classroom)->create();
    }

    private function handIn(string $easy, string $hard, ?User $student = null, array $attributes = []): User
    {
        if ($student === null) {
            $student = User::factory()->student()->create(['name' => 'Lê Văn Bí Mật']);
            $this->classroom->students()->attach($student);
        }

        ExerciseAttempt::factory()->for($student)->for($this->exercise, 'exercise')->create(['answers' => [
            $this->easy->id => ['given' => $easy, 'correct' => $easy === 'On Sunday'],
            $this->hard->id => ['given' => $hard, 'correct' => $hard === 'On Sunday'],
        ], ...$attributes]);

        return $student;
    }

    private function tally(): array
    {
        return app(BuildClassMistakes::class)->handle($this->classroom, $this->exercise->fresh('questions'));
    }

    public function test_questions_are_listed_by_how_many_got_them_wrong_without_names(): void
    {
        $first = $this->handIn('On Sunday', 'On Monday');
        $this->handIn('On Friday', 'On Monday');
        $this->handIn('On Sunday', 'On Friday');
        Mistake::factory()->for($first)->for($this->hard, 'question')->create(['unclear_at' => now()]);

        Livewire::actingAs($this->teacher)->test(Mistakes::class, ['classroom' => $this->classroom])
            ->assertSeeInOrder(['Hard one?', 'Easy one?'])
            ->assertSee(__('mistakes.class_wrong', ['wrong' => 3, 'total' => 3]))
            ->assertSee(__('mistakes.class_unclear', ['count' => 1]))
            ->assertDontSee('Bí Mật');
        $this->assertSame(['On Monday' => 2, 'On Friday' => 1], $this->tally()['questions'][0]['answers']->all());
    }

    public function test_only_the_first_hand_in_of_the_classs_own_students_since_the_notebook_opened_counts(): void
    {
        $student = $this->handIn('On Friday', 'On Sunday', attributes: ['created_at' => '2026-12-01 08:00:00']);
        $this->assertSame(0, $this->tally()['handedIn']);

        $this->handIn('On Sunday', 'On Monday', $student);
        $this->handIn('On Friday', 'On Friday', $student);
        $this->handIn('On Friday', 'On Friday', User::factory()->student()->create());

        $result = $this->tally();
        $this->assertSame(1, $result['handedIn']);
        $this->assertSame(['Hard one?'], $result['questions']->pluck('question.prompt')->all());
    }

    public function test_a_corrected_answer_key_counts_at_once(): void
    {
        $this->handIn('On Sunday', 'On Monday');
        $this->hard->update(['answer' => 'On Monday']);

        $this->assertCount(0, $this->tally()['questions']);
    }

    public function test_only_the_classs_teachers_and_school_leaders_can_open_it(): void
    {
        $url = route('classrooms.mistakes', $this->classroom);

        $this->actingAs($this->teacher)->get($url)->assertOk()->assertSee(__('mistakes.class_no_attempt', ['since' => '28/12/2026']));
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $this->actingAs(User::factory()->englishTeacher()->create())->get($url)->assertForbidden();
        $this->actingAs($this->handIn('On Sunday', 'On Monday'))->get($url)->assertForbidden();
    }

    public function test_a_class_without_assigned_work_says_so(): void
    {
        $empty = Classroom::factory()->taughtBy($this->teacher)->create();

        $this->actingAs($this->teacher)->get(route('classrooms.mistakes', $empty))->assertOk()->assertSee(__('mistakes.class_no_assignment'));
    }
}
