<?php

namespace App\Livewire\Classrooms;

use App\Actions\Achievements\GiveTeacherBadge;
use App\Actions\Progress\BuildClassProgress;
use App\Actions\Progress\BuildStudentProgram;
use App\Enums\Achievement;
use App\Enums\AwardReason;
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

    /**
     * AM-055: give the student the teacher badge for one of the preset reasons.
     */
    public function award(string $reason, GiveTeacherBadge $give): void
    {
        $reason = AwardReason::tryFrom($reason);
        abort_if($reason === null, 422);

        $student = User::query()->findOrFail($this->studentId);
        Gate::authorize('awardBadge', $student);

        $given = $give->handle(auth()->user(), $student, $reason);

        $this->dispatch('notify',
            message: __($given ? 'achievements.award_given' : 'achievements.award_already', ['reason' => $reason->label(), 'name' => $student->name]),
            type: $given ? 'success' : 'info');
    }

    public function render(BuildStudentProgram $buildStudentProgram, BuildClassProgress $buildClassProgress)
    {
        $classroom = Classroom::query()->withArchived()->findOrFail($this->classroomId);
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

        $badges = $student->achievements()->latest('earned_at')->get();

        return view('livewire.classrooms.student-progress', [
            'classroom' => $classroom,
            'student' => $student,
            'program' => $buildStudentProgram->handle($student),
            'summary' => $buildClassProgress->handle($classroom, [$student->id])['rows'][$student->id],
            'assignments' => $assignments,
            'attempts' => $attempts,
            'badges' => $badges,
            'givenReasons' => $badges->where('achievement', Achievement::TeacherAward)->pluck('reason')->all(),
        ])->title(__('classrooms.student_progress_title', ['name' => $student->name]));
    }
}
