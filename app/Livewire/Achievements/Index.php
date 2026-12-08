<?php

namespace App\Livewire\Achievements;

use App\Actions\Achievements\MeasureAchievements;
use App\Actions\Achievements\TogglePin;
use App\Enums\Achievement;
use App\Enums\AchievementGroup;
use App\Models\UserAchievement;
use DomainException;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * AM-053: the student's badge collection. Earned badges in colour with their date, the others grey
 * with the progress made towards them, secret ones as a question mark until earned.
 */
class Index extends Component
{
    public function mount(): void
    {
        abort_if(auth()->user()->role->canTeach(), 404);
    }

    public function togglePin(int $id, TogglePin $togglePin): void
    {
        $badge = $this->ownBadge($id);

        try {
            $togglePin->handle($badge);
        } catch (DomainException) {
            $this->dispatch('notify', message: __('achievements.pin_limit', ['count' => UserAchievement::MAX_PINNED]), type: 'error');
        }
    }

    /**
     * Hide a badge from the class feed, or show it there again.
     */
    public function toggleFeed(int $id): void
    {
        $badge = $this->ownBadge($id);

        $badge->update(['hidden_by_student' => ! $badge->hidden_by_student]);
    }

    public function render(MeasureAchievements $measure)
    {
        $student = auth()->user();
        $held = $student->achievements()->with('awarder:id,name')->orderBy('earned_at')->get();
        $metrics = $measure->handle($student);

        $shelves = collect(AchievementGroup::cases())->map(fn (AchievementGroup $group) => [
            'group' => $group,
            'badges' => collect(Achievement::cases())
                ->filter(fn (Achievement $badge) => $badge->group() === $group)
                ->flatMap(function (Achievement $badge) use ($held, $metrics) {
                    $owned = $held->where('achievement', $badge);
                    [$metric, $target] = $badge->goal() ?? [null, 1];

                    // The teacher badge is one card per reason given, or one locked card.
                    $rows = $owned->isNotEmpty() ? $owned->values()->all() : [null];

                    return collect($rows)->map(fn (?UserAchievement $row) => [
                        'badge' => $badge,
                        'held' => $row,
                        'value' => min($target, (int) ($metrics[$metric] ?? 0)),
                        'target' => $target,
                    ]);
                })
                ->values(),
        ]);

        return view('livewire.achievements.index', [
            'shelves' => $shelves,
            'earnedCount' => $held->reject(fn (UserAchievement $row) => $row->achievement === Achievement::TeacherAward)->count(),
            'total' => count(Achievement::earnable()),
            'pinnedCount' => $held->whereNotNull('pinned_at')->count(),
        ])->title(__('achievements.title'));
    }

    private function ownBadge(int $id): UserAchievement
    {
        $badge = UserAchievement::query()->findOrFail($id);
        Gate::authorize('manage', $badge);

        return $badge;
    }
}
