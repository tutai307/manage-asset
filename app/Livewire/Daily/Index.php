<?php

namespace App\Livewire\Daily;

use App\Actions\Daily\BuildDailyPath;
use App\Actions\Daily\StartDailySession;
use App\Actions\Progress\CalculateLearningStreak;
use App\Exceptions\DailyPracticeUnavailableException;
use App\Models\CurriculumUnit;
use App\Models\DailyReview;
use App\Models\DailySession;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * AM-066: the daily practice path, one step per unit of the grade.
 */
class Index extends Component
{
    /** Grade being viewed. Students are locked to their own class's grade. */
    #[Url(except: '')]
    public string $grade = '';

    public function setGrade(int $grade): void
    {
        if (auth()->user()->role->canTeach()) {
            $this->grade = (string) $grade;
        }
    }

    public function start(int $unitId, StartDailySession $startDailySession): void
    {
        $unit = CurriculumUnit::query()->findOrFail($unitId);
        Gate::authorize('create', [DailySession::class, $unit]);

        try {
            $session = $startDailySession->handle(auth()->user(), $unit);
        } catch (DailyPracticeUnavailableException) {
            $this->dispatch('notify', message: __('daily.not_ready'), type: 'error');

            return;
        }

        $this->redirectRoute('daily.show', $session);
    }

    public function render(BuildDailyPath $buildDailyPath, CalculateLearningStreak $calculateStreak)
    {
        $user = auth()->user();
        $grade = $this->shownGrade();

        return view('livewire.daily.index', [
            ...$buildDailyPath->handle($user, $grade),
            'shownGrade' => $grade,
            'roundsPerUnit' => BuildDailyPath::ROUNDS_PER_UNIT,
            'streak' => $calculateStreak->handle($user),
            'canReview' => $user->can('review', DailyReview::class),
            'canChooseGrade' => $user->role->canTeach(),
        ])->title(__('daily.title'));
    }

    /**
     * The grade comes from the address bar, so it is checked on every request.
     */
    private function shownGrade(): int
    {
        $own = auth()->user()->currentGrade();
        $asked = (int) $this->grade;

        if (auth()->user()->role->canTeach() && in_array($asked, CurriculumUnit::GRADES, true)) {
            return $asked;
        }

        return $own ?? CurriculumUnit::GRADES[0];
    }
}
