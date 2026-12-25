<?php

namespace App\Actions\Daily;

use App\Exceptions\DailyPracticeUnavailableException;
use App\Models\CurriculumUnit;
use App\Models\DailySession;
use App\Models\User;

/**
 * Open a round of daily practice in a unit: today's unfinished one, or a new one.
 */
class StartDailySession
{
    public function __construct(private readonly BuildDailyQuestions $buildQuestions) {}

    /**
     * @throws DailyPracticeUnavailableException
     */
    public function handle(User $user, CurriculumUnit $unit): DailySession
    {
        $unfinished = DailySession::query()
            ->where('user_id', $user->id)
            ->where('curriculum_unit_id', $unit->id)
            ->whereNull('completed_at')
            ->where('created_at', '>=', now(config('app.display_timezone'))->startOfDay()->utc())
            ->latest('id')
            ->first();

        if ($unfinished) {
            return $unfinished;
        }

        $questions = $this->buildQuestions->handle($user, $unit);

        if ($questions === []) {
            throw new DailyPracticeUnavailableException("Unit {$unit->id} has no approved vocabulary.");
        }

        return DailySession::create([
            'user_id' => $user->id,
            'curriculum_unit_id' => $unit->id,
            'questions' => $questions,
            'queue' => array_keys($questions),
        ]);
    }
}
