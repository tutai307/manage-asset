<?php

namespace App\Livewire\Teachers;

use App\Actions\Accounts\ResetTeacherPassword;
use App\Actions\Classrooms\AssignStaff;
use App\Actions\Classrooms\RemoveStaff;
use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    /**
     * Passwords created in this page visit, shown once.
     *
     * @var list<array{name: string, username: string, password: string}>
     */
    public array $credentials = [];

    /** The teacher whose class assignment form is open. */
    public ?int $assigningId = null;

    public string $classroomId = '';

    public string $duty = 'english_teacher';

    public function mount(): void
    {
        Gate::authorize('manageTeachers', User::class);
    }

    public function resetPassword(int $teacherId, ResetTeacherPassword $resetTeacherPassword): void
    {
        $teacher = User::query()->findOrFail($teacherId);
        Gate::authorize('resetTeacherPassword', $teacher);

        $this->credentials[] = [
            'name' => $teacher->name,
            'username' => $teacher->username,
            'password' => $resetTeacherPassword->handle($teacher),
        ];

        $this->dispatch('notify', message: __('teachers.password_reset', ['name' => $teacher->name]));
    }

    /**
     * Open the class assignment form under one teacher's row (or close it when it is open).
     */
    public function startAssigning(int $teacherId): void
    {
        $this->assigningId = $this->assigningId === $teacherId ? null : $teacherId;
        $this->reset('classroomId', 'duty');
        $this->resetValidation();
    }

    /**
     * A school leader gives the teacher a duty in a class, from the teacher's side.
     */
    public function assignClass(AssignStaff $assignStaff): void
    {
        $teacher = User::query()->where('role', UserRole::Teacher->value)->findOrFail($this->assigningId);

        $validated = $this->validate(
            [
                'classroomId' => ['required', 'integer', Rule::exists('classrooms', 'id')],
                'duty' => ['required', Rule::enum(ClassDuty::class)],
            ],
            attributes: ['classroomId' => __('teachers.assign_class'), 'duty' => __('classrooms.staff_duty')],
        );

        $classroom = Classroom::query()->findOrFail($validated['classroomId']);
        Gate::authorize('assignStaff', $classroom);

        $duty = ClassDuty::from($validated['duty']);
        $assignStaff->handle($classroom, $teacher, $duty);

        $this->reset('classroomId');
        $this->dispatch('notify', message: __('teachers.assigned', ['name' => $teacher->name, 'duty' => $duty->label(), 'class' => $classroom->name]));
    }

    public function removeClass(int $teacherId, int $classroomId, string $duty, RemoveStaff $removeStaff): void
    {
        $classroom = Classroom::query()->findOrFail($classroomId);
        Gate::authorize('assignStaff', $classroom);

        $teacher = $classroom->staff()->where('users.id', $teacherId)->firstOrFail();
        $removeStaff->handle($classroom, $teacher, ClassDuty::from($duty));

        $this->dispatch('notify', message: __('teachers.unassigned', ['name' => $teacher->name, 'class' => $classroom->name]));
    }

    public function render()
    {
        Gate::authorize('manageTeachers', User::class);

        return view('livewire.teachers.index', [
            'classrooms' => Classroom::query()->orderBy('grade')->orderBy('name')->get(['id', 'name']),
            'duties' => ClassDuty::cases(),
            'teachers' => User::query()->where('role', UserRole::Teacher->value)->with(['staffedClassrooms' => fn ($q) => $q->orderBy('name')])->orderBy('name')->paginate(20),
        ])->title(__('teachers.title'));
    }
}
