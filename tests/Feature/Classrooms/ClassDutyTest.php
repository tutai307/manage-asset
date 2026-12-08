<?php

namespace Tests\Feature\Classrooms;

use App\Enums\ClassDuty;
use App\Enums\TopicStatus;
use App\Livewire\Assignments\AssignPanel;
use App\Livewire\Classrooms\Index;
use App\Livewire\Classrooms\Show;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-043: rights in a class come from the duty held in that class.
 */
class ClassDutyTest extends TestCase
{
    use RefreshDatabase;

    private Classroom $classroom;

    private User $english;

    private User $homeroom;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->english = User::factory()->teacher()->create(['name' => 'Cô Hoa']);
        $this->homeroom = User::factory()->teacher()->create(['name' => 'Thầy Minh']);
        $this->classroom = Classroom::factory()->taughtBy($this->english)->homeroom($this->homeroom)->create(['name' => '7A', 'grade' => 7]);
        $this->student = User::factory()->student()->create();
        $this->classroom->students()->attach($this->student);
    }

    private function assignment(): Assignment
    {
        $exercise = SkillExercise::factory()->create(['owner_id' => $this->english->id, 'status' => TopicStatus::Draft, 'title_vi' => 'Đề tuần 5']);

        return Assignment::factory()->create([
            'skill_exercise_id' => $exercise->id,
            'classroom_id' => $this->classroom->id,
            'assigned_by' => $this->english->id,
        ]);
    }

    public function test_a_teacher_sees_only_the_classes_they_are_assigned_to_with_their_duty(): void
    {
        Classroom::factory()->taughtBy()->create(['name' => '9C']);

        Livewire::actingAs($this->homeroom)
            ->test(Index::class)
            ->assertSee('7A')
            ->assertSee(ClassDuty::Homeroom->label())
            ->assertDontSee('9C');
    }

    public function test_the_homeroom_teacher_only_looks(): void
    {
        $this->assertTrue(Gate::forUser($this->homeroom)->allows('view', $this->classroom));
        $this->assertTrue(Gate::forUser($this->homeroom)->allows('viewProgress', $this->classroom));
        $this->assertFalse(Gate::forUser($this->homeroom)->allows('teach', $this->classroom));
        $this->assertFalse(Gate::forUser($this->homeroom)->allows('manageStudents', $this->classroom));
        $this->assertFalse($this->homeroom->teachesEnglish());

        Livewire::actingAs($this->homeroom)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->assertOk()
            ->assertSee(__('classrooms.homeroom_view_only'))
            ->assertDontSee(__('classrooms.add_students_button'))
            ->assertDontSee(__('classrooms.reset_password'));

        Livewire::actingAs($this->homeroom)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('studentNames', 'Nguyễn Văn Mới')
            ->call('addStudents')
            ->assertForbidden();

        $unit = CurriculumUnit::factory()->create(['grade' => 7, 'number' => 3]);
        Livewire::actingAs($this->homeroom)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('setCurrentUnit', (string) $unit->id)
            ->assertForbidden();

        Livewire::actingAs($this->homeroom)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('resetPassword', $this->student->id)
            ->assertForbidden();

        $this->assertNull($this->classroom->fresh()->current_unit_id);
    }

    public function test_the_homeroom_teacher_sees_assignment_results_but_cannot_withdraw_or_author(): void
    {
        $assignment = $this->assignment();

        $this->actingAs($this->homeroom)->get(route('assignments.show', $assignment))->assertOk();
        $this->assertFalse(Gate::forUser($this->homeroom)->allows('delete', $assignment));
        $this->assertFalse(Gate::forUser($this->homeroom)->allows('create', SkillExercise::class));

        Livewire::actingAs($this->homeroom)
            ->test(AssignPanel::class, ['exerciseId' => $assignment->skill_exercise_id])
            ->assertForbidden();

        $this->assertModelExists($assignment);
    }

    public function test_the_english_teacher_teaches_and_manages_students(): void
    {
        $this->assertTrue(Gate::forUser($this->english)->allows('teach', $this->classroom));
        $this->assertTrue(Gate::forUser($this->english)->allows('manageStudents', $this->classroom));
        $this->assertTrue($this->english->teachesEnglish());
        $this->assertFalse(Gate::forUser($this->english)->allows('create', Classroom::class));

        Livewire::actingAs($this->english)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('studentNames', 'Nguyễn Văn Mới')
            ->call('addStudents')
            ->assertHasNoErrors();

        $this->assertSame(2, $this->classroom->students()->count());
    }

    public function test_english_rights_win_when_one_person_holds_both_duties(): void
    {
        $this->classroom->staff()->attach($this->homeroom, ['duty' => ClassDuty::EnglishTeacher->value]);

        $this->assertTrue(Gate::forUser($this->homeroom)->allows('teach', $this->classroom));
        $this->assertTrue(Gate::forUser($this->homeroom)->allows('manageStudents', $this->classroom));
    }

    public function test_several_english_teachers_have_the_same_rights(): void
    {
        $second = User::factory()->teacher()->create();
        $this->classroom->staff()->attach($second, ['duty' => ClassDuty::EnglishTeacher->value]);
        $assignment = $this->assignment();

        $this->assertTrue(Gate::forUser($second)->allows('teach', $this->classroom));
        $this->assertTrue(Gate::forUser($second)->allows('delete', $assignment));
    }

    public function test_a_teacher_without_a_duty_in_the_class_is_refused(): void
    {
        $outsider = User::factory()->teacher()->create();

        Livewire::actingAs($outsider)->test(Show::class, ['classroom' => $this->classroom])->assertForbidden();
        $this->assertFalse(Gate::forUser($outsider)->allows('viewProgress', $this->classroom));
    }

    public function test_the_school_leader_can_do_everything_in_every_class(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['view', 'viewProgress', 'teach', 'manageStudents', 'assignStaff'] as $ability) {
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $this->classroom), $ability);
        }

        $this->assertTrue(Gate::forUser($admin)->allows('create', Classroom::class));
        $this->assertTrue($admin->teachesEnglish());
    }
}
