<?php

namespace App\Livewire\Classrooms;

use App\Actions\Mistakes\BuildClassMistakes;
use App\Enums\SkillType;
use App\Models\Assignment;
use App\Models\Classroom;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * AM-068: before going over an exercise, the teacher sees what the class got wrong most in it.
 */
class Mistakes extends Component
{
    /** The latest assignments offered, newest first. */
    private const ASSIGNMENTS = 50;

    #[Locked]
    public int $classroomId;

    #[Url(except: '')]
    public string $assignment = '';

    public function mount(Classroom $classroom): void
    {
        Gate::authorize('viewProgress', $classroom);

        $this->classroomId = $classroom->id;
    }

    public function render(BuildClassMistakes $buildClassMistakes)
    {
        $classroom = Classroom::query()->withArchived()->findOrFail($this->classroomId);
        Gate::authorize('viewProgress', $classroom);

        $assignments = Assignment::query()
            ->where('classroom_id', $classroom->id)
            ->whereHas('exercise', fn ($exercise) => $exercise->where('skill', '!=', SkillType::Writing->value))
            ->with('exercise:id,title_en,title_vi')
            ->withCount(['attempts' => fn ($attempts) => $attempts
                ->where('created_at', '>=', BuildClassMistakes::SINCE)
                ->whereIn('user_id', $classroom->students()->select('users.id'))])
            ->latest('id')
            ->limit(self::ASSIGNMENTS)
            ->get();

        // Without a choice, the newest one somebody has handed in.
        $chosen = $assignments->firstWhere('id', (int) $this->assignment)
            ?? $assignments->firstWhere('attempts_count', '>', 0)
            ?? $assignments->first();
        $exercise = $chosen?->exercise()->with('questions')->first();

        return view('livewire.classrooms.mistakes', [
            'classroom' => $classroom,
            'studentCount' => $classroom->students()->count(),
            'assignments' => $assignments,
            'chosen' => $chosen,
            'exercise' => $exercise,
            'result' => $exercise ? $buildClassMistakes->handle($classroom, $exercise) : null,
        ])->title(__('mistakes.class_title', ['name' => $classroom->name]));
    }
}
