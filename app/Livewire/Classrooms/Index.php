<?php

namespace App\Livewire\Classrooms;

use App\Models\Classroom;
use App\Services\SchoolYear;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $name = '';

    public ?int $grade = null;

    public string $schoolYear = '';

    /** Classes of past years, kept to look back at (discovery Session 30). */
    #[Url(as: 'archived')]
    public bool $archived = false;

    public function mount(): void
    {
        Gate::authorize('viewAny', Classroom::class);

        $this->schoolYear = SchoolYear::current();
    }

    public function updatedArchived(): void
    {
        $this->resetPage();
    }

    /**
     * Classes are made for this school year or, over the summer, for the next one.
     *
     * @return list<string>
     */
    public function years(): array
    {
        $current = SchoolYear::current();

        return [$current, SchoolYear::next($current)];
    }

    protected function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                // One school: a class name is unique within a school year.
                Rule::unique('classrooms', 'name')->where('school_year', $this->schoolYear)->whereNull('deleted_at'),
            ],
            'grade' => ['nullable', 'integer', 'between:6,9'],
            'schoolYear' => ['required', Rule::in($this->years())],
        ];
    }

    protected function messages(): array
    {
        return ['name.unique' => __('classrooms.duplicate')];
    }

    public function create(): void
    {
        Gate::authorize('create', Classroom::class);

        $validated = $this->validate();

        $classroom = Classroom::create([
            'name' => trim($validated['name']),
            'grade' => $validated['grade'],
            'school_year' => $validated['schoolYear'],
        ]);

        $this->reset('name', 'grade');
        $this->dispatch('notify', message: __('classrooms.created', ['name' => $classroom->name]));
    }

    public function render()
    {
        $classrooms = Classroom::query()
            ->when($this->archived, fn ($q) => $q->onlyArchived())
            ->visibleTo(auth()->user())
            ->with(['staff' => fn ($q) => $q->orderBy('name')])
            ->withCount('students')
            ->orderByDesc('school_year')
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.classrooms.index', ['classrooms' => $classrooms])
            ->title(__('classrooms.title'));
    }
}
