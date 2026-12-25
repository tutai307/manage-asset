<?php

namespace App\Actions\Daily;

use App\Models\DailySession;
use App\Models\ExerciseQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Mark the answer to the question a round is on. Only the first answer to a question is recorded;
 * a wrong one sends the question to the back of the round, to be answered again.
 */
class AnswerDailyQuestion
{
    /**
     * @param  int  $index  the question the student was looking at
     * @param  ?string  $given  null to leave out a question that allows it (no sound, no microphone)
     * @return ?bool whether it was right; null when nothing was marked
     */
    public function handle(DailySession $session, int $index, ?string $given): ?bool
    {
        return DB::transaction(function () use ($session, $index, $given) {
            $session = DailySession::query()->lockForUpdate()->findOrFail($session->id);

            // A second click, or the same round open in another tab: that question is already done.
            if ($session->currentIndex() !== $index) {
                return null;
            }

            $question = $session->questions[$index];
            $format = $session->format($index);
            $rest = array_slice($session->queue, 1);

            if (! $format->isMarked() || ($given === null && $format->canBeSkipped())) {
                $this->move($session, $rest);

                return null;
            }

            $isCorrect = $format->hasOptions()
                ? $given === $question['answer']
                : ExerciseQuestion::normalise($given) === ExerciseQuestion::normalise($question['answer']);

            $session->answers()->firstOrCreate(
                ['question_key' => $question['key']],
                ['user_id' => $session->user_id, 'kind' => $question['kind'], 'focus' => $question['focus'], 'is_correct' => $isCorrect],
            );

            $this->move($session, $isCorrect ? $rest : [...$rest, $index]);

            return $isCorrect;
        });
    }

    /**
     * @param  list<int>  $queue
     */
    private function move(DailySession $session, array $queue): void
    {
        $session->update(['queue' => $queue, 'completed_at' => $queue === [] ? now() : null]);
    }
}
