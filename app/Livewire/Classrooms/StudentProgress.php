<?php

namespace App\Livewire\Classrooms;

use App\Actions\Progress\BuildClassProgress;
use App\Actions\Progress\BuildStudentProgram;
use App\Models\Classroom;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AM-045: one student's programme progress and marks in a class. Shows numbers and dates only —
 * never a written answer or a conversation.
 */
class StudentProgress extends Component
{
    use WithPagination;

    #[Locked]
    public int $classroomId;

    #[Locked]
    public int $studentId;

    public function mount(Classroom $classroom, int $student): void
    {
        Gate::authorize('viewProgress', $classroom);

        $this->classroomId = $classroom->id;
        $this->studentId = $classroom->students()->whereKey($student)->firstOrFail(['users.id'])->id;
    }

    public function render(BuildStudentProgram $buildStudentProgram, BuildClassProgress $buildClassProgress)
    {
        $classroom = Classroom::query()->findOrFail($this->classroomId);
        $student = User::query()->findOrFail($this->studentId);

        $assignments = $classroom->assignments()
            ->with('exercise:id,skill,title_en,title_vi')
            ->latest('id')
            ->paginate(20);

        $attempts = ExerciseAttempt::query()
            ->where('user_id', $student->id)
            ->whereIn('skill_exercise_id', $assignments->pluck('skill_exercise_id'))
            ->selectRaw('skill_exercise_id, max(score) as best_score, max(max_score) as max_score, min(created_at) as first_at, count(*) as tries')
            ->groupBy('skill_exercise_id')
            ->get()
            ->keyBy('skill_exercise_id');

        return view('livewire.classrooms.student-progress', [
            'classroom' => $classroom,
            'student' => $student,
            'program' => $buildStudentProgram->handle($student),
            'summary' => $buildClassProgress->handle($classroom, [$student->id])['rows'][$student->id],
            'assignments' => $assignments,
            'attempts' => $attempts,
        ])->title(__('classrooms.student_progress_title', ['name' => $student->name]));
    }
}
