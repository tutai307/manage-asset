<?php

namespace App\Livewire\Classrooms;

use App\Actions\Classrooms\AssignStaff;
use App\Actions\Classrooms\CreateStudentAccounts;
use App\Actions\Classrooms\DeleteGraduates;
use App\Actions\Classrooms\RemoveStaff;
use App\Actions\Classrooms\RemoveStudent;
use App\Actions\Classrooms\ResetStudentPassword;
use App\Actions\Classrooms\SetCurrentUnit;
use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    #[Locked]
    public int $classroomId;

    /** AM-044: the teacher and duty a school leader is about to assign. */
    public string $staffUserId = '';

    public string $staffDuty = 'english_teacher';

    /** One student name per line. */
    public string $studentNames = '';

    /**
     * Credentials created in this page visit, shown once for printing.
     *
     * @var list<array{name: string, username: string, password: string}>
     */
    public array $credentials = [];

    public function mount(Classroom $classroom): void
    {
        Gate::authorize('view', $classroom);

        $this->classroomId = $classroom->id;
    }

    public function addStudents(CreateStudentAccounts $createStudentAccounts): void
    {
        $classroom = $this->classroom();
        Gate::authorize('manageStudents', $classroom);

        $this->validate(
            ['studentNames' => ['required', 'string', 'max:5000']],
            attributes: ['studentNames' => __('classrooms.student_names')],
        );

        $names = collect(preg_split('/\R/u', $this->studentNames))
            ->map(fn (string $name) => trim(preg_replace('/\s+/u', ' ', $name)))
            ->filter()
            ->values();

        if ($names->contains(fn (string $name) => mb_strlen($name) > 100)) {
            $this->addError('studentNames', __('classrooms.name_too_long'));

            return;
        }

        if ($names->count() > 60) {
            $this->addError('studentNames', __('classrooms.too_many_students'));

            return;
        }

        $this->credentials = array_merge($this->credentials, $createStudentAccounts->handle($classroom, $names->all()));
        $this->reset('studentNames');
        $this->dispatch('notify', message: __('classrooms.students_added', ['count' => $names->count()]));
    }

    /**
     * AM-042: the Global Success unit the class is studying; an empty value clears it.
     */
    public function setCurrentUnit(string $unitId, SetCurrentUnit $setCurrentUnit): void
    {
        $classroom = $this->classroom();
        Gate::authorize('teach', $classroom);

        $unit = $unitId === ''
            ? null
            : CurriculumUnit::query()->forGrade($classroom->grade)->findOrFail((int) $unitId);

        $setCurrentUnit->handle($classroom, $unit);

        $this->dispatch('notify', message: $unit
            ? __('classrooms.current_unit_saved', ['unit' => $unit->label(), 'title' => $unit->title()])
            : __('classrooms.current_unit_cleared'));
    }

    /**
     * AM-044: a school leader gives a teacher a duty in this class.
     */
    public function assignStaff(AssignStaff $assignStaff): void
    {
        $classroom = $this->classroom();
        Gate::authorize('assignStaff', $classroom);

        $validated = $this->validate(
            [
                'staffUserId' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Teacher->value)->whereNull('deleted_at')],
                'staffDuty' => ['required', Rule::enum(ClassDuty::class)],
            ],
            attributes: ['staffUserId' => __('classrooms.staff_teacher'), 'staffDuty' => __('classrooms.staff_duty')],
        );

        $teacher = User::query()->findOrFail($validated['staffUserId']);
        $duty = ClassDuty::from($validated['staffDuty']);
        $assignStaff->handle($classroom, $teacher, $duty);

        $this->reset('staffUserId');
        $this->dispatch('notify', message: __('classrooms.staff_assigned', ['name' => $teacher->name, 'duty' => $duty->label()]));
    }

    public function removeStaff(int $userId, string $duty, RemoveStaff $removeStaff): void
    {
        $classroom = $this->classroom();
        Gate::authorize('assignStaff', $classroom);

        $teacher = $classroom->staff()->where('users.id', $userId)->firstOrFail();
        $removeStaff->handle($classroom, $teacher, ClassDuty::from($duty));

        $this->dispatch('notify', message: __('classrooms.staff_removed', ['name' => $teacher->name]));
    }

    public function resetPassword(int $studentId, ResetStudentPassword $resetStudentPassword): void
    {
        $classroom = $this->classroom();
        Gate::authorize('manageStudents', $classroom);

        $student = $classroom->students()->findOrFail($studentId);

        $this->credentials[] = [
            'name' => $student->name,
            'username' => $student->username,
            'password' => $resetStudentPassword->handle($student),
        ];

        $this->dispatch('notify', message: __('classrooms.password_reset', ['name' => $student->name]));
    }

    public function removeStudent(int $studentId, RemoveStudent $removeStudent): void
    {
        $classroom = $this->classroom();
        Gate::authorize('removeStudents', $classroom);

        $student = $classroom->students()->findOrFail($studentId);
        $removeStudent->handle($classroom, $student);

        $this->dispatch('notify', message: __('classrooms.student_removed', ['name' => $student->name]));
    }

    /**
     * A school leader deletes the accounts of the class's students who left school, before the
     * year they are kept is up.
     */
    public function deleteGraduates(DeleteGraduates $deleteGraduates): void
    {
        $classroom = $this->classroom();
        Gate::authorize('deleteGraduates', $classroom);

        $count = $deleteGraduates->handle(User::query()->whereIn('id', $classroom->students()->select('users.id')));

        $this->dispatch('notify', message: __('classrooms.graduates_deleted', ['count' => $count]));
    }

    public function render()
    {
        $classroom = $this->classroom();

        return view('livewire.classrooms.show', [
            'classroom' => $classroom,
            'students' => $classroom->students()->orderBy('name')->paginate(50),
            'units' => CurriculumUnit::query()->forGrade($classroom->grade)->inOrder()->get(['id', 'grade', 'number', 'title_en', 'title_vi']),
            'canTeach' => Gate::allows('teach', $classroom),
            'canManageStudents' => Gate::allows('manageStudents', $classroom),
            'canRemoveStudents' => Gate::allows('removeStudents', $classroom),
            'myDuties' => $classroom->dutiesOf(auth()->user()),
            'staff' => $classroom->staff()->orderBy('name')->get(['users.id', 'users.name']),
            'canAssignStaff' => Gate::allows('assignStaff', $classroom),
            'teachers' => Gate::allows('assignStaff', $classroom)
                ? User::query()->where('role', UserRole::Teacher->value)->orderBy('name')->get(['id', 'name', 'username'])
                : collect(),
            'duties' => ClassDuty::cases(),
            'graduates' => $classroom->isArchived() ? $classroom->students()->whereNotNull('users.graduated_at')->count() : 0,
        ])->title(__('classrooms.class_name', ['name' => $classroom->nameWithYear()]));
    }

    private function classroom(): Classroom
    {
        return Classroom::query()->withArchived()->findOrFail($this->classroomId);
    }
}
