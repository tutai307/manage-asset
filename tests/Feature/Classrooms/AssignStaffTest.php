<?php

namespace Tests\Feature\Classrooms;

use App\Enums\ClassDuty;
use App\Livewire\Classrooms\Show;
use App\Livewire\Teachers\Index as TeacherList;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-044: school leaders assign teachers to classes.
 */
class AssignStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->classroom = Classroom::factory()->create(['name' => '7A', 'grade' => 7]);
    }

    private function assign(User $teacher, ClassDuty $duty): void
    {
        Livewire::actingAs($this->admin)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('staffUserId', (string) $teacher->id)
            ->set('staffDuty', $duty->value)
            ->call('assignStaff')
            ->assertHasNoErrors()
            ->assertDispatched('notify');
    }

    public function test_a_leader_assigns_two_english_teachers_and_a_homeroom_teacher(): void
    {
        [$hoa, $lan, $minh] = User::factory()->teacher()->count(3)->create();

        $this->assign($hoa, ClassDuty::EnglishTeacher);
        $this->assign($lan, ClassDuty::EnglishTeacher);
        $this->assign($minh, ClassDuty::Homeroom);

        $this->assertEqualsCanonicalizing([$hoa->id, $lan->id], $this->classroom->englishTeachers()->pluck('users.id')->all());
        $this->assertSame([$minh->id], $this->classroom->homeroomTeachers()->pluck('users.id')->all());

        foreach ([$hoa, $lan, $minh] as $teacher) {
            $this->actingAs($teacher)->get(route('classrooms.show', $this->classroom))->assertOk();
        }
    }

    public function test_a_new_homeroom_teacher_replaces_the_old_one(): void
    {
        [$old, $new] = User::factory()->teacher()->count(2)->create();

        $this->assign($old, ClassDuty::Homeroom);
        $this->assign($new, ClassDuty::Homeroom);

        $this->assertSame([$new->id], $this->classroom->homeroomTeachers()->pluck('users.id')->all());
    }

    public function test_assigning_the_same_duty_twice_changes_nothing(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->assign($teacher, ClassDuty::EnglishTeacher);
        $this->assign($teacher, ClassDuty::EnglishTeacher);

        $this->assertSame(1, $this->classroom->staff()->count());
    }

    public function test_removing_a_teacher_keeps_their_assignments(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->assign($teacher, ClassDuty::EnglishTeacher);
        $exercise = SkillExercise::factory()->create(['owner_id' => $teacher->id]);
        $assignment = Assignment::factory()->create(['skill_exercise_id' => $exercise->id, 'classroom_id' => $this->classroom->id, 'assigned_by' => $teacher->id]);

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('removeStaff', $teacher->id, ClassDuty::EnglishTeacher->value)
            ->assertDispatched('notify');

        $this->assertSame(0, $this->classroom->staff()->count());
        $this->assertModelExists($assignment);
        $this->actingAs($teacher)->get(route('classrooms.show', $this->classroom))->assertForbidden();
    }

    public function test_only_teacher_accounts_can_be_assigned(): void
    {
        $student = User::factory()->student()->create();

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('staffUserId', (string) $student->id)
            ->call('assignStaff')
            ->assertHasErrors(['staffUserId']);

        Livewire::actingAs($this->admin)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('staffUserId', (string) User::factory()->teacher()->create()->id)
            ->set('staffDuty', 'principal')
            ->call('assignStaff')
            ->assertHasErrors(['staffDuty']);

        $this->assertSame(0, $this->classroom->staff()->count());
    }

    public function test_teachers_cannot_assign_staff_even_in_their_own_class(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->classroom->staff()->attach($teacher, ['duty' => ClassDuty::EnglishTeacher->value]);
        $colleague = User::factory()->teacher()->create();

        Livewire::actingAs($teacher)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->assertDontSee(__('classrooms.staff_assign'))
            ->set('staffUserId', (string) $colleague->id)
            ->call('assignStaff')
            ->assertForbidden();

        $this->assertSame(1, $this->classroom->staff()->count());
    }

    public function test_the_teacher_list_shows_each_teachers_classes_and_duties(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'Cô Hoa']);
        $this->classroom->staff()->attach($teacher, ['duty' => ClassDuty::Homeroom->value]);
        User::factory()->teacher()->create(['name' => 'Thầy Nam']);

        Livewire::actingAs($this->admin)
            ->test(TeacherList::class)
            ->assertSee('7A · '.ClassDuty::Homeroom->label())
            ->assertSee(__('teachers.no_classes'));
    }
}
