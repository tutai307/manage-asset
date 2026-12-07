<?php

namespace App\Livewire\Classrooms;

use App\Actions\Classrooms\PromoteClassroom;
use App\Models\Classroom;
use App\Services\SchoolYear;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * End of the school year: a school leader moves a class's students into next year's classes
 * (discovery Session 30). By default the whole class goes to one class a grade up, or leaves
 * school after grade 9; any student can be placed elsewhere, e.g. to repeat the year or to join
 * another class when classes are reshuffled.
 */
class Promote extends Component
{
    #[Locked]
    public int $classroomId;

    /** @var array<int, string> student id => next-year class id, 'new' or 'graduate' */
    public array $placements = [];

    public string $newClassName = '';

    public function mount(Classroom $classroom): void
    {
        Gate::authorize('promote', $classroom);

        $this->classroomId = $classroom->id;
        $this->newClassName = self::suggestName($classroom);

        $default = $this->defaultPlacement($classroom);
        $this->placements = $classroom->students()->pluck('users.id')
            ->mapWithKeys(fn (int $id) => [$id => $default])
            ->all();
    }

    /**
     * 6A becomes 7A: the first number in the name is the grade.
     */
    public static function suggestName(Classroom $classroom): string
    {
        if ($classroom->grade === null || $classroom->grade >= 9) {
            return $classroom->name;
        }

        return preg_replace('/\d+/', (string) ($classroom->grade + 1), $classroom->name, 1) ?? $classroom->name;
    }

    /**
     * Apply one choice to the whole class.
     */
    public function placeAll(string $placement): void
    {
        $this->placements = array_map(fn () => $placement, $this->placements);
    }

    public function promote(PromoteClassroom $promote)
    {
        $classroom = $this->classroom();
        Gate::authorize('promote', $classroom);

        $nextYear = $this->nextYear($classroom);

        if (in_array(PromoteClassroom::NEW_CLASS, $this->placements, true)) {
            $this->validate([
                'newClassName' => [
                    'required', 'string', 'max:50',
                    Rule::unique('classrooms', 'name')->where('school_year', $nextYear)->whereNull('deleted_at'),
                ],
            ], ['newClassName.unique' => __('classrooms.duplicate')], ['newClassName' => __('classrooms.promote_new_name')]);
        }

        try {
            $result = $promote->handle($classroom, $this->placements, $this->newClassName);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['placements' => __('classrooms.promote_invalid')]);
        }

        session()->flash('status', __('classrooms.promote_done', [
            'name' => $classroom->name,
            'moved' => $result['moved'],
            'graduated' => $result['graduated'],
        ]));

        return $this->redirectRoute('classrooms.index', navigate: false);
    }

    public function render()
    {
        $classroom = $this->classroom();
        $nextYear = $this->nextYear($classroom);

        return view('livewire.classrooms.promote', [
            'classroom' => $classroom,
            'nextYear' => $nextYear,
            'students' => $classroom->students()->orderBy('name')->get(['users.id', 'users.name', 'users.username']),
            'targets' => Classroom::query()->where('school_year', $nextYear)->orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']),
            'newGrade' => $classroom->grade ? min(9, $classroom->grade + 1) : null,
        ])->title(__('classrooms.promote_title', ['name' => $classroom->name]));
    }

    private function defaultPlacement(Classroom $classroom): string
    {
        if ($classroom->grade === 9) {
            return PromoteClassroom::GRADUATE;
        }

        $existing = Classroom::query()
            ->where('school_year', $this->nextYear($classroom))
            ->where('name', self::suggestName($classroom))
            ->value('id');

        return $existing ? (string) $existing : PromoteClassroom::NEW_CLASS;
    }

    private function nextYear(Classroom $classroom): string
    {
        return SchoolYear::next($classroom->school_year ?? SchoolYear::current());
    }

    private function classroom(): Classroom
    {
        return Classroom::query()->findOrFail($this->classroomId);
    }
}
