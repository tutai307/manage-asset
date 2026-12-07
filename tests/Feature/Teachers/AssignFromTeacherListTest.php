<?php

namespace Tests\Feature\Teachers;

use App\Enums\ClassDuty;
use App\Livewire\Teachers\Index as TeacherList;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * School leaders assign classes from the teacher list, not only from each class page.
 */
class AssignFromTeacherListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_school_leader_assigns_and_removes_a_class_from_the_teacher_list(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Cô Giáo Một']);
        $classroom = Classroom::factory()->create(['name' => '8B', 'grade' => 8]);

        Livewire::actingAs($admin)->test(TeacherList::class)
            ->call('startAssigning', $teacher->id)
            ->assertSee(__('teachers.assign_for', ['name' => 'Cô Giáo Một']))
            ->set('classroomId', (string) $classroom->id)
            ->set('duty', ClassDuty::Homeroom->value)
            ->call('assignClass')
            ->assertHasNoErrors()
            ->assertSee('8B · '.ClassDuty::Homeroom->label());

        $this->assertTrue($classroom->hasDuty($teacher, ClassDuty::Homeroom));

        Livewire::actingAs($admin)->test(TeacherList::class)
            ->call('removeClass', $teacher->id, $classroom->id, ClassDuty::Homeroom->value);

        $this->assertFalse($classroom->fresh()->hasDuty($teacher, ClassDuty::Homeroom));
    }

    public function test_a_class_must_be_chosen(): void
    {
        $teacher = User::factory()->teacher()->create();

        Livewire::actingAs(User::factory()->admin()->create())->test(TeacherList::class)
            ->call('startAssigning', $teacher->id)
            ->call('assignClass')
            ->assertHasErrors(['classroomId' => 'required']);
    }

    public function test_a_teacher_cannot_open_the_teacher_list(): void
    {
        $this->actingAs(User::factory()->teacher()->create())->get(route('teachers.index'))->assertForbidden();
    }
}
