<?php

namespace App\Actions\Mistakes;

use App\Actions\Progress\RecordLearningDay;
use App\Models\Mistake;
use Illuminate\Support\Facades\DB;

/**
 * Mark a new try at a question from the notebook. Right moves it on to the next, longer wait and
 * finally out of the notebook; wrong starts it again tomorrow.
 */
class ReviewMistake
{
    public function __construct(private readonly RecordLearningDay $recordLearningDay) {}

    /**
     * @return ?bool whether it was right; null when it is not due (a second click, another tab)
     */
    public function handle(Mistake $mistake, string $given): ?bool
    {
        return DB::transaction(function () use ($mistake, $given) {
            $mistake = Mistake::query()->due()->with('question')->lockForUpdate()->find($mistake->id);

            if ($mistake === null) {
                return null;
            }

            $correct = $mistake->question->isCorrect($given);
            $step = $correct ? $mistake->step + 1 : 0;
            $mastered = $step >= count(Mistake::WAITS);

            $mistake->update([
                'step' => $step,
                'due_on' => $mastered ? $mistake->due_on : Mistake::today(Mistake::WAITS[$step]),
                'last_given' => $correct ? $mistake->last_given : $given,
                'reviewed_at' => now(),
                'mastered_at' => $mastered ? now() : null,
                'unclear_at' => $mastered ? null : $mistake->unclear_at,
            ]);

            $this->recordLearningDay->handle($mistake->user_id);

            return $correct;
        });
    }
}
