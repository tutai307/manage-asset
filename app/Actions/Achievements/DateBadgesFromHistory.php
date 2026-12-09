<?php

namespace App\Actions\Achievements;

use App\Enums\Achievement;
use App\Models\LearningDay;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * AM-063: a badge given by catching up on earlier practice (achievements:backfill) is dated the
 * moment of the catch-up and kept out of the class feed. For a class whose whole practice is that
 * earlier history, date each such badge to the learning day the student first reached it, post it
 * to the class feed on that day, and count it as seen then, so the feed tells the class's story and
 * no pile of old pop-ups waits for the student.
 *
 * Only a badge kept out of the feed is touched; a badge earned live, or given by a teacher, stays
 * as it is. A badge the history no longer reaches is left alone. Running it again changes nothing.
 */
class DateBadgesFromHistory
{
    public function __construct(private MeasureAchievements $measure) {}

    /**
     * @param  Collection<int, User>  $students
     * @return int the badges dated
     */
    public function handle(Collection $students, bool $dryRun = false): int
    {
        $timezone = config('app.display_timezone');
        $dated = 0;

        foreach ($students as $student) {
            $badges = $student->achievements()
                ->where('in_feed', false)
                ->where('achievement', '!=', Achievement::TeacherAward->value)
                ->get();

            if ($badges->isEmpty()) {
                continue;
            }

            $days = LearningDay::query()->where('user_id', $student->id)->orderBy('day')->pluck('day')
                ->map(fn ($day) => CarbonImmutable::parse($day->toDateString(), $timezone))
                ->values();

            if ($days->isEmpty()) {
                continue;
            }

            // Measured once per day looked at: the badges search the same few days.
            $measured = [];
            $metrics = function (int $i) use ($student, $days, &$measured) {
                return $measured[$i] ??= $this->measure->handle($student, $days[$i]->endOfDay());
            };

            foreach ($badges as $badge) {
                $i = $this->firstDayReached($badge, $days->count(), $metrics);

                if ($i === null) {
                    continue;
                }

                // In the evening, when the history's practice happens.
                $at = $days[$i]->setTime(20, 0)->addMinutes($badge->id % 90)->utc();
                $dated++;

                if (! $dryRun) {
                    UserAchievement::query()->whereKey($badge->id)
                        ->update(['earned_at' => $at, 'seen_at' => $at, 'in_feed' => true]);
                }
            }
        }

        return $dated;
    }

    /**
     * The first learning day by which the badge's goal is met. The metrics only grow with time,
     * so the days can be halved.
     *
     * @param  callable(int): array<string, int>  $metrics
     */
    private function firstDayReached(UserAchievement $badge, int $count, callable $metrics): ?int
    {
        [$metric, $target] = $badge->achievement->goal();
        $met = fn (int $i) => ($metrics($i)[$metric] ?? 0) >= $target;

        if (! $met($count - 1)) {
            return null;
        }

        [$low, $high] = [0, $count - 1];

        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            $met($middle) ? $high = $middle : $low = $middle + 1;
        }

        return $low;
    }
}
