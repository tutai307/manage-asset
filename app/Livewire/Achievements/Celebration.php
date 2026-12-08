<?php

namespace App\Livewire\Achievements;

use App\Actions\Achievements\AwardAchievements;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * AM-053: the congratulation pop-up, on every student page. It gives the badges the student's
 * practice has just earned and shows the ones not seen yet: one by one for a few, as one summary
 * for many (the badges given at launch for earlier practice).
 */
class Celebration extends Component
{
    /** Up to this many new badges are shown one by one; more are shown as one summary. */
    public const ONE_BY_ONE = 3;

    /** Seconds before opening another page checks for new badges again. */
    private const RECHECK_AFTER = 60;

    public function mount(AwardAchievements $award): void
    {
        $student = auth()->user();

        if (Cache::add("achievements-checked:{$student->id}", true, self::RECHECK_AFTER)) {
            $award->handle($student);
        }
    }

    /**
     * Sent by the page (resources/js/app.js) shortly after the student did something.
     */
    #[On('achievements-check')]
    public function check(AwardAchievements $award): void
    {
        $award->handle(auth()->user());
    }

    /**
     * @param  list<int>  $ids  the badges the pop-up showed
     */
    public function dismiss(array $ids): void
    {
        auth()->user()->achievements()
            ->whereIn('id', array_map('intval', $ids))
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);
    }

    public function render()
    {
        return view('livewire.achievements.celebration', [
            'unseen' => auth()->user()->achievements()
                ->whereNull('seen_at')
                ->with('awarder:id,name')
                ->orderBy('earned_at')
                ->orderBy('id')
                ->limit(60)
                ->get(),
        ]);
    }
}
