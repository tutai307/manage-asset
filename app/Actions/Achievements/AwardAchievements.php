<?php

namespace App\Actions\Achievements;

use App\Enums\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Support\Collection;

/**
 * Give a student every badge their practice now qualifies for. Badges already held are kept as
 * they are; giving the same badge twice changes nothing.
 */
class AwardAchievements
{
    public function __construct(private MeasureAchievements $measure) {}

    /**
     * @param  bool  $inFeed  false when catching up on practice from before badges existed, so the
     *                        class feed is not flooded with old badges; the student still gets
     *                        one summary pop-up for them
     * @return Collection<int, UserAchievement> the badges given now
     */
    public function handle(User $student, bool $inFeed = true): Collection
    {
        if ($student->role->canTeach()) {
            return collect();
        }

        $held = $student->achievements()->pluck('achievement')->map(fn (Achievement $badge) => $badge->value)->flip();
        $open = collect(Achievement::earnable())->reject(fn (Achievement $badge) => $held->has($badge->value));

        if ($open->isEmpty()) {
            return collect();
        }

        $metrics = $this->measure->handle($student);

        $earned = $open->filter(function (Achievement $badge) use ($metrics) {
            [$metric, $target] = $badge->goal();

            return ($metrics[$metric] ?? 0) >= $target;
        });

        if ($earned->isEmpty()) {
            return collect();
        }

        $now = now();

        // Ignoring duplicates keeps two requests finishing at once from failing on the unique key.
        UserAchievement::query()->insertOrIgnore($earned->map(fn (Achievement $badge) => [
            'user_id' => $student->id,
            'achievement' => $badge->value,
            'reason' => '',
            'in_feed' => $inFeed,
            'earned_at' => $now,
        ])->values()->all());

        return $student->achievements()
            ->whereIn('achievement', $earned->map->value->values())
            ->where('earned_at', '>=', $now->copy()->startOfSecond())
            ->get();
    }
}
