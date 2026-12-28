<?php

namespace App\Livewire\Classrooms;

use App\Actions\Daily\BuildClassDailyMistakes;
use App\Actions\Progress\BuildClassProgress;
use App\Models\Classroom;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AM-045: learning progress of every student in a class, for its English and homeroom teachers.
 */
class Progress extends Component
{
    use WithPagination;

    #[Locked]
    public int $classroomId;

    public function mount(Classroom $classroom): void
    {
        Gate::authorize('viewProgress', $classroom);

        $this->classroomId = $classroom->id;
    }

    public function render(BuildClassProgress $buildClassProgress, BuildClassDailyMistakes $buildClassDailyMistakes)
    {
        $classroom = Classroom::query()->withArchived()->findOrFail($this->classroomId);
        $students = $classroom->students()->orderBy('name')->paginate(50, ['users.id', 'users.name', 'users.username']);

        return view('livewire.classrooms.progress', [
            'classroom' => $classroom,
            'students' => $students,
            'dailyMistakes' => config('features.daily_practice') ? $buildClassDailyMistakes->handle($classroom) : null,
            'progress' => $buildClassProgress->handle($classroom, $students->pluck('id')->all()),
        ])->title(__('classrooms.progress_title', ['name' => $classroom->name]));
    }
}
