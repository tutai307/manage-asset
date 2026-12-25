<?php

namespace App\Actions\Daily;

use App\Enums\DailyReviewStatus;
use App\Exceptions\DailyPracticeUnavailableException;
use App\Models\CurriculumUnit;
use App\Models\DailySession;
use App\Models\User;

/**
 * Open a round of daily practice in a unit: today's unfinished one, or a new one.
 */
class StartDailySession
{
    public function __construct(
        private readonly BuildDailyQuestions $buildQuestions,
        private readonly ListDailyContent $listContent,
    ) {}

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

        if ($unfinished && $this->isStillApproved($unfinished, $unit)) {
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

    /**
     * A round is not resumed once a question in it has been rejected, corrected or never reviewed.
     */
    public function isStillApproved(DailySession $session, CurriculumUnit $unit): bool
    {
        $approved = $this->listContent->handle($unit)->union($this->listContent->sounds())
            ->where('status', DailyReviewStatus::Approved)
            ->keyBy('source');

        return collect($session->questions)->every(fn (array $question) => array_key_exists('source', $question)
            && ($question['source'] === null || $approved->has($question['source'])));
    }
}
