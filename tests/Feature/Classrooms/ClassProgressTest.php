<?php

namespace Tests\Feature\Classrooms;

use App\Actions\Classrooms\AssignStaff;
use App\Enums\ClassDuty;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\FlashcardProgress;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * AM-045: English and homeroom teachers follow the learning progress of their class.
 */
class ClassProgressTest extends TestCase
{
    use RefreshDatabase;

    private Classroom $classroom;

    private User $english;

    private User $homeroom;

    private User $student;

    private CurriculumUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = CurriculumUnit::factory()->create(['grade' => 6, 'number' => 1]);
        foreach (range(1, 10) as $i) {
            UnitVocabulary::factory()->for($this->unit, 'unit')->create(['word' => "word{$i}"]);
        }
        CurriculumUnit::factory()->create(['grade' => 6, 'number' => 2]);

        $this->english = User::factory()->englishTeacher()->create();
        $this->homeroom = User::factory()->teacher()->create();
        $this->classroom = Classroom::factory()->taughtBy($this->english)->homeroom($this->homeroom)->create(['grade' => 6]);
        $this->student = User::factory()->student()->create(['name' => 'Nguyễn Thị Hoa']);
        $this->classroom->students()->attach($this->student);
    }

    public function test_class_staff_and_school_leaders_can_see_the_progress(): void
    {
        foreach ([$this->english, $this->homeroom, User::factory()->admin()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('classrooms.progress', $this->classroom))
                ->assertOk()->assertSee('Nguyễn Thị Hoa');
            $this->actingAs($viewer)->get(route('classrooms.student', [$this->classroom, $this->student->id]))
                ->assertOk()->assertSee('Nguyễn Thị Hoa');
        }
    }

    public function test_teachers_of_other_classes_and_students_cannot(): void
    {
        $outsider = User::factory()->englishTeacher()->create();

        foreach ([$outsider, $this->student] as $viewer) {
            $this->actingAs($viewer)->get(route('classrooms.progress', $this->classroom))->assertForbidden();
            $this->actingAs($viewer)->get(route('classrooms.student', [$this->classroom, $this->student->id]))->assertForbidden();
        }
    }

    public function test_a_student_of_another_class_is_not_found(): void
    {
        $other = User::factory()->student()->create();
        Classroom::factory()->create(['grade' => 6])->students()->attach($other);

        $this->actingAs($this->homeroom)->get(route('classrooms.student', [$this->classroom, $other->id]))->assertNotFound();
    }

    public function test_a_teacher_removed_from_the_class_loses_access(): void
    {
        app(AssignStaff::class)->handle($this->classroom, User::factory()->teacher()->create(), ClassDuty::Homeroom);

        $this->actingAs($this->homeroom)->get(route('classrooms.progress', $this->classroom))->assertForbidden();
    }

    public function test_the_figures_are_right(): void
    {
        FlashcardProgress::create([
            'user_id' => $this->student->id,
            'curriculum_unit_id' => $this->unit->id,
            'known' => array_map(fn ($i) => "word{$i}", range(1, 8)),
            'quiz_stars' => 3,
        ]);

        $first = Assignment::factory()->create(['classroom_id' => $this->classroom->id, 'assigned_by' => $this->english->id, 'due_at' => now()->subDay()]);
        $second = Assignment::factory()->create(['classroom_id' => $this->classroom->id, 'assigned_by' => $this->english->id]);
        Assignment::factory()->create(['classroom_id' => $this->classroom->id, 'assigned_by' => $this->english->id]);

        ExerciseAttempt::factory()->create(['user_id' => $this->student->id, 'skill_exercise_id' => $first->skill_exercise_id, 'score' => 2, 'max_score' => 5]);
        ExerciseAttempt::factory()->create(['user_id' => $this->student->id, 'skill_exercise_id' => $first->skill_exercise_id, 'score' => 4, 'max_score' => 5]);
        ExerciseAttempt::factory()->create(['user_id' => $this->student->id, 'skill_exercise_id' => $second->skill_exercise_id, 'score' => 5, 'max_score' => 5]);

        // Units 1/2, 8 words, 2/3 assignments, best marks 4+5 of 10 = 90%.
        $this->actingAs($this->homeroom)->get(route('classrooms.progress', $this->classroom))
            ->assertOk()
            ->assertSeeInOrder(['Nguyễn Thị Hoa', '1/2', '8', '2/3', '90%']);

        $this->actingAs($this->homeroom)->get(route('classrooms.student', [$this->classroom, $this->student->id]))
            ->assertOk()
            ->assertSee('8/10')
            ->assertSee('4/5')
            ->assertSee(__('classrooms.late'))
            ->assertSee(__('classrooms.not_submitted'));
    }

    public function test_what_a_student_wrote_is_never_shown(): void
    {
        $assignment = Assignment::factory()->create(['classroom_id' => $this->classroom->id, 'assigned_by' => $this->english->id]);
        ExerciseAttempt::factory()->create([
            'user_id' => $this->student->id,
            'skill_exercise_id' => $assignment->skill_exercise_id,
            'written_answer' => 'My secret diary sentence',
            'feedback_vi' => 'Nhận xét riêng cho em',
            'answers' => ['q1' => 'private choice text'],
        ]);

        $this->actingAs($this->homeroom)->get(route('classrooms.student', [$this->classroom, $this->student->id]))
            ->assertOk()
            ->assertDontSee('My secret diary sentence')
            ->assertDontSee('Nhận xét riêng cho em')
            ->assertDontSee('private choice text');
    }

    public function test_the_class_page_links_to_the_progress(): void
    {
        $this->actingAs($this->homeroom)->get(route('classrooms.show', $this->classroom))
            ->assertSee(route('classrooms.progress', $this->classroom))
            ->assertSee(route('classrooms.student', [$this->classroom, $this->student->id]));
    }

    public function test_the_class_page_costs_the_same_queries_for_more_students(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            // A fresh user each time, as in real requests: the user remembers its own checks.
            $this->actingAs($this->english->fresh())->get(route('classrooms.progress', $this->classroom))->assertOk();

            return count(DB::getQueryLog());
        };

        $few = $count();
        $this->classroom->students()->attach(User::factory()->student()->count(5)->create());

        $this->assertSame($few, $count());
    }
}
