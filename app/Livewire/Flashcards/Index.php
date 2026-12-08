<?php

namespace App\Livewire\Flashcards;

use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    /** Grade being viewed. Students are locked to their own class's grade. */
    #[Url(except: '')]
    public string $grade = '';

    public function mount(): void
    {
        $own = auth()->user()->currentGrade();

        if ($own !== null && ! auth()->user()->role->canTeach()) {
            $this->grade = (string) $own;
        }

        if ($this->grade === '') {
            $this->grade = (string) ($own ?? CurriculumUnit::GRADES[0]);
        }
    }

    public function setGrade(int $grade): void
    {
        if (auth()->user()->role->canTeach() && in_array($grade, CurriculumUnit::GRADES, true)) {
            $this->grade = (string) $grade;
        }
    }

    public function render()
    {
        $user = auth()->user();

        // A grade has a fixed twelve units, so the list is complete rather than paginated.
        $units = CurriculumUnit::query()
            ->forGrade((int) $this->grade)
            ->withCount('vocabulary')
            ->with(['flashcardDeck' => fn ($q) => $q->visibleTo($user)->select('id', 'curriculum_unit_id', 'status', 'grammar')])
            ->inOrder()
            ->get();

        $known = FlashcardProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('curriculum_unit_id', $units->modelKeys())
            ->get(['curriculum_unit_id', 'known'])
            ->mapWithKeys(fn (FlashcardProgress $progress) => [$progress->curriculum_unit_id => count($progress->known)]);

        return view('livewire.flashcards.index', [
            'units' => $units->groupBy('term'),
            'known' => $known,
            'grades' => CurriculumUnit::GRADES,
            'canChooseGrade' => $user->role->canTeach(),
        ])->title(__('flashcards.title'));
    }
}
