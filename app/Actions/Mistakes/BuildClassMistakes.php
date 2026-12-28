<?php

namespace App\Actions\Mistakes;

use App\Models\Classroom;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseQuestion;
use App\Models\Mistake;
use App\Models\SkillExercise;
use Illuminate\Support\Collection;

/**
 * What to go over in class: the questions of one exercise the class got wrong most, the wrong
 * answers they gave, and how many still do not understand. Counts only, never a student's name.
 *
 * Each student's first hand-in counts, marked against the answer key as it is now.
 */
class BuildClassMistakes
{
    /**
     * Work handed in before the notebook opened is left out: it includes practice history that was
     * generated for the trial, which says nothing about what students find hard.
     */
    public const SINCE = '2026-12-28';

    private const WRONG_ANSWERS_SHOWN = 3;

    /**
     * @return array{handedIn: int, questions: Collection<int, array{question: ExerciseQuestion, wrong: int, unclear: int, answers: Collection<string, int>}>}
     */
    public function handle(Classroom $classroom, SkillExercise $exercise): array
    {
        $students = $classroom->students()->select('users.id');

        $firstAttempts = ExerciseAttempt::query()
            ->whereIn('id', ExerciseAttempt::query()
                ->where('skill_exercise_id', $exercise->id)
                ->whereIn('user_id', $students)
                ->where('created_at', '>=', self::SINCE)
                ->groupBy('user_id')
                ->selectRaw('min(id)'))
            ->get(['id', 'answers']);

        $unclear = Mistake::query()
            ->open()
            ->whereNotNull('unclear_at')
            ->whereIn('user_id', $students)
            ->whereIn('exercise_question_id', $exercise->questions()->select('id'))
            ->groupBy('exercise_question_id')
            ->selectRaw('exercise_question_id, count(*) as students')
            ->pluck('students', 'exercise_question_id');

        $questions = $exercise->questions
            ->map(function (ExerciseQuestion $question) use ($firstAttempts, $unclear) {
                $wrong = $firstAttempts
                    // A question added after the hand-in was never asked.
                    ->filter(fn (ExerciseAttempt $attempt) => isset($attempt->answers[$question->id]))
                    ->map(fn (ExerciseAttempt $attempt) => (string) $attempt->answers[$question->id]['given'])
                    ->reject(fn (string $given) => $question->isCorrect($given));

                return [
                    'question' => $question,
                    'wrong' => $wrong->count(),
                    'unclear' => (int) ($unclear[$question->id] ?? 0),
                    'answers' => $wrong->map(fn (string $given) => trim($given))->countBy()->sortDesc()->take(self::WRONG_ANSWERS_SHOWN),
                ];
            })
            ->filter(fn (array $row) => $row['wrong'] > 0 || $row['unclear'] > 0)
            ->sortBy([['wrong', 'desc'], ['unclear', 'desc']])
            ->values();

        return ['handedIn' => $firstAttempts->count(), 'questions' => $questions];
    }
}
