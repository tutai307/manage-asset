<?php

namespace App\Actions\Progress;

use App\Enums\MessageRole;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\ConversationMessage;
use App\Models\CurriculumUnit;
use App\Models\DailyAnswer;
use App\Models\ExerciseAttempt;
use App\Models\FlashcardProgress;
use App\Models\LearningDay;
use App\Models\Mistake;
use App\Models\PatternReveal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * AM-045: one row of learning figures per student of a class, for the students on one page.
 *
 * Every figure is loaded for all the students at once, so a page costs the same few queries
 * however many students it lists. Only numbers and dates are returned — never what a student
 * wrote or said.
 */
class BuildClassProgress
{
    /**
     * @param  list<int>  $studentIds
     * @return array{
     *     unitCount: int,
     *     assignmentCount: int,
     *     rows: array<int, array{unitsDone: int, wordsKnown: int, assignmentsDone: int, scorePercent: ?int, streak: int, lastActive: ?Carbon}>,
     * }
     */
    public function handle(Classroom $classroom, array $studentIds): array
    {
        $units = CurriculumUnit::query()
            ->when($classroom->grade, fn ($q, $grade) => $q->where('grade', $grade), fn ($q) => $q->whereRaw('1 = 0'))
            ->withCount('vocabulary as words_count')
            ->get(['id'])
            ->pluck('words_count', 'id');

        $flashcards = FlashcardProgress::query()
            ->whereIn('user_id', $studentIds)
            ->whereIn('curriculum_unit_id', $units->keys())
            ->get(['user_id', 'curriculum_unit_id', 'known', 'quiz_stars', 'updated_at'])
            ->groupBy('user_id');

        $assignments = Assignment::query()->where('classroom_id', $classroom->id)->get(['id', 'skill_exercise_id']);

        $attempts = ExerciseAttempt::query()
            ->whereIn('user_id', $studentIds)
            ->whereIn('skill_exercise_id', $assignments->pluck('skill_exercise_id'))
            ->selectRaw('user_id, skill_exercise_id, max(score) as best_score, max(max_score) as max_score')
            ->groupBy('user_id', 'skill_exercise_id')
            ->get()
            ->groupBy('user_id');

        $timezone = config('app.display_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $activity = $this->activityTimes($studentIds, $today->subDays(60));
        $learningDays = LearningDay::query()
            ->whereIn('user_id', $studentIds)
            ->where('day', '>=', $today->subDays(60)->toDateString())
            ->get(['user_id', 'day'])
            ->groupBy('user_id');
        $lastAttempt = ExerciseAttempt::query()->whereIn('user_id', $studentIds)->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id');

        $lastDaily = DailyAnswer::query()->whereIn('user_id', $studentIds)->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id');
        $lastReview = Mistake::query()->whereIn('user_id', $studentIds)->groupBy('user_id')->selectRaw('user_id, max(reviewed_at) as at')->pluck('at', 'user_id');

        $rows = [];

        foreach ($studentIds as $id) {
            $cards = $flashcards->get($id, collect());

            $unitsDone = $cards->filter(function (FlashcardProgress $record) use ($units) {
                $words = (int) $units->get($record->curriculum_unit_id, 0);

                return BuildStudentProgram::isFinished($words, min($words, count($record->known ?? [])), $record->quiz_stars);
            })->count();

            $wordsKnown = $cards->sum(fn (FlashcardProgress $record) => min((int) $units->get($record->curriculum_unit_id, 0), count($record->known ?? [])));

            $done = $attempts->get($id, collect());
            $marked = $done->whereNotNull('best_score')->where('max_score', '>', 0);
            $scorePercent = $marked->isEmpty() ? null : (int) round($marked->sum('best_score') / $marked->sum('max_score') * 100);

            $times = $activity->get($id, collect());
            $lastActive = collect([
                $times->max(),
                $cards->max('updated_at'),
                isset($lastAttempt[$id]) ? Carbon::parse($lastAttempt[$id]) : null,
                isset($lastDaily[$id]) ? Carbon::parse($lastDaily[$id]) : null,
                isset($lastReview[$id]) ? Carbon::parse($lastReview[$id]) : null,
            ])->filter()->max();

            $rows[$id] = [
                'unitsDone' => $unitsDone,
                'wordsKnown' => $wordsKnown,
                'assignmentsDone' => $done->count(),
                'scorePercent' => $scorePercent,
                'streak' => CalculateLearningStreak::countStreak(
                    $learningDays->get($id, collect())->map(fn (LearningDay $day) => $day->day->toDateString()),
                    $today,
                ),
                'lastActive' => $lastActive,
            ];
        }

        return [
            'unitCount' => $units->count(),
            'assignmentCount' => $assignments->count(),
            'rows' => $rows,
        ];
    }

    /**
     * When each student last sent a role-play message or revealed a sentence meaning.
     *
     * @param  list<int>  $studentIds
     * @return Collection<int, Collection<int, Carbon>>
     */
    private function activityTimes(array $studentIds, CarbonImmutable $since): Collection
    {
        $messages = ConversationMessage::query()
            ->join('conversations', 'conversations.id', '=', 'conversation_messages.conversation_id')
            ->whereIn('conversations.user_id', $studentIds)
            ->where('conversation_messages.role', MessageRole::Student->value)
            ->where('conversation_messages.created_at', '>=', $since->utc())
            ->get(['conversations.user_id', 'conversation_messages.created_at']);

        $reveals = PatternReveal::query()
            ->whereIn('user_id', $studentIds)
            ->where('created_at', '>=', $since->utc())
            ->get(['user_id', 'created_at']);

        return $messages->concat($reveals)
            ->groupBy('user_id')
            ->map(fn (Collection $items) => $items->pluck('created_at')->values());
    }
}
